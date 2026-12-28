<?php
/**
 * Comments Integration Class
 *
 * @package Account_Tripwire
 * @since 0.3.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Reports logged-in users' attempts to post a WordPress comment.
 *
 * @since 0.3.0
 */
class Comments_Integration implements Integration {

	/**
	 * Get the integration's permanent ID.
	 *
	 * @since 0.3.0
	 * @return string
	 */
	public function get_id(): string {
		return 'comments';
	}

	/**
	 * Comments are part of WordPress.
	 *
	 * @since 0.3.0
	 * @return bool
	 */
	public function is_available(): bool {
		return true;
	}

	/**
	 * Get the event types it reports.
	 *
	 * @since 0.3.0
	 * @return array<string,string>
	 */
	public function get_event_types(): array {
		return array( EVENT_COMMENT_ATTEMPTED => __( 'Comment attempted', 'account-tripwire' ) );
	}

	/**
	 * Get its default alarms.
	 *
	 * @since 0.3.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	public function get_default_alarms(): array {
		return array(
			'comments_burst' => array(
				'name'       => __( 'Comment burst', 'account-tripwire' ),
				'event_type' => EVENT_COMMENT_ATTEMPTED,
				'count'      => 5,
				'window'     => MINUTE_IN_SECONDS,
				'suspension' => HOUR_IN_SECONDS,
				'mode'       => MODE_LOG_ONLY,
			),
		);
	}

	/**
	 * Attach its hook, ahead of WordPress's own flood check at priority 10, which ends the request.
	 *
	 * @since 0.3.0
	 */
	public function register_hooks(): void {
		add_action( 'check_comment_flood', array( $this, 'report_attempt' ), 5, 0 );
	}

	/**
	 * Report an attempt to comment.
	 *
	 * Moderators are skipped, as they are by WordPress's flood check. The comment form has no nonce for
	 * ordinary users, so a form sent from another website is skipped too. The APIs have their own checks.
	 *
	 * @since 0.3.0
	 */
	public function report_attempt(): void {
		$user_id = get_current_user_id();
		$is_api  = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST );

		if ( $user_id > 0 && ! current_user_can( 'moderate_comments' ) && ( $is_api || ! is_cross_site_request() ) ) {
			Plugin::instance()->get_alarm_monitor()->handle_event( $user_id, EVENT_COMMENT_ATTEMPTED );
		}
	}
}
