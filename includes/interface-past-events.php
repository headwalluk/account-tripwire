<?php
/**
 * Past Events Interface
 *
 * @package Account_Tripwire
 * @since 0.4.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * An integration that can read past events from the plugin it watches, for "wp acttrip scan".
 *
 * @since 0.4.0
 */
interface Past_Events {

	/**
	 * Read past events, oldest first.
	 *
	 * @since 0.4.0
	 * @param int $after  Unix timestamp; read events from this second.
	 * @param int $before Unix timestamp; read events up to, but not in, this second.
	 * @return \Iterator<int,array{user_id: int, event_type: string, occurred_at: int}>
	 */
	public function read_past_events( int $after, int $before ): \Iterator;
}
