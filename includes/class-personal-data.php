<?php
/**
 * Personal Data Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Connects the plugin's records to WordPress's personal data export and erase tools.
 *
 * @since 0.5.0
 */
class Personal_Data {

	/**
	 * Register the exporter.
	 *
	 * @since 0.5.0
	 * @param mixed $exporters Registered exporters.
	 * @return mixed
	 */
	public function add_exporter( mixed $exporters ): mixed {
		if ( is_array( $exporters ) ) {
			$exporters['account-tripwire'] = array(
				'exporter_friendly_name' => PLUGIN_NAME,
				'callback'               => array( $this, 'export' ),
			);
		}

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @since 0.5.0
	 * @param mixed $erasers Registered erasers.
	 * @return mixed
	 */
	public function add_eraser( mixed $erasers ): mixed {
		if ( is_array( $erasers ) ) {
			$erasers['account-tripwire'] = array(
				'eraser_friendly_name' => PLUGIN_NAME,
				'callback'             => array( $this, 'erase' ),
			);
		}

		return $erasers;
	}

	/**
	 * Export one page of a user's events, with their suspensions on the first page.
	 *
	 * @since 0.5.0
	 * @param mixed $email_address The user's email address.
	 * @param mixed $page          Page number, from 1.
	 * @return array{data: array, done: bool}
	 */
	public function export( mixed $email_address, mixed $page = 1 ): array {
		$user   = is_string( $email_address ) ? get_user_by( 'email', $email_address ) : false;
		$page   = is_numeric( $page ) ? max( 1, (int) $page ) : 1;
		$items  = array();
		$events = array();

		if ( $user instanceof \WP_User ) {
			$events = Plugin::instance()->get_events()->get_for_user( $user->ID, EXPORT_PAGE_SIZE, ( $page - 1 ) * EXPORT_PAGE_SIZE );

			foreach ( 1 === $page ? Plugin::instance()->get_suspensions()->get_history( $user->ID, PHP_INT_MAX ) : array() as $suspension ) {
				$items[] = $this->create_item(
					'suspension-' . $suspension->id,
					array(
						__( 'Status', 'account-tripwire' ) => get_status_label( $suspension ),
						__( 'Started', 'account-tripwire' ) => wp_date( 'c', $suspension->started_at ),
						__( 'Ends', 'account-tripwire' )   => wp_date( 'c', $suspension->ended_at > 0 ? $suspension->ended_at : $suspension->expires_at ),
						__( 'Reason', 'account-tripwire' ) => $suspension->reason,
					)
				);
			}

			foreach ( $events as $event ) {
				$items[] = $this->create_item(
					'event-' . $event->id,
					array(
						__( 'Activity', 'account-tripwire' ) => $event->event_type,
						__( 'Time', 'account-tripwire' ) => wp_date( 'c', (int) $event->occurred_at ),
						__( 'IP address', 'account-tripwire' ) => $event->ip_address,
					)
				);
			}
		}

		return array(
			'data' => $items,
			'done' => count( $events ) < EXPORT_PAGE_SIZE,
		);
	}

	/**
	 * Describe one record in the form WordPress exports.
	 *
	 * @since 0.5.0
	 * @param string               $item_id Unique ID.
	 * @param array<string,string> $values  Values, keyed by label.
	 * @return array
	 */
	private function create_item( string $item_id, array $values ): array {
		$data = array();

		foreach ( $values as $name => $value ) {
			$data[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}

		return array(
			'group_id'    => 'account-tripwire',
			'group_label' => PLUGIN_NAME,
			'item_id'     => $item_id,
			'data'        => $data,
		);
	}

	/**
	 * Erase a user's events and past suspensions. A suspension still in force is kept, or erasing would end it.
	 *
	 * @since 0.5.0
	 * @param mixed $email_address The user's email address.
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public function erase( mixed $email_address ): array {
		$user          = is_string( $email_address ) ? get_user_by( 'email', $email_address ) : false;
		$removed_count = 0;
		$is_suspended  = false;
		$messages      = array();

		if ( $user instanceof \WP_User ) {
			$is_suspended  = Plugin::instance()->get_suspensions()->get_active( $user->ID ) instanceof Suspension;
			$events        = Plugin::instance()->get_events()->delete_for_user( $user->ID );
			$suspensions   = Plugin::instance()->get_suspensions()->delete_ended( $user->ID );
			$removed_count = (int) $events + (int) $suspensions;

			if ( $is_suspended ) {
				/* translators: %s is the plugin name, Account Tripwire */
				$messages[] = sprintf( __( '%s kept the record of this user\'s current suspension.', 'account-tripwire' ), PLUGIN_NAME );
			}

			if ( false === $events ) {
				/* translators: %s is the plugin name, Account Tripwire */
				$messages[] = sprintf( __( '%s could not erase this user\'s activity and IP addresses, because of a database error. Try again.', 'account-tripwire' ), PLUGIN_NAME );
			}

			if ( false === $suspensions ) {
				/* translators: %s is the plugin name, Account Tripwire */
				$messages[] = sprintf( __( '%s could not erase this user\'s past suspensions, because of a database error. Try again.', 'account-tripwire' ), PLUGIN_NAME );
			}
		}

		return array(
			'items_removed'  => $removed_count > 0,
			'items_retained' => array() !== $messages,
			'messages'       => $messages,
			// Always true: false makes WordPress call again at once, without end if the database keeps refusing.
			'done'           => true,
		);
	}

	/**
	 * Suggest text for the site's privacy policy.
	 *
	 * @since 0.5.0
	 */
	public function add_policy_content(): void {
		$text = __( 'To protect this site, we record when logged-in users do certain things, such as submitting a quiz or a comment, together with their IP address. If someone does them unusually fast, their account may be suspended automatically for a time. These records are deleted regularly. We keep a history of suspensions.', 'account-tripwire' );

		wp_add_privacy_policy_content( PLUGIN_NAME, wp_kses_post( wpautop( $text, false ) ) );
	}
}
