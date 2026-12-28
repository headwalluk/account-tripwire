<?php
/**
 * Alerts Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Emails administrators about automatic suspensions and log-only alarms.
 *
 * @since 0.5.0
 */
class Alerts {

	/**
	 * Send an alert when an alarm has suspended a user. Suspensions made by hand send none.
	 *
	 * @since 0.5.0
	 * @param mixed $user_id The suspended user.
	 */
	public function send_suspension_alert( mixed $user_id ): void {
		$suspension = is_numeric( $user_id ) ? Plugin::instance()->get_suspensions()->get_active( (int) $user_id ) : null;

		if ( $suspension instanceof Suspension && $suspension->is_automatic() ) {
			$this->send( $suspension );
		}
	}

	/**
	 * Send an alert when a log-only alarm trips.
	 *
	 * @since 0.5.0
	 * @param mixed $user_id     User who tripped it.
	 * @param mixed $event_type  Type of the event that tripped it.
	 * @param mixed $event_count Events counted.
	 * @param mixed $alarm_id    The alarm's ID.
	 * @param mixed $is_log_only Whether nobody was suspended.
	 */
	public function send_log_only_alert( mixed $user_id, mixed $event_type, mixed $event_count, mixed $alarm_id, mixed $is_log_only ): void {
		if ( true === $is_log_only && is_numeric( $user_id ) && is_string( $alarm_id ) ) {
			$record = Plugin::instance()->get_suspensions()->get_last_log_only( (int) $user_id, $alarm_id );

			if ( $record instanceof Suspension ) {
				$this->send( $record );
			}
		}
	}

	/**
	 * Send one alert, in the site's language rather than the language of the user who caused it.
	 *
	 * @since 0.5.0
	 * @param Suspension $suspension The suspension, or the record of what would have been one.
	 */
	private function send( Suspension $suspension ): void {
		$user       = get_userdata( $suspension->user_id );
		$recipients = $this->get_recipients( $suspension->user_id );

		if ( $user instanceof \WP_User && array() !== $recipients ) {
			$has_switched = switch_to_locale( get_locale() );
			$site_name    = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
			$expiry       = Plugin::instance()->get_suspension_page()->format_expiry( $suspension->expires_at );

			if ( $suspension->is_log_only ) {
				/* translators: 1: site name, 2: username */
				$subject = sprintf( __( '[%1$s] Alarm tripped by %2$s', 'account-tripwire' ), $site_name, $user->user_login );
				/* translators: 1: username, 2: time and date */
				$summary = sprintf( __( '%1$s has tripped an alarm. Nobody was suspended, because the alarm only logs. Otherwise they would have been suspended until %2$s.', 'account-tripwire' ), $user->user_login, $expiry );
			} else {
				/* translators: 1: site name, 2: username */
				$subject = sprintf( __( '[%1$s] %2$s has been suspended', 'account-tripwire' ), $site_name, $user->user_login );
				/* translators: 1: username, 2: time and date */
				$summary = sprintf( __( '%1$s has been suspended until %2$s.', 'account-tripwire' ), $user->user_login, $expiry );
			}

			$body = implode(
				"\n\n",
				array(
					$summary,
					/* translators: %s says which alarm tripped, and how */
					sprintf( __( 'Reason: %s', 'account-tripwire' ), $suspension->reason ),
					/* translators: %s is a URL */
					sprintf( __( 'View or change this user: %s', 'account-tripwire' ), admin_url( 'user-edit.php?user_id=' . $user->ID ) ),
					/* translators: %s is a URL */
					sprintf( __( 'Change the alarms: %s', 'account-tripwire' ), get_settings_url( TAB_ALARMS ) ),
				)
			);

			if ( ! wp_mail( $recipients, $subject, $body ) ) {
				log_error( sprintf( 'The alert about user %d could not be sent.', $user->ID ) );
			}

			if ( $has_switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Get the addresses to send an alert to.
	 *
	 * @since 0.5.0
	 * @param int $user_id User the alert is about.
	 * @return string[]
	 */
	private function get_recipients( int $user_id ): array {
		$address_list = Plugin::instance()->get_settings()->get_string( OPTION_ALERT_ADDRESSES );
		$addresses    = array_map( 'trim', explode( ',', '' === $address_list ? (string) get_option( 'admin_email' ) : $address_list ) );

		/**
		 * Filters who is sent an alert. Return an empty array to send none.
		 *
		 * @since 0.5.0
		 * @param string[] $addresses Email addresses.
		 * @param int      $user_id   User the alert is about.
		 */
		$recipients = apply_filters( 'acttrip_alert_recipients', $addresses, $user_id );

		return array_values( array_filter( is_array( $recipients ) ? $recipients : $addresses, fn( mixed $address ): bool => is_string( $address ) && false !== is_email( $address ) ) );
	}
}
