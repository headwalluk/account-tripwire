<?php
/**
 * Alarm Simulation Class
 *
 * @package Account_Tripwire
 * @since 0.4.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Works out what a set of alarms would have done, from past events given oldest first.
 *
 * Follows the same rules as Alarm_Monitor, in memory. It reads and changes nothing on the site.
 *
 * @since 0.4.0
 */
class Alarm_Simulation {

	/**
	 * Alarms that count events.
	 *
	 * @since 0.4.0
	 * @var Alarm[]
	 */
	private array $event_alarms = array();

	/**
	 * Alarms that count automatic suspensions.
	 *
	 * @since 0.4.0
	 * @var Alarm[]
	 */
	private array $repeat_alarms = array();

	/**
	 * Times of the events each alarm is counting, keyed by user ID, then alarm ID.
	 *
	 * @since 0.4.0
	 * @var array<int,array<string,int[]>>
	 */
	private array $counted_times = array();

	/**
	 * Suspensions that would have been made, oldest first, keyed by user ID.
	 *
	 * @since 0.4.0
	 * @var array<int,array<int,array{alarm_id: string, started_at: int, expires_at: int}>>
	 */
	private array $suspensions = array();

	/**
	 * Number of events that would have been refused, keyed by user ID.
	 *
	 * @since 0.4.0
	 * @var array<int,int>
	 */
	private array $refused_counts = array();

	/**
	 * Set the alarms to try. Their modes are ignored.
	 *
	 * @since 0.4.0
	 * @param Alarm[] $alarms Alarms.
	 */
	public function __construct( array $alarms ) {
		foreach ( $alarms as $alarm ) {
			if ( EVENT_ACCOUNT_SUSPENDED === $alarm->event_type ) {
				$this->repeat_alarms[] = $alarm;
			} else {
				$this->event_alarms[] = $alarm;
			}
		}
	}

	/**
	 * Try the next event.
	 *
	 * @since 0.4.0
	 * @param int    $user_id     User who did it.
	 * @param string $event_type  Event type.
	 * @param int    $occurred_at Unix timestamp, no earlier than the last event's.
	 */
	public function add_event( int $user_id, string $event_type, int $occurred_at ): void {
		$last_suspension = array_last( $this->suspensions[ $user_id ] ?? array() );
		$suspended_until = $last_suspension['expires_at'] ?? 0;

		if ( $suspended_until > $occurred_at ) {
			$this->refused_counts[ $user_id ] = ( $this->refused_counts[ $user_id ] ?? 0 ) + 1;
		} else {
			$tripped_alarms = array();

			foreach ( $this->event_alarms as $alarm ) {
				if ( $alarm->event_type === $event_type ) {
					$counts_after = max( $occurred_at - $alarm->window, $suspended_until - 1 );
					$times        = $this->counted_times[ $user_id ][ $alarm->id ] ?? array();
					$times[]      = $occurred_at;
					$times        = array_values( array_filter( $times, fn( int $time ): bool => $time > $counts_after ) );

					$this->counted_times[ $user_id ][ $alarm->id ] = $times;

					if ( count( $times ) >= $alarm->count ) {
						$tripped_alarms[] = $alarm;
					}
				}
			}

			if ( array() !== $tripped_alarms ) {
				$this->suspend( $user_id, $occurred_at, $tripped_alarms );
			}
		}
	}

	/**
	 * Record the longest suspension the tripped alarms call for, repeat offences included.
	 *
	 * @since 0.4.0
	 * @param int     $user_id        User ID.
	 * @param int     $started_at     Unix timestamp.
	 * @param Alarm[] $tripped_alarms Alarms tripped by an event; at least one.
	 */
	private function suspend( int $user_id, int $started_at, array $tripped_alarms ): void {
		foreach ( $this->repeat_alarms as $alarm ) {
			$suspension_count = 1;

			foreach ( $this->suspensions[ $user_id ] ?? array() as $suspension ) {
				if ( $suspension['alarm_id'] === $alarm->id ) {
					$suspension_count = 1;
				} elseif ( $suspension['started_at'] > $started_at - $alarm->window ) {
					++$suspension_count;
				} else {
					// Too old to count.
				}
			}

			if ( $suspension_count >= $alarm->count ) {
				$tripped_alarms[] = $alarm;
			}
		}

		usort( $tripped_alarms, fn( Alarm $first, Alarm $second ): int => $second->suspension <=> $first->suspension );

		$this->suspensions[ $user_id ][] = array(
			'alarm_id'   => $tripped_alarms[0]->id,
			'started_at' => $started_at,
			'expires_at' => $started_at + $tripped_alarms[0]->suspension,
		);
	}

	/**
	 * Get the suspensions that would have been made, keyed by user ID.
	 *
	 * @since 0.4.0
	 * @return array<int,array<int,array{alarm_id: string, started_at: int, expires_at: int}>>
	 */
	public function get_suspensions(): array {
		return $this->suspensions;
	}

	/**
	 * Get the number of events that would have been refused, keyed by user ID.
	 *
	 * @since 0.4.0
	 * @return array<int,int>
	 */
	public function get_refused_counts(): array {
		return $this->refused_counts;
	}
}
