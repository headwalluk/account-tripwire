<?php
/**
 * Suspensions Tab Template
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var int          $suspended_count Number of users suspended now
 * @var Suspension[] $history         Latest suspensions of all users, newest first
 * @var bool         $has_users       Whether the table shows whose each one is
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

if ( $suspended_count > 0 ) {
	printf(
		'<p>%s <a href="%s">%s</a></p><p><a href="%s" class="button">%s</a></p>',
		/* translators: %d is a number of users */
		esc_html( sprintf( _n( '%d user is suspended.', '%d users are suspended.', $suspended_count, 'account-tripwire' ), $suspended_count ) ),
		esc_url( admin_url( 'users.php?' . QUERY_ARG_SUSPENDED . '=1' ) ),
		esc_html__( 'View them on the Users screen', 'account-tripwire' ),
		esc_url( add_query_arg( QUERY_ARG_VIEW, VIEW_UNSUSPEND_ALL, get_settings_url( TAB_SUSPENSIONS ) ) ),
		esc_html__( 'Unsuspend all', 'account-tripwire' )
	);
} else {
	printf( '<p>%s</p>', esc_html__( 'Nobody is suspended.', 'account-tripwire' ) );
}

printf( '<h2>%s</h2>', esc_html_x( 'Latest', 'heading: most recent suspensions', 'account-tripwire' ) );

require ACTTRIP_PATH . 'views/history-table.php';
