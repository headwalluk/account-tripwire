<?php
/**
 * Suspension Page Class
 *
 * @package Account_Tripwire
 * @since 0.2.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * The page chosen by the site operator, its shortcodes and the messages shown without it.
 *
 * @since 0.2.0
 */
class Suspension_Page {

	/**
	 * Get the chosen page's ID.
	 *
	 * @since 0.2.0
	 * @return int 0 when none is chosen, or the page isn't published or needs a password.
	 */
	public function get_page_id(): int {
		$page_id   = Plugin::instance()->get_settings()->get_int( OPTION_SUSPENSION_PAGE_ID );
		$page      = $page_id > 0 ? get_post( $page_id ) : null;
		$is_usable = $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && '' === $page->post_password;

		return $is_usable ? $page_id : 0;
	}

	/**
	 * Get the chosen page's URL.
	 *
	 * @since 0.2.0
	 * @return string '' when there is no usable page.
	 */
	public function get_url(): string {
		$page_id = $this->get_page_id();

		return $page_id > 0 ? (string) get_permalink( $page_id ) : '';
	}

	/**
	 * Format an expiry time in the site's time zone and formats.
	 *
	 * @since 0.2.0
	 * @param int $expires_at Unix timestamp.
	 * @return string
	 */
	public function format_expiry( int $expires_at ): string {
		return sprintf(
			/* translators: 1: time, 2: date */
			_x( '%1$s on %2$s', 'time and date', 'account-tripwire' ),
			(string) wp_date( (string) get_option( 'time_format' ), $expires_at ),
			(string) wp_date( (string) get_option( 'date_format' ), $expires_at )
		);
	}

	/**
	 * Get the plain-text message for a suspended user.
	 *
	 * @since 0.2.0
	 * @param Suspension $suspension The user's suspension.
	 * @return string
	 */
	public function get_message( Suspension $suspension ): string {
		return sprintf(
			/* translators: %s: time and date, such as "5:30 pm on 3 March 2027" */
			__( 'We detected unusual activity on your account, so it is suspended until %s.', 'account-tripwire' ),
			$this->format_expiry( $suspension->expires_at )
		);
	}

	/**
	 * Show the built-in message with a 403 status, and end the request.
	 *
	 * @since 0.2.0
	 * @param Suspension $suspension The user's suspension.
	 */
	public function show_built_in_message( Suspension $suspension ): never {
		$title = __( 'Your account is temporarily suspended', 'account-tripwire' );

		wp_die(
			sprintf(
				'<h1>%s</h1><p>%s</p><p>%s</p><p>%s</p>',
				esc_html( $title ),
				esc_html( $this->get_message( $suspension ) ),
				esc_html__( 'If you think this is a mistake, please contact the site owner.', 'account-tripwire' ),
				$this->get_logout_link() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_logout_link().
			),
			esc_html( $title ),
			array( 'response' => 403 )
		);

		// A replaced wp_die() handler could return.
		exit;
	}

	/**
	 * Render the [acttrip_suspended_until] shortcode.
	 *
	 * @since 0.2.0
	 * @return string '' for anyone who isn't suspended.
	 */
	public function render_suspended_until(): string {
		$suspension = Plugin::instance()->get_request_guard()->get_current_suspension();

		return $suspension instanceof Suspension ? esc_html( $this->format_expiry( $suspension->expires_at ) ) : '';
	}

	/**
	 * Render the [acttrip_logout_link] shortcode.
	 *
	 * @since 0.2.0
	 * @return string '' for anyone who isn't suspended.
	 */
	public function render_logout_link(): string {
		$suspension = Plugin::instance()->get_request_guard()->get_current_suspension();

		return $suspension instanceof Suspension ? $this->get_logout_link() : '';
	}

	/**
	 * Build a log out link that returns to the home page.
	 *
	 * @since 0.2.0
	 * @return string Escaped HTML.
	 */
	private function get_logout_link(): string {
		return sprintf( '<a href="%s">%s</a>', esc_url( wp_logout_url( home_url( '/' ) ) ), esc_html__( 'Log out', 'account-tripwire' ) );
	}
}
