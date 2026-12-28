<?php
/**
 * Alarm Form Template
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var string $alarm_id    Alarm being edited, or '' for a new one
 * @var array  $alarm       Its values
 * @var array  $event_types Every known event type, with 'label' and 'is_registered'
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$acttrip_durations = array(
	'window'     => array(
		'label'       => _x( 'Within', 'field label: a length of time', 'account-tripwire' ),
		'description' => __( 'The count must be reached within this time.', 'account-tripwire' ),
	),
	'suspension' => array(
		'label'       => _x( 'Suspend for', 'field label: a length of time', 'account-tripwire' ),
		'description' => __( 'From one minute to a year.', 'account-tripwire' ),
	),
);

printf( '<h2>%s</h2>', '' === $alarm_id ? esc_html__( 'Add an alarm', 'account-tripwire' ) : esc_html__( 'Edit an alarm', 'account-tripwire' ) );
printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
wp_nonce_field( ACTION_SAVE_ALARM );
printf( '<input type="hidden" name="action" value="%s">', esc_attr( ACTION_SAVE_ALARM ) );
printf( '<input type="hidden" name="%s" value="%s">', esc_attr( QUERY_ARG_ALARM ), esc_attr( $alarm_id ) );

echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="alarm_name">%s</label></th><td><input type="text" name="alarm_name" id="alarm_name" value="%s" class="regular-text" maxlength="100" required></td></tr>',
	esc_html_x( 'Name', 'field label: alarm name', 'account-tripwire' ),
	esc_attr( $alarm['name'] )
);

printf(
	'<tr><th scope="row"><label for="alarm_event_type">%s</label></th><td><select name="alarm_event_type" id="alarm_event_type">',
	esc_html__( 'Activity to count', 'account-tripwire' )
);

foreach ( array_keys( $event_types ) as $acttrip_event_type ) {
	printf(
		'<option value="%s" %s>%s</option>',
		esc_attr( $acttrip_event_type ),
		selected( $alarm['event_type'], $acttrip_event_type, false ),
		esc_html( get_event_type_label( $acttrip_event_type, $event_types ) )
	);
}

echo '</select></td></tr>';

printf(
	'<tr><th scope="row"><label for="alarm_count">%s</label></th><td><input type="number" name="alarm_count" id="alarm_count" value="%d" min="%d" max="%d" class="small-text" required><p class="description">%s</p></td></tr>',
	esc_html__( 'Trip when the count reaches', 'account-tripwire' ),
	(int) $alarm['count'],
	(int) ALARM_COUNT_MIN,
	(int) ALARM_COUNT_MAX,
	esc_html__( 'To allow one and stop the second, enter 2.', 'account-tripwire' )
);

foreach ( $acttrip_durations as $acttrip_field => $acttrip_duration ) {
	list( $acttrip_amount, $acttrip_unit ) = split_duration( $alarm[ $acttrip_field ] );

	printf(
		'<tr><th scope="row"><label for="alarm_%1$s_amount">%2$s</label></th><td><input type="number" name="alarm_%1$s_amount" id="alarm_%1$s_amount" value="%3$d" min="1" class="small-text" required> <select name="alarm_%1$s_unit" aria-label="%4$s">',
		esc_attr( $acttrip_field ),
		esc_html( $acttrip_duration['label'] ),
		(int) $acttrip_amount,
		esc_attr_x( 'Unit of time', 'accessible label for a drop-down', 'account-tripwire' )
	);

	foreach ( get_duration_unit_labels() as $acttrip_unit_seconds => $acttrip_unit_label ) {
		printf( '<option value="%d" %s>%s</option>', (int) $acttrip_unit_seconds, selected( $acttrip_unit, $acttrip_unit_seconds, false ), esc_html( $acttrip_unit_label ) );
	}

	printf( '</select><p class="description">%s</p></td></tr>', esc_html( $acttrip_duration['description'] ) );
}

printf(
	'<tr><th scope="row">%1$s</th><td><fieldset><legend class="screen-reader-text"><span>%1$s</span></legend>',
	esc_html_x( 'Mode', 'settings field label', 'account-tripwire' )
);

foreach ( get_mode_labels() as $acttrip_mode => $acttrip_mode_label ) {
	printf(
		'<p><label><input type="radio" name="alarm_mode" value="%s" %s> %s</label></p>',
		esc_attr( $acttrip_mode ),
		checked( $alarm['mode'], $acttrip_mode, false ),
		esc_html( $acttrip_mode_label )
	);
}

echo '</fieldset></td></tr></tbody></table>';

printf(
	'<p class="submit"><button type="submit" class="button button-primary">%s</button> <a href="%s" class="button">%s</a></p></form>',
	esc_html__( 'Save alarm', 'account-tripwire' ),
	esc_url( get_settings_url( TAB_ALARMS ) ),
	esc_html_x( 'Cancel', 'link: leave without changing anything', 'account-tripwire' )
);
