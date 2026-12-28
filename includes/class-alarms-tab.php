<?php
/**
 * Alarms Tab Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * The Alarms tab of the settings page: lists, adds, edits and deletes the stored alarms.
 *
 * @since 0.5.0
 */
class Alarms_Tab {

	/**
	 * Show the list, one alarm's form, or the question before deleting one.
	 *
	 * @since 0.5.0
	 */
	public function render(): void {
		$alarms      = Plugin::instance()->get_settings()->get_array( OPTION_ALARMS );
		$event_types = Plugin::instance()->get_event_types();
		$alarm_id    = get_query_text( QUERY_ARG_ALARM );
		$view        = get_query_text( QUERY_ARG_VIEW );
		$alarm       = $alarms[ $alarm_id ] ?? null;

		if ( VIEW_DELETE === $view && null !== $alarm ) {
			$this->render_delete_confirmation( $alarm_id, $alarm['name'] );
		} elseif ( VIEW_EDIT === $view && ( null !== $alarm || '' === $alarm_id ) ) {
			$alarm ??= array(
				'name'       => '',
				'event_type' => (string) array_key_first( $event_types ),
				'count'      => 5,
				'window'     => MINUTE_IN_SECONDS,
				'suspension' => HOUR_IN_SECONDS,
				'mode'       => MODE_LOG_ONLY,
			);

			require ACTTRIP_PATH . 'views/alarm-form.php';
		} else {
			$plugin_mode     = Plugin::instance()->get_settings()->get_string( OPTION_MODE );
			$has_code_alarms = (bool) has_filter( 'acttrip_alarms' );

			require ACTTRIP_PATH . 'views/alarms-tab.php';
		}
	}

	/**
	 * Ask before deleting an alarm.
	 *
	 * @since 0.5.0
	 * @param string $alarm_id   Alarm ID.
	 * @param string $alarm_name Alarm name.
	 */
	private function render_delete_confirmation( string $alarm_id, string $alarm_name ): void {
		/* translators: %s is an alarm's name */
		$heading     = sprintf( __( 'Delete the alarm "%s"?', 'account-tripwire' ), $alarm_name );
		$explanation = __( 'It won\'t come back when the plugin is updated. To stop it for now, set its mode to Off instead. Existing suspensions aren\'t affected.', 'account-tripwire' );
		$button_text = _x( 'Delete', 'button: delete an alarm', 'account-tripwire' );
		$action      = ACTION_DELETE_ALARM;
		$fields      = array( QUERY_ARG_ALARM => $alarm_id );
		$cancel_url  = get_settings_url( TAB_ALARMS );
		$has_mistake = false;

		require ACTTRIP_PATH . 'views/confirmation.php';
	}

	/**
	 * Save the alarm form.
	 *
	 * @since 0.5.0
	 */
	public function save(): never {
		verify_admin_action( ACTION_SAVE_ALARM );

		$settings  = Plugin::instance()->get_settings();
		$alarms    = $settings->get_array( OPTION_ALARMS );
		$posted_id = get_posted_text( QUERY_ARG_ALARM );
		$is_new    = '' === $posted_id;
		$alarm_id  = $is_new ? ALARM_ID_PREFIX . strtolower( wp_generate_password( 12, false ) ) : $posted_id;
		$name      = get_posted_text( 'alarm_name' );
		$valid     = $settings->validate_alarms(
			array(
				$alarm_id => array(
					'name'       => $name,
					'event_type' => get_posted_text( 'alarm_event_type' ),
					'count'      => get_posted_text( 'alarm_count' ),
					'window'     => join_duration( get_posted_text( 'alarm_window_amount' ), get_posted_text( 'alarm_window_unit' ) ),
					'suspension' => join_duration( get_posted_text( 'alarm_suspension_amount' ), get_posted_text( 'alarm_suspension_unit' ) ),
					'mode'       => get_posted_text( 'alarm_mode' ),
				),
			),
			false
		);

		// An alarm that someone else has just deleted isn't brought back.
		if ( '' === $name || ! isset( $valid[ $alarm_id ] ) || ( ! $is_new && ! isset( $alarms[ $alarm_id ] ) ) ) {
			$notice = NOTICE_ALARM_INVALID;
		} else {
			$notice              = NOTICE_ALARM_SAVED;
			$alarms[ $alarm_id ] = $valid[ $alarm_id ];

			update_option( OPTION_ALARMS, $alarms, true );
		}

		Plugin::instance()->get_admin_notices()->redirect( get_settings_url( TAB_ALARMS ), $notice );
	}

	/**
	 * Delete an alarm.
	 *
	 * @since 0.5.0
	 */
	public function delete(): never {
		verify_admin_action( ACTION_DELETE_ALARM );

		$alarms = Plugin::instance()->get_settings()->get_array( OPTION_ALARMS );

		unset( $alarms[ get_posted_text( QUERY_ARG_ALARM ) ] );
		update_option( OPTION_ALARMS, $alarms, true );

		Plugin::instance()->get_admin_notices()->redirect( get_settings_url( TAB_ALARMS ), NOTICE_ALARM_DELETED );
	}
}
