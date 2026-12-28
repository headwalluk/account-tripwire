<?php
/**
 * Integration Interface
 *
 * @package Account_Tripwire
 * @since 0.3.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Watches one plugin or feature and reports its events, with the acttrip_record_event action or Alarm_Monitor::handle_event().
 *
 * Never report an event from a request that hasn't been verified: another website could otherwise
 * make a user's browser send it, and get them suspended.
 *
 * @since 0.3.0
 */
interface Integration {

	/**
	 * Get the integration's permanent ID: lowercase letters, digits and underscores.
	 *
	 * @since 0.3.0
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * Whether what it watches is active on this site.
	 *
	 * @since 0.3.0
	 * @return bool
	 */
	public function is_available(): bool;

	/**
	 * Get the event types it reports, with a label for each.
	 *
	 * @since 0.3.0
	 * @return array<string,string>
	 */
	public function get_event_types(): array;

	/**
	 * Get the default alarms, keyed by alarm ID. Never change an ID, and always return the same values.
	 *
	 * Each is added once. When its values change here, sites that haven't edited it get the new ones.
	 *
	 * @since 0.3.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	public function get_default_alarms(): array;

	/**
	 * Attach the integration's hooks. Called on init, only when it is available.
	 *
	 * @since 0.3.0
	 */
	public function register_hooks(): void;
}
