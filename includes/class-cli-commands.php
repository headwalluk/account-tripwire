<?php
/**
 * WP-CLI Commands
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Manage Account Tripwire.
 *
 * @since 0.1.0
 */
class CLI_Commands {

	/**
	 * Show or set the plugin's mode.
	 *
	 * ## OPTIONS
	 *
	 * [<mode>]
	 * : New mode: suspend, log_only or off. Leave out to show the current one.
	 *
	 * [--dry-run]
	 * : Report what would change, without changing anything.
	 *
	 * ## EXAMPLES
	 *
	 *     # Show the current mode
	 *     $ wp acttrip mode
	 *     suspend
	 *
	 *     # Record alarms without suspending anyone
	 *     $ wp acttrip mode log_only
	 *     Success: Mode changed from suspend to log_only.
	 *
	 * @since 0.1.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function mode( array $args, array $assoc_args ): void {
		$current_mode = Plugin::instance()->get_settings()->get_string( OPTION_MODE );
		$new_mode     = $args[0] ?? null;
		$is_dry_run   = $this->is_dry_run( $assoc_args );

		if ( null === $new_mode ) {
			\WP_CLI::line( $current_mode );
		} elseif ( ! in_array( $new_mode, MODES, true ) ) {
			\WP_CLI::error( sprintf( "'%s' is not a mode. Use one of: %s.", $new_mode, implode( ', ', MODES ) ) );
		} elseif ( $new_mode === $current_mode ) {
			\WP_CLI::success( sprintf( 'Mode is already %s.', $current_mode ) );
		} elseif ( $is_dry_run ) {
			\WP_CLI::success( sprintf( 'Dry run: would change the mode from %s to %s.', $current_mode, $new_mode ) );
		} else {
			update_option( OPTION_MODE, $new_mode );

			if ( Plugin::instance()->get_settings()->get_string( OPTION_MODE ) !== $new_mode ) {
				\WP_CLI::error( 'The mode could not be saved.' );
			}

			\WP_CLI::success( sprintf( 'Mode changed from %s to %s.', $current_mode, $new_mode ) );
		}
	}

	/**
	 * List the users who are suspended now.
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<limit>]
	 * : Most users to list.
	 * ---
	 * default: 100
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - ids
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp acttrip list
	 *
	 * @subcommand list
	 * @since 0.2.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function list_suspended( array $args, array $assoc_args ): void {
		$suspensions = Plugin::instance()->get_suspensions()->get_all_active( max( 1, (int) $assoc_args['limit'] ) );

		if ( 'ids' === $assoc_args['format'] ) {
			\WP_CLI::line( implode( ' ', array_column( $suspensions, 'user_id' ) ) );
		} else {
			\WP_CLI\Utils\format_items( $assoc_args['format'], array_map( array( $this, 'describe' ), $suspensions ), array( 'user_id', 'user_login', 'started', 'expires', 'source', 'reason' ) );
		}
	}

	/**
	 * Suspend a user, or lengthen their suspension.
	 *
	 * ## OPTIONS
	 *
	 * <user>
	 * : User ID, login or email address.
	 *
	 * [--hours=<hours>]
	 * : Length, from 1 to 8760 hours.
	 * ---
	 * default: 24
	 * ---
	 *
	 * [--reason=<reason>]
	 * : Note for administrators. The user doesn't see it.
	 *
	 * [--dry-run]
	 * : Report what would happen, without changing anything.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp acttrip suspend jsmith --hours=48
	 *     Success: jsmith is suspended until 2027-01-04 09:30:00.
	 *
	 * @since 0.2.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function suspend( array $args, array $assoc_args ): void {
		$user        = $this->get_user( $args[0] );
		$suspensions = Plugin::instance()->get_suspensions();
		$hours       = filter_var(
			$assoc_args['hours'],
			FILTER_VALIDATE_INT,
			array(
				'options' => array(
					'min_range' => SUSPENSION_HOURS_MIN,
					'max_range' => SUSPENSION_HOURS_MAX,
				),
			)
		);

		if ( false === $hours ) {
			\WP_CLI::error( sprintf( '--hours must be a whole number from %d to %d.', SUSPENSION_HOURS_MIN, SUSPENSION_HOURS_MAX ) );
		}

		if ( $this->is_dry_run( $assoc_args ) ) {
			$current = $suspensions->get_active( $user->ID );
			\WP_CLI::success( sprintf( 'Dry run: would suspend %s for %d hours. Now: %s.', $user->user_login, $hours, null === $current ? 'not suspended' : 'suspended until ' . $this->format_time( $current->expires_at ) ) );
		} else {
			$result     = $suspensions->suspend( $user->ID, $hours * HOUR_IN_SECONDS, (string) ( $assoc_args['reason'] ?? 'Suspended with WP-CLI' ) );
			$suspension = $suspensions->get_active( $user->ID );

			if ( SUSPEND_RESULT_FAILED === $result || null === $suspension ) {
				\WP_CLI::error( sprintf( '%s could not be suspended. See the PHP error log.', $user->user_login ) );
			} elseif ( SUSPEND_RESULT_UNCHANGED === $result ) {
				\WP_CLI::success( sprintf( 'No change: %s is already suspended for longer, until %s.', $user->user_login, $this->format_time( $suspension->expires_at ) ) );
			} else {
				\WP_CLI::success( sprintf( '%s is suspended until %s.', $user->user_login, $this->format_time( $suspension->expires_at ) ) );
			}

			$this->warn_if_off();
		}
	}

	/**
	 * End a user's suspension, or everyone's.
	 *
	 * ## OPTIONS
	 *
	 * [<user>]
	 * : User ID, login or email address.
	 *
	 * [--all]
	 * : End every suspension.
	 *
	 * [--mistake]
	 * : Record that the user should never have been suspended.
	 *
	 * [--dry-run]
	 * : Report what would happen, without changing anything.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp acttrip unsuspend jsmith --mistake
	 *     Success: jsmith is no longer suspended.
	 *
	 *     $ wp acttrip unsuspend --all
	 *     Success: Ended 3 suspensions.
	 *
	 * @since 0.2.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function unsuspend( array $args, array $assoc_args ): void {
		$is_all      = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'all', false );
		$is_mistake  = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'mistake', false );
		$is_dry_run  = $this->is_dry_run( $assoc_args );
		$suspensions = Plugin::instance()->get_suspensions();
		$has_user    = isset( $args[0] );

		if ( $is_all === $has_user ) {
			\WP_CLI::error( 'Give either a user or --all.' );
		}

		if ( $is_all ) {
			$active      = $suspensions->get_all_active( PHP_INT_MAX );
			$ended_count = 0;

			foreach ( $active as $suspension ) {
				if ( ! $is_dry_run && $suspensions->unsuspend( $suspension->user_id, 0, $is_mistake ) ) {
					++$ended_count;
				}
			}

			\WP_CLI::success( $is_dry_run ? sprintf( 'Dry run: would end %d suspensions.', count( $active ) ) : sprintf( 'Ended %d suspensions.', $ended_count ) );
		} else {
			$user = $this->get_user( $args[0] );

			if ( null === $suspensions->get_active( $user->ID ) ) {
				\WP_CLI::success( sprintf( '%s is not suspended.', $user->user_login ) );
			} elseif ( $is_dry_run ) {
				\WP_CLI::success( sprintf( "Dry run: would end %s's suspension.", $user->user_login ) );
			} elseif ( $suspensions->unsuspend( $user->ID, 0, $is_mistake ) ) {
				\WP_CLI::success( sprintf( '%s is no longer suspended.', $user->user_login ) );
			} else {
				\WP_CLI::error( sprintf( "%s's suspension could not be ended. See the PHP error log.", $user->user_login ) );
			}
		}
	}

	/**
	 * Show past and current suspensions, newest first.
	 *
	 * ## OPTIONS
	 *
	 * [<user>]
	 * : User ID, login or email address. Leave out for everyone.
	 *
	 * [--limit=<limit>]
	 * : Most suspensions to show.
	 * ---
	 * default: 50
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp acttrip history jsmith
	 *
	 * @since 0.2.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function history( array $args, array $assoc_args ): void {
		$user_id     = isset( $args[0] ) ? $this->get_user( $args[0] )->ID : 0;
		$suspensions = Plugin::instance()->get_suspensions()->get_history( $user_id, max( 1, (int) $assoc_args['limit'] ) );

		\WP_CLI\Utils\format_items( $assoc_args['format'], array_map( array( $this, 'describe' ), $suspensions ), array( 'user_id', 'user_login', 'started', 'expires', 'status', 'source', 'reason' ) );
	}

	/**
	 * List the alarms.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp acttrip alarms
	 *
	 * @since 0.3.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function alarms( array $args, array $assoc_args ): void {
		$rows = array_map(
			fn( Alarm $alarm ): array => array(
				'id'         => $alarm->id,
				'name'       => $alarm->name,
				'event_type' => $alarm->event_type,
				'count'      => $alarm->count,
				'window'     => human_time_diff( 0, $alarm->window ),
				'suspension' => human_time_diff( 0, $alarm->suspension ),
				'mode'       => $alarm->mode,
			),
			array_values( Plugin::instance()->get_alarms() )
		);

		\WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array( 'id', 'name', 'event_type', 'count', 'window', 'suspension', 'mode' ) );
	}

	/**
	 * Get a user by ID, login or email address, or stop with an error.
	 *
	 * @since 0.2.0
	 * @param string $identifier User ID, login or email address.
	 * @return \WP_User
	 */
	private function get_user( string $identifier ): \WP_User {
		$user = false;

		foreach ( array( 'id', 'login', 'email' ) as $field ) {
			$user = 'id' === $field && ! ctype_digit( $identifier ) ? false : get_user_by( $field, $identifier );

			if ( $user instanceof \WP_User ) {
				break;
			}
		}

		if ( ! $user instanceof \WP_User ) {
			\WP_CLI::error( sprintf( "No user found for '%s'.", $identifier ) );
		}

		return $user;
	}

	/**
	 * Whether --dry-run was given.
	 *
	 * @since 0.2.0
	 * @param array $assoc_args Associative arguments.
	 * @return bool
	 */
	private function is_dry_run( array $assoc_args ): bool {
		return (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
	}

	/**
	 * Warn that suspensions aren't enforced while the plugin is off.
	 *
	 * @since 0.2.0
	 */
	private function warn_if_off(): void {
		if ( MODE_OFF === Plugin::instance()->get_settings()->get_string( OPTION_MODE ) ) {
			\WP_CLI::warning( 'The plugin is off, so suspensions are not enforced.' );
		}
	}

	/**
	 * Format a time in the site's time zone.
	 *
	 * @since 0.2.0
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	private function format_time( int $timestamp ): string {
		return (string) wp_date( 'Y-m-d H:i:s', $timestamp );
	}

	/**
	 * Describe a suspension as a row of output.
	 *
	 * @since 0.2.0
	 * @param Suspension $suspension Suspension to describe.
	 * @return array<string,int|string>
	 */
	private function describe( Suspension $suspension ): array {
		$user = get_userdata( $suspension->user_id );

		if ( $suspension->is_log_only ) {
			$status = 'log only';
		} elseif ( $suspension->is_active() ) {
			$status = 'active';
		} elseif ( $suspension->is_mistake ) {
			$status = 'ended as a mistake';
		} elseif ( $suspension->ended_at > 0 ) {
			$status = 'ended early';
		} else {
			$status = 'expired';
		}

		return array(
			'user_id'    => $suspension->user_id,
			'user_login' => $user instanceof \WP_User ? $user->user_login : '',
			'started'    => $this->format_time( $suspension->started_at ),
			'expires'    => $this->format_time( $suspension->expires_at ),
			'status'     => $status,
			'source'     => $suspension->is_automatic() ? $suspension->alarm_id : 'manual',
			'reason'     => $suspension->reason,
		);
	}
}
