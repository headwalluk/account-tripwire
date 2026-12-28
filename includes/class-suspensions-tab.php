<?php
/**
 * Suspensions Tab Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * The Suspensions tab of the settings page: the history, and ending every suspension at once.
 *
 * @since 0.5.0
 */
class Suspensions_Tab {

	/**
	 * Show the history, or the question before ending every suspension.
	 *
	 * @since 0.5.0
	 */
	public function render(): void {
		$suspensions     = Plugin::instance()->get_suspensions();
		$suspended_count = $suspensions->count_active();

		if ( VIEW_UNSUSPEND_ALL === get_query_text( QUERY_ARG_VIEW ) && $suspended_count > 0 ) {
			/* translators: %d is a number of users */
			$heading     = sprintf( _n( 'Unsuspend %d user?', 'Unsuspend all %d users?', $suspended_count, 'account-tripwire' ), $suspended_count );
			$explanation = __( 'They will be able to use the site straight away, and their counts start again from zero.', 'account-tripwire' );
			$button_text = __( 'Unsuspend all', 'account-tripwire' );
			$action      = ACTION_UNSUSPEND_ALL;
			$fields      = array();
			$cancel_url  = get_settings_url( TAB_SUSPENSIONS );
			$has_mistake = true;
			$is_danger   = false;

			require ACTTRIP_PATH . 'views/confirmation.php';
		} else {
			$total_count  = $suspensions->count_history();
			$page_count   = max( 1, (int) ceil( $total_count / HISTORY_TAB_ROWS ) );
			$current_page = min( $page_count, max( 1, absint( get_query_text( QUERY_ARG_PAGE ) ) ) );
			$history      = $suspensions->get_history( 0, HISTORY_TAB_ROWS, ( $current_page - 1 ) * HISTORY_TAB_ROWS );
			$has_users    = true;

			// Load the page's users in one query, not one each.
			cache_users( array_unique( array_merge( array_column( $history, 'user_id' ), array_filter( array_column( $history, 'created_by' ) ) ) ) );

			require ACTTRIP_PATH . 'views/suspensions-tab.php';
		}
	}

	/**
	 * End every suspension.
	 *
	 * @since 0.5.0
	 */
	public function unsuspend_all(): never {
		verify_admin_action( ACTION_UNSUSPEND_ALL );

		$ended_count = Plugin::instance()->get_suspensions()->unsuspend_all( get_current_user_id(), '1' === get_posted_text( FIELD_IS_MISTAKE ) );

		Plugin::instance()->get_admin_notices()->redirect( get_settings_url( TAB_SUSPENSIONS ), false === $ended_count ? NOTICE_FAILED : NOTICE_UNSUSPENDED, (int) $ended_count );
	}
}
