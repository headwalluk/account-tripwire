<?php
/**
 * History Table Template
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var Suspension[] $history   Suspensions, newest first
 * @var bool         $has_users Whether to show whose each one is
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$acttrip_page = Plugin::instance()->get_suspension_page();

if ( array() === $history ) {
	printf( '<p>%s</p>', esc_html__( 'No suspensions yet.', 'account-tripwire' ) );
} else {
	echo '<table class="widefat striped"><thead><tr>';

	if ( $has_users ) {
		printf( '<th scope="col">%s</th>', esc_html_x( 'User', 'column heading', 'account-tripwire' ) );
	}

	printf(
		'<th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th></tr></thead><tbody>',
		esc_html_x( 'Started', 'column heading: when a suspension started', 'account-tripwire' ),
		esc_html_x( 'Ends', 'column heading: when a suspension ends or ended', 'account-tripwire' ),
		esc_html_x( 'Status', 'column heading', 'account-tripwire' ),
		esc_html_x( 'Reason', 'column heading: why a user was suspended', 'account-tripwire' )
	);

	foreach ( $history as $acttrip_suspension ) {
		echo '<tr>';

		if ( $has_users ) {
			$acttrip_user = get_userdata( $acttrip_suspension->user_id );

			if ( $acttrip_user instanceof \WP_User ) {
				printf( '<td><a href="%s">%s</a></td>', esc_url( admin_url( 'user-edit.php?user_id=' . $acttrip_user->ID ) ), esc_html( $acttrip_user->user_login ) );
			} else {
				printf( '<td>%d</td>', (int) $acttrip_suspension->user_id );
			}
		}

		printf(
			'<td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( $acttrip_page->format_expiry( $acttrip_suspension->started_at ) ),
			esc_html( $acttrip_page->format_expiry( $acttrip_suspension->ended_at > 0 ? $acttrip_suspension->ended_at : $acttrip_suspension->expires_at ) ),
			esc_html( get_status_label( $acttrip_suspension ) ),
			esc_html( implode( ' ', array_filter( array( get_source_label( $acttrip_suspension ), $acttrip_suspension->reason ), 'strlen' ) ) )
		);
	}

	echo '</tbody></table>';
}
