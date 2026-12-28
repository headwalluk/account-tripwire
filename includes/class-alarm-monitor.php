<?php
/**
 * Alarm Monitor Class
 *
 * @package Account_Tripwire
 * @since 0.3.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Records events, checks the alarms and suspends users who trip one.
 *
 * @since 0.3.0
 */
class Alarm_Monitor {

	/**
	 * Record an event. If its user is or becomes suspended and is making this request, refuse the request.
	 *
	 * Also the callback of the acttrip_record_event action, for custom code.
	 *
	 * @since 0.3.0
	 * @param mixed $user_id    User who did it.
	 * @param mixed $event_type Event type: lowercase letters, digits and underscores, up to 64.
	 */
	public function handle_event( mixed $user_id = null, mixed $event_type = null ): void {
		if ( ! is_numeric( $user_id ) || (int) $user_id <= 0 || ! is_string( $event_type ) || ! preg_match( EVENT_TYPE_PATTERN, $event_type ) ) {
			log_error( sprintf( 'An event was ignored: user %s, type %s.', (string) wp_json_encode( $user_id ), (string) wp_json_encode( $event_type ) ) );
			return;
		}

		$user_id    = (int) $user_id;
		$suspension = $this->record( $user_id, $event_type );
		$is_cli     = defined( 'WP_CLI' ) && WP_CLI;

		if ( $suspension instanceof Suspension && get_current_user_id() === $user_id && ! $is_cli && ! wp_doing_cron() ) {
			Plugin::instance()->get_request_guard()->refuse( $suspension );
		}
	}

	/**
	 * Store an event, then check the alarms that count its type.
	 *
	 * The event is stored before counting, so that of several parallel requests, the later ones see them all.
	 *
	 * @since 0.3.0
	 * @param int    $user_id    User who did it.
	 * @param string $event_type Event type.
	 * @return ?Suspension The user's suspension, if they have one now.
	 */
	private function record( int $user_id, string $event_type ): ?Suspension {
		$plugin      = Plugin::instance();
		$suspensions = $plugin->get_suspensions();
		$plugin_mode = $plugin->get_settings()->get_string( OPTION_MODE );
		$suspension  = null;

		if ( MODE_OFF !== $plugin_mode && ! $this->is_exempt( $user_id, $event_type ) ) {
			// A request already past the guard when the user was suspended. It isn't counted.
			$suspension = $suspensions->get_active( $user_id );

			if ( null === $suspension && $plugin->get_events()->add( $user_id, $event_type ) ) {
				$tripped = $this->get_tripped_alarms( $user_id, $event_type );

				if ( array() !== $tripped[ MODE_SUSPEND ] ) {
					$this->suspend( $user_id, $event_type, $tripped[ MODE_SUSPEND ] );
					$suspension = $suspensions->get_active( $user_id );
				}

				foreach ( $tripped[ MODE_LOG_ONLY ] as $trip ) {
					if ( $suspensions->add_log_only( $user_id, $trip['seconds'], $this->describe( array( $trip ) ), $trip['alarm']->id ) ) {
						$this->announce( $user_id, $event_type, $trip, true );
					}
				}

				// A parallel request may have suspended the user since the first check. That also resets the counts, so nothing trips here.
				$suspension ??= $suspensions->get_active( $user_id );
			}
		}

		return $suspension;
	}

	/**
	 * Find the alarms that a user's latest event trips, split by what each one does.
	 *
	 * @since 0.3.0
	 * @param int    $user_id    User ID.
	 * @param string $event_type Type of the event just stored.
	 * @return array<string,array<int,array{alarm: Alarm, count: int, seconds: int}>> Keyed by MODE_SUSPEND and MODE_LOG_ONLY.
	 */
	private function get_tripped_alarms( int $user_id, string $event_type ): array {
		$plugin         = Plugin::instance();
		$suspensions    = $plugin->get_suspensions();
		$is_log_only    = MODE_LOG_ONLY === $plugin->get_settings()->get_string( OPTION_MODE );
		$reset_at       = $suspensions->get_counts_after( $user_id );
		$now            = time();
		$repeat_alarms  = array();
		$tripped_alarms = array(
			MODE_SUSPEND  => array(),
			MODE_LOG_ONLY => array(),
		);

		foreach ( $plugin->get_alarms() as $alarm ) {
			$mode = $is_log_only && MODE_SUSPEND === $alarm->mode ? MODE_LOG_ONLY : $alarm->mode;

			if ( EVENT_ACCOUNT_SUSPENDED === $alarm->event_type ) {
				$repeat_alarms[] = $alarm;
			} elseif ( MODE_OFF === $mode || $alarm->event_type !== $event_type ) {
				// Switched off, or counts something else.
			} else {
				// A log-only alarm stays quiet until the suspension it would have made is over.
				$counts_after = MODE_LOG_ONLY === $mode ? max( $reset_at, $suspensions->get_log_only_until( $user_id, $alarm->id ) ) : $reset_at;
				$event_count  = $plugin->get_events()->count_after( $user_id, $event_type, max( $now - $alarm->window, $counts_after ) );

				if ( $event_count >= $alarm->count ) {
					$tripped_alarms[ $mode ][] = $this->create_trip( $user_id, $event_type, $alarm, $event_count );
				}
			}
		}

		// Alarms that count suspensions include the one about to be made, so it gets its full length at once.
		if ( array() !== $tripped_alarms[ MODE_SUSPEND ] ) {
			foreach ( $repeat_alarms as $alarm ) {
				$suspension_count = 1 + $suspensions->count_automatic_after( $user_id, $now - $alarm->window, $alarm->id );

				if ( MODE_OFF !== $alarm->mode && $suspension_count >= $alarm->count ) {
					$tripped_alarms[ $alarm->mode ][] = $this->create_trip( $user_id, EVENT_ACCOUNT_SUSPENDED, $alarm, $suspension_count );
				}
			}
		}

		return $tripped_alarms;
	}

	/**
	 * Describe a tripped alarm, with the length of suspension it calls for.
	 *
	 * @since 0.3.0
	 * @param int    $user_id     User ID.
	 * @param string $event_type  Event type the alarm counts.
	 * @param Alarm  $alarm       The alarm.
	 * @param int    $event_count Events counted.
	 * @return array{alarm: Alarm, count: int, seconds: int}
	 */
	private function create_trip( int $user_id, string $event_type, Alarm $alarm, int $event_count ): array {
		/**
		 * Filters how long a tripped alarm suspends a user for.
		 *
		 * @since 0.3.0
		 * @param int    $seconds    Length in seconds.
		 * @param int    $user_id    User who tripped it.
		 * @param string $event_type Event type the alarm counts.
		 * @param string $alarm_id   The alarm's ID.
		 */
		$seconds = apply_filters( 'acttrip_suspension_seconds', $alarm->suspension, $user_id, $event_type, $alarm->id );

		return array(
			'alarm'   => $alarm,
			'count'   => $event_count,
			'seconds' => is_numeric( $seconds ) && (int) $seconds > 0 ? (int) $seconds : $alarm->suspension,
		);
	}

	/**
	 * Suspend a user for the longest time that the tripped alarms call for.
	 *
	 * @since 0.3.0
	 * @param int                                                      $user_id    User ID.
	 * @param string                                                   $event_type Type of the event that tripped them.
	 * @param array<int,array{alarm: Alarm, count: int, seconds: int}> $trips      Tripped alarms; at least one.
	 */
	private function suspend( int $user_id, string $event_type, array $trips ): void {
		usort( $trips, fn( array $first, array $second ): int => $second['seconds'] <=> $first['seconds'] );

		$result = Plugin::instance()->get_suspensions()->suspend( $user_id, $trips[0]['seconds'], $this->describe( $trips ), $trips[0]['alarm']->id );

		// In a burst, one request creates the suspension. Only that one announces it.
		if ( SUSPEND_RESULT_CREATED === $result ) {
			foreach ( $trips as $trip ) {
				$this->announce( $user_id, $event_type, $trip, false );
			}
		}
	}

	/**
	 * Tell other code that an alarm has tripped.
	 *
	 * @since 0.3.0
	 * @param int                                           $user_id     User ID.
	 * @param string                                        $event_type  Type of the event that tripped it.
	 * @param array{alarm: Alarm, count: int, seconds: int} $trip        The tripped alarm.
	 * @param bool                                          $is_log_only Whether nobody was suspended.
	 */
	private function announce( int $user_id, string $event_type, array $trip, bool $is_log_only ): void {
		/**
		 * Fires once for each alarm that trips, however many requests were in the burst.
		 *
		 * @since 0.3.0
		 * @param int    $user_id     User who tripped it.
		 * @param string $event_type  Type of the event that tripped it.
		 * @param int    $event_count Events counted.
		 * @param string $alarm_id    The alarm's ID.
		 * @param bool   $is_log_only Whether nobody was suspended.
		 */
		do_action( 'acttrip_alarm_tripped', $user_id, $event_type, $trip['count'], $trip['alarm']->id, $is_log_only );
	}

	/**
	 * Write the reason stored with a suspension.
	 *
	 * @since 0.3.0
	 * @param array<int,array{alarm: Alarm, count: int, seconds: int}> $trips Tripped alarms.
	 * @return string
	 */
	private function describe( array $trips ): string {
		return implode(
			'; ',
			array_map(
				fn( array $trip ): string => sprintf(
					/* translators: 1: alarm name, 2: number of events, 3: length of time, such as "10 seconds" */
					__( '%1$s: %2$d within %3$s', 'account-tripwire' ),
					$trip['alarm']->name,
					$trip['count'],
					format_duration( $trip['alarm']->window )
				),
				$trips
			)
		);
	}

	/**
	 * Whether a user is never suspended automatically.
	 *
	 * @since 0.3.0
	 * @param int    $user_id    User ID.
	 * @param string $event_type Event type.
	 * @return bool
	 */
	private function is_exempt( int $user_id, string $event_type ): bool {
		/**
		 * Filters whether a user is exempt from the alarms. An exempt user's events aren't recorded.
		 *
		 * Administrators are always exempt, whatever this returns.
		 *
		 * @since 0.3.0
		 * @param bool   $is_exempt  Default false.
		 * @param int    $user_id    User ID.
		 * @param string $event_type Event type.
		 */
		$is_exempt = apply_filters( 'acttrip_is_user_exempt', false, $user_id, $event_type );

		return user_can( $user_id, 'manage_options' ) || filter_var( $is_exempt, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Delete events too old for the settings and for every alarm. Runs daily.
	 *
	 * @since 0.3.0
	 */
	public function clean_up(): void {
		$plugin       = Plugin::instance();
		$keep_seconds = $plugin->get_settings()->get_int( OPTION_EVENT_RETENTION_DAYS ) * DAY_IN_SECONDS;

		foreach ( $plugin->get_alarms() as $alarm ) {
			// Alarms that count suspensions read the suspensions table.
			if ( EVENT_ACCOUNT_SUSPENDED !== $alarm->event_type ) {
				$keep_seconds = max( $keep_seconds, $alarm->window );
			}
		}

		$plugin->get_events()->delete_before( time() - $keep_seconds );
	}
}
