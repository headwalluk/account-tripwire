<?php
/**
 * Alarms Tab Template
 *
 * @package Account_Tripwire
 * @since 0.5.0
 *
 * Variables available in this template:
 * @var array  $alarms          Stored alarms, keyed by ID
 * @var array  $event_types     Every known event type, with 'label' and 'is_registered'
 * @var string $plugin_mode     The plugin's mode, a MODE_* value
 * @var bool   $has_code_alarms Whether custom code may change the alarms
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

printf(
	'<p>%s</p>',
	esc_html__( 'Each alarm counts one type of activity by one user. When the count is reached within the time, the alarm trips. If several trip together, the longest suspension applies.', 'account-tripwire' )
);

if ( MODE_LOG_ONLY === $plugin_mode ) {
	printf( '<p><strong>%s</strong></p>', esc_html__( 'The plugin is set to Log only, so no alarm suspends anyone.', 'account-tripwire' ) );
}

if ( $has_code_alarms ) {
	printf( '<p><strong>%s</strong></p>', esc_html__( 'Custom code on this site also adds or changes alarms. Its changes aren\'t shown here. "wp acttrip alarms" lists the result.', 'account-tripwire' ) );
}

printf(
	'<p><a href="%s" class="button">%s</a></p>',
	esc_url( add_query_arg( QUERY_ARG_VIEW, VIEW_EDIT, get_settings_url( TAB_ALARMS ) ) ),
	esc_html__( 'Add an alarm', 'account-tripwire' )
);

echo '<table class="widefat striped"><thead><tr>';

foreach ( array(
	_x( 'Alarm', 'column heading', 'account-tripwire' ),
	_x( 'Activity', 'column heading: what an alarm counts', 'account-tripwire' ),
	_x( 'Trips at', 'column heading: the number that sets off an alarm', 'account-tripwire' ),
	_x( 'Suspends for', 'column heading: a length of time', 'account-tripwire' ),
	_x( 'Mode', 'column heading: alarm mode', 'account-tripwire' ),
	_x( 'Actions', 'column heading', 'account-tripwire' ),
) as $acttrip_heading ) {
	printf( '<th scope="col">%s</th>', esc_html( $acttrip_heading ) );
}

echo '</tr></thead><tbody>';

if ( array() === $alarms ) {
	printf( '<tr><td colspan="6">%s</td></tr>', esc_html__( 'There are no alarms, so nobody is suspended automatically.', 'account-tripwire' ) );
}

foreach ( $alarms as $acttrip_alarm_id => $acttrip_alarm ) {
	$acttrip_alarm_url = add_query_arg( QUERY_ARG_ALARM, $acttrip_alarm_id, get_settings_url( TAB_ALARMS ) );

	printf(
		'<tr><td><strong>%s</strong></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">%s</a> | <a href="%s">%s</a></td></tr>',
		esc_html( $acttrip_alarm['name'] ),
		esc_html( get_event_type_label( $acttrip_alarm['event_type'], $event_types ) ),
		esc_html(
			sprintf(
				/* translators: 1: number of events, 2: length of time, such as "10 seconds" */
				__( '%1$d within %2$s', 'account-tripwire' ),
				$acttrip_alarm['count'],
				format_duration( $acttrip_alarm['window'] )
			)
		),
		esc_html( format_duration( $acttrip_alarm['suspension'] ) ),
		esc_html( get_mode_labels()[ $acttrip_alarm['mode'] ] ),
		esc_url( add_query_arg( QUERY_ARG_VIEW, VIEW_EDIT, $acttrip_alarm_url ) ),
		esc_html_x( 'Edit', 'link: edit an alarm', 'account-tripwire' ),
		esc_url( add_query_arg( QUERY_ARG_VIEW, VIEW_DELETE, $acttrip_alarm_url ) ),
		esc_html_x( 'Delete', 'button: delete an alarm', 'account-tripwire' )
	);
}

echo '</tbody></table>';

printf(
	'<p class="account-tripwire-reset"><a href="%s" class="button account-tripwire-danger account-tripwire-open-dialog">%s</a></p>',
	esc_url( add_query_arg( QUERY_ARG_VIEW, VIEW_RESET, get_settings_url( TAB_ALARMS ) ) ),
	esc_html__( 'Reset all alarms to defaults', 'account-tripwire' )
);

printf( '<dialog class="account-tripwire-dialog" aria-label="%s">', esc_attr__( 'Reset all alarms to the defaults?', 'account-tripwire' ) );
Plugin::instance()->get_alarms_tab()->render_reset_confirmation();
echo '</dialog>';
