<?php
/**
 * Alarm Class
 *
 * @package Account_Tripwire
 * @since 0.3.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * One alarm: how many events of a type, within how long, lead to how long a suspension.
 *
 * @since 0.3.0
 */
class Alarm {

	/**
	 * Set the alarm's values.
	 *
	 * @since 0.3.0
	 * @param string $id         Permanent ID.
	 * @param string $name       Name shown to administrators.
	 * @param string $event_type Event type it counts.
	 * @param int    $count      Number of events that trips it.
	 * @param int    $window     Seconds the events must fall within.
	 * @param int    $suspension Seconds to suspend the user for.
	 * @param string $mode       A MODE_* value.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $name,
		public readonly string $event_type,
		public readonly int $count,
		public readonly int $window,
		public readonly int $suspension,
		public readonly string $mode
	) {}
}
