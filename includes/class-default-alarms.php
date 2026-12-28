<?php
/**
 * Default Alarms Class
 *
 * @package Account_Tripwire
 * @since 0.6.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Adds the default alarms, keeps the unedited ones up to date, and resets them all on request.
 *
 * OPTION_DEFAULT_ALARMS holds the last shipped values of every default alarm this site has been given.
 * A stored alarm that still matches them hasn't been edited. One that is recorded but not stored was deleted.
 * Names are left out of it, because they are stored in whichever language was in use at the time.
 *
 * @since 0.6.0
 */
class Default_Alarms {

	/**
	 * Get the default alarms of the plugin and of every active integration, keyed by alarm ID.
	 *
	 * @since 0.6.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	public function get_all(): array {
		$plugin = Plugin::instance();
		$alarms = $this->get_core_alarms();

		foreach ( $plugin->get_integrations() as $integration ) {
			$alarms += $integration->get_default_alarms();
		}

		return $plugin->get_settings()->validate_alarms( $alarms );
	}

	/**
	 * Add default alarms that are new to this site, and refresh those that nobody has edited.
	 *
	 * Runs on every request, and writes only when the shipped values differ from the recorded ones.
	 *
	 * @since 0.6.0
	 */
	public function update(): void {
		$defaults   = $this->get_all();
		$stored     = get_option( OPTION_DEFAULT_ALARMS, array() );
		$record     = is_array( $stored ) ? $stored : array();
		$new_record = array_replace( $record, $this->remove_names( $defaults ) );

		if ( $new_record !== $record ) {
			$stored_alarms = Plugin::instance()->get_settings()->get_array( OPTION_ALARMS );
			$alarms        = $stored_alarms;
			$unnamed       = $this->remove_names( $stored_alarms );

			foreach ( $defaults as $alarm_id => $default ) {
				$is_stored = isset( $stored_alarms[ $alarm_id ] );
				$is_known  = isset( $record[ $alarm_id ] );

				if ( ! $is_known && ! $is_stored ) {
					$alarms[ $alarm_id ] = $default;
				} elseif ( $is_known && $is_stored && $unnamed[ $alarm_id ] === $record[ $alarm_id ] ) {
					$alarms[ $alarm_id ] = array_merge( $default, array( 'name' => $stored_alarms[ $alarm_id ]['name'] ) );
				} else {
					// Edited, deleted, or added by hand under the same ID: left alone.
				}
			}

			// The record comes second, so that a failure is tried again on the next request.
			if ( $this->save_alarms( $alarms ) ) {
				update_option( OPTION_DEFAULT_ALARMS, $new_record, true );
			}
		}
	}

	/**
	 * Replace every stored alarm with the defaults.
	 *
	 * The alarms of an inactive integration are forgotten, so they are added again when it is next active.
	 *
	 * @since 0.6.0
	 * @return bool Whether it was saved.
	 */
	public function reset(): bool {
		$defaults = $this->get_all();
		$record   = $this->remove_names( $defaults );
		$is_saved = $this->save_alarms( $defaults );

		if ( $is_saved ) {
			update_option( OPTION_DEFAULT_ALARMS, $record, true );
			$is_saved = get_option( OPTION_DEFAULT_ALARMS ) === $record;
		}

		return $is_saved;
	}

	/**
	 * Say what a reset would do to each alarm.
	 *
	 * @since 0.6.0
	 * @return array<string,string> "add", "change", "delete" or "keep", keyed by alarm ID.
	 */
	public function preview_reset(): array {
		$defaults = $this->get_all();
		$stored   = Plugin::instance()->get_settings()->get_array( OPTION_ALARMS );
		$effects  = array();

		foreach ( $defaults + $stored as $alarm_id => $alarm ) {
			if ( ! isset( $stored[ $alarm_id ] ) ) {
				$effects[ $alarm_id ] = 'add';
			} elseif ( ! isset( $defaults[ $alarm_id ] ) ) {
				$effects[ $alarm_id ] = 'delete';
			} else {
				$effects[ $alarm_id ] = $defaults[ $alarm_id ] === $stored[ $alarm_id ] ? 'keep' : 'change';
			}
		}

		return $effects;
	}

	/**
	 * Store the alarms, and check that they were stored.
	 *
	 * @since 0.6.0
	 * @param array<string,array> $alarms Valid alarms, keyed by ID.
	 * @return bool
	 */
	private function save_alarms( array $alarms ): bool {
		update_option( OPTION_ALARMS, $alarms, true );

		// update_option() also returns false when nothing changed, so compare instead.
		$is_saved = Plugin::instance()->get_settings()->get_array( OPTION_ALARMS ) === $alarms;

		if ( ! $is_saved ) {
			log_error( 'The default alarms could not be saved.' );
		}

		return $is_saved;
	}

	/**
	 * Take the names out of some alarms.
	 *
	 * @since 0.6.0
	 * @param array<string,array> $alarms Alarms, keyed by ID.
	 * @return array<string,array>
	 */
	private function remove_names( array $alarms ): array {
		return array_map( fn( array $alarm ): array => array_diff_key( $alarm, array( 'name' => '' ) ), $alarms );
	}

	/**
	 * Get the default alarms that belong to no integration.
	 *
	 * @since 0.3.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	private function get_core_alarms(): array {
		return array(
			'repeat_offender' => array(
				'name'       => __( 'Repeat offender', 'account-tripwire' ),
				'event_type' => EVENT_ACCOUNT_SUSPENDED,
				'count'      => 2,
				'window'     => 30 * DAY_IN_SECONDS,
				'suspension' => 5 * DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
		);
	}
}
