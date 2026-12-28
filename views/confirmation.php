<?php
/**
 * Confirmation Template
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var string $heading     The question
 * @var string $explanation What will happen
 * @var string $button_text Text of the button that goes ahead
 * @var string $action      The admin-post action, also its nonce action
 * @var array  $fields      Hidden fields, keyed by name
 * @var string $cancel_url  Where to go instead
 * @var bool   $has_mistake Whether to offer "this was a mistake"
 * @var bool   $is_danger   Whether the button is red
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

printf( '<h2>%s</h2><p>%s</p>', esc_html( $heading ), esc_html( $explanation ) );
printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
wp_nonce_field( $action );
printf( '<input type="hidden" name="action" value="%s">', esc_attr( $action ) );

foreach ( $fields as $acttrip_name => $acttrip_value ) {
	printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $acttrip_name ), esc_attr( $acttrip_value ) );
}

if ( $has_mistake ) {
	printf(
		'<p><label><input type="checkbox" name="%s" value="1"> %s</label></p>',
		esc_attr( FIELD_IS_MISTAKE ),
		esc_html__( 'They were suspended by mistake, so don\'t count it as an offence', 'account-tripwire' )
	);
}

printf(
	'<p class="submit"><button type="submit" class="button %s">%s</button> <a href="%s" class="button account-tripwire-cancel">%s</a></p></form>',
	$is_danger ? 'account-tripwire-danger' : 'button-primary',
	esc_html( $button_text ),
	esc_url( $cancel_url ),
	esc_html_x( 'Cancel', 'link: leave without changing anything', 'account-tripwire' )
);
