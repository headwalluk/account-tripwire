<?php
/**
 * Suspension Class
 *
 * @package Account_Tripwire
 * @since 0.2.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * One row of the suspensions table. Times are Unix timestamps.
 *
 * @since 0.2.0
 */
class Suspension {

	/**
	 * Set the suspension's values.
	 *
	 * @since 0.2.0
	 * @param int    $id         Row ID.
	 * @param int    $user_id    Suspended user.
	 * @param int    $started_at When it started.
	 * @param int    $expires_at When it ends by itself.
	 * @param int    $ended_at   When it was ended early, or 0.
	 * @param string $reason     Why, for administrators.
	 * @param string $alarm_id   Alarm that caused it, or '' when made by hand.
	 * @param int    $created_by User who made it by hand, or 0 for an alarm or WP-CLI.
	 * @param int    $ended_by   User who ended it early, or 0 for WP-CLI or an expiry.
	 * @param bool   $is_mistake Whether it was ended as a mistake.
	 * @param bool   $is_log_only Whether an alarm only recorded it, and nobody was suspended.
	 */
	public function __construct(
		public readonly int $id,
		public readonly int $user_id,
		public readonly int $started_at,
		public readonly int $expires_at,
		public readonly int $ended_at,
		public readonly string $reason,
		public readonly string $alarm_id,
		public readonly int $created_by,
		public readonly int $ended_by,
		public readonly bool $is_mistake,
		public readonly bool $is_log_only
	) {}

	/**
	 * Whether the suspension is in force now.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	public function is_active(): bool {
		return ! $this->is_log_only && 0 === $this->ended_at && $this->expires_at > time();
	}

	/**
	 * Get where the suspension stands.
	 *
	 * @since 0.7.0
	 * @return string A SUSPENSION_STATUS_* value.
	 */
	public function get_status(): string {
		if ( $this->is_log_only ) {
			$status = SUSPENSION_STATUS_LOG_ONLY;
		} elseif ( $this->is_active() ) {
			$status = SUSPENSION_STATUS_ACTIVE;
		} elseif ( $this->is_mistake ) {
			$status = SUSPENSION_STATUS_MISTAKE;
		} elseif ( $this->ended_at > 0 ) {
			$status = SUSPENSION_STATUS_ENDED;
		} else {
			$status = SUSPENSION_STATUS_EXPIRED;
		}

		return $status;
	}

	/**
	 * Whether an alarm made the suspension, rather than a person.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	public function is_automatic(): bool {
		return '' !== $this->alarm_id;
	}
}
