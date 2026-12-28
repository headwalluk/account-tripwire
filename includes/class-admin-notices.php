<?php
/**
 * Admin Notices Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Shows the result of an action after the redirect that follows it.
 *
 * @since 0.5.0
 */
class Admin_Notices {

	/**
	 * Redirect to an admin page that will show a result.
	 *
	 * @since 0.5.0
	 * @param string $url    Admin URL.
	 * @param string $notice A NOTICE_* value.
	 * @param int    $count  How many users it applies to, for notices that say so.
	 */
	public function redirect( string $url, string $notice, int $count = 0 ): never {
		$url = remove_query_arg( array( QUERY_ARG_NOTICE, QUERY_ARG_COUNT ), $url );

		wp_safe_redirect(
			add_query_arg(
				array(
					QUERY_ARG_NOTICE => $notice,
					QUERY_ARG_COUNT  => $count,
				),
				$url
			)
		);
		exit;
	}

	/**
	 * Show the result named in the URL.
	 *
	 * @since 0.5.0
	 */
	public function render(): void {
		$notice  = get_query_text( QUERY_ARG_NOTICE );
		$count   = absint( get_query_text( QUERY_ARG_COUNT ) );
		$message = current_user_can( 'manage_options' ) ? $this->get_message( $notice, $count ) : '';

		if ( '' !== $message ) {
			wp_admin_notice(
				esc_html( $message ),
				array(
					'type'        => in_array( $notice, NOTICES_ERROR, true ) ? 'error' : 'success',
					'dismissible' => true,
				)
			);
		}
	}

	/**
	 * Get the text of a notice.
	 *
	 * @since 0.5.0
	 * @param string $notice A NOTICE_* value.
	 * @param int    $count  Number of users.
	 * @return string '' when there is no such notice.
	 */
	private function get_message( string $notice, int $count ): string {
		$messages = array(
			/* translators: %d is a number of users */
			NOTICE_SUSPENDED     => sprintf( _n( '%d user suspended.', '%d users suspended.', $count, 'account-tripwire' ), $count ),
			/* translators: %d is a number of users */
			NOTICE_UNSUSPENDED   => sprintf( _n( '%d user is no longer suspended.', '%d users are no longer suspended.', $count, 'account-tripwire' ), $count ),
			NOTICE_NOT_CHANGED   => __( 'Nothing was changed. You can\'t suspend yourself, and a suspension can\'t be made shorter.', 'account-tripwire' ),
			NOTICE_FAILED        => __( 'A change could not be saved, because of a database error. Check who is suspended, then try again. The PHP error log has the details.', 'account-tripwire' ),
			NOTICE_INVALID_HOURS => __( 'The user was not suspended, because the number of hours is not valid.', 'account-tripwire' ),
			NOTICE_ALARM_SAVED   => __( 'Alarm saved.', 'account-tripwire' ),
			NOTICE_ALARM_DELETED => __( 'Alarm deleted.', 'account-tripwire' ),
			NOTICE_ALARM_INVALID => __( 'The alarm was not saved, because one of its values is missing or out of range.', 'account-tripwire' ),
			NOTICE_ALARMS_RESET  => __( 'All alarms have been reset to the defaults.', 'account-tripwire' ),
			NOTICE_RESET_FAILED  => __( 'The alarms could not be reset, because of a database error. The PHP error log has the details.', 'account-tripwire' ),
		);

		return $messages[ $notice ] ?? '';
	}

	/**
	 * Let WordPress take the result out of the address bar, so a reload doesn't show it again.
	 *
	 * @since 0.5.0
	 * @param mixed $query_args Names of query arguments to remove.
	 * @return mixed
	 */
	public function add_removable_query_args( mixed $query_args ): mixed {
		return is_array( $query_args ) ? array_merge( $query_args, array( QUERY_ARG_NOTICE, QUERY_ARG_COUNT ) ) : $query_args;
	}
}
