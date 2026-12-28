<?php
/**
 * Profile Section Template
 *
 * Every field names PROFILE_FORM_ID in its form attribute, because this is printed inside WordPress's own form.
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var ?Suspension  $suspension The user's current suspension
 * @var Suspension[] $history    Their latest suspensions, newest first
 * @var bool         $has_users  Whether the table shows whose each one is
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

printf( '<h2>%s</h2>', esc_html( PLUGIN_NAME ) );
echo '<table class="form-table" role="presentation"><tbody>';

if ( $suspension instanceof Suspension ) {
	printf(
		'<tr><th scope="row">%s</th><td><p>%s</p><p><label><input type="checkbox" form="%4$s" name="%3$s" value="1"> %5$s</label></p><p><button type="submit" form="%4$s" name="%6$s" value="%7$s" class="button">%8$s</button></p></td></tr>',
		esc_html_x( 'Suspended', 'the user is suspended now', 'account-tripwire' ),
		esc_html(
			sprintf(
				/* translators: %s is a time and date */
				__( 'Until %s', 'account-tripwire' ),
				Plugin::instance()->get_suspension_page()->format_expiry( $suspension->expires_at )
			)
		),
		esc_attr( FIELD_IS_MISTAKE ),
		esc_attr( PROFILE_FORM_ID ),
		esc_html__( 'This was a mistake, so don\'t count it as an offence', 'account-tripwire' ),
		esc_attr( FIELD_CHANGE ),
		esc_attr( BULK_ACTION_UNSUSPEND ),
		esc_html_x( 'Unsuspend', 'button', 'account-tripwire' )
	);
}

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="number" form="%3$s" name="%1$s" id="%1$s" value="%4$d" min="%5$d" max="%6$d" class="small-text"> %7$s</td></tr>',
	esc_attr( FIELD_HOURS ),
	$suspension instanceof Suspension ? esc_html__( 'Suspend for longer', 'account-tripwire' ) : esc_html_x( 'Suspend for', 'field label: a length of time', 'account-tripwire' ),
	esc_attr( PROFILE_FORM_ID ),
	(int) DEFAULT_SUSPENSION_HOURS,
	(int) SUSPENSION_HOURS_MIN,
	(int) SUSPENSION_HOURS_MAX,
	esc_html_x( 'hours from now', 'unit suffix after a number input', 'account-tripwire' )
);

// Lengthening a suspension keeps its reason, so there is no field for a new one.
if ( null === $suspension ) {
	printf(
		'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" form="%3$s" name="%1$s" id="%1$s" maxlength="%4$d" class="regular-text"><p class="description">%5$s</p></td></tr>',
		esc_attr( FIELD_REASON ),
		esc_html_x( 'Reason', 'field label: why a user is suspended', 'account-tripwire' ),
		esc_attr( PROFILE_FORM_ID ),
		(int) SUSPENSION_REASON_MAX_LENGTH,
		esc_html__( 'Optional. The user doesn\'t see it.', 'account-tripwire' )
	);
}

printf(
	'<tr><th scope="row"></th><td><button type="submit" form="%s" name="%s" value="%s" class="button">%s</button></td></tr>',
	esc_attr( PROFILE_FORM_ID ),
	esc_attr( FIELD_CHANGE ),
	esc_attr( BULK_ACTION_SUSPEND ),
	esc_html_x( 'Suspend', 'button: suspend a user', 'account-tripwire' )
);

echo '</tbody></table>';

if ( array() !== $history ) {
	printf( '<h3>%s</h3>', esc_html__( 'Suspension history', 'account-tripwire' ) );

	require ACTTRIP_PATH . 'views/history-table.php';
}
