<?php
/**
 * Settings Page Template
 *
 * @package Account_Tripwire
 * @since 0.1.0
 *
 * Variables available in this template:
 * @var array  $tabs                     Tab labels, keyed by TAB_* value
 * @var string $current_tab              Tab to show
 * @var string $mode                     Current mode, a MODE_* value
 * @var int    $suspension_page_id       Page shown to suspended users, or 0
 * @var string $alert_addresses          Comma-separated addresses, or ''
 * @var int    $event_retention_days     Days to keep events
 * @var bool   $delete_data_on_uninstall Whether uninstalling deletes all plugin data
 * @var bool   $abilities_enabled        Whether AI agents can query the plugin
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$acttrip_mode_choices = array(
	MODE_SUSPEND  => array(
		'label'       => __( 'Detect and suspend', 'account-tripwire' ),
		'description' => __( 'Suspends a user when an alarm trips.', 'account-tripwire' ),
	),
	MODE_LOG_ONLY => array(
		'label'       => __( 'Log only', 'account-tripwire' ),
		'description' => __( 'Records alarms, but suspends nobody automatically. Suspensions you make by hand still apply.', 'account-tripwire' ),
	),
	MODE_OFF      => array(
		'label'       => _x( 'Off', 'plugin mode', 'account-tripwire' ),
		'description' => __( 'Records nothing, and suspended users can use the site.', 'account-tripwire' ),
	),
);

echo '<div class="wrap">';
printf( '<h1>%s</h1>', esc_html( get_admin_page_title() ) );
printf( '<nav class="nav-tab-wrapper" aria-label="%s">', esc_attr_x( 'Settings sections', 'accessible label for the tabs', 'account-tripwire' ) );

foreach ( $tabs as $acttrip_tab => $acttrip_tab_label ) {
	printf(
		'<a href="%s" class="nav-tab%s"%s>%s</a>',
		esc_url( get_settings_url( $acttrip_tab ) ),
		$current_tab === $acttrip_tab ? ' nav-tab-active' : '',
		$current_tab === $acttrip_tab ? ' aria-current="page"' : '',
		esc_html( $acttrip_tab_label )
	);
}

echo '</nav>';

if ( TAB_ALARMS === $current_tab ) {
	Plugin::instance()->get_alarms_tab()->render();
	echo '</div>';
	return;
}

if ( TAB_SUSPENSIONS === $current_tab ) {
	Plugin::instance()->get_suspensions_tab()->render();
	echo '</div>';
	return;
}

echo '<form method="post" action="options.php">';
settings_fields( SETTINGS_GROUP );

echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row">%1$s</th><td><fieldset><legend class="screen-reader-text"><span>%1$s</span></legend>',
	esc_html_x( 'Mode', 'settings field label', 'account-tripwire' )
);

foreach ( $acttrip_mode_choices as $acttrip_mode_value => $acttrip_mode_choice ) {
	printf(
		'<p><label><input type="radio" name="%s" value="%s" %s> <strong>%s</strong></label><br><span class="description">%s</span></p>',
		esc_attr( OPTION_MODE ),
		esc_attr( $acttrip_mode_value ),
		checked( $mode, $acttrip_mode_value, false ),
		esc_html( $acttrip_mode_choice['label'] ),
		esc_html( $acttrip_mode_choice['description'] )
	);
}

echo '</fieldset></td></tr>';

printf(
	'<tr><th scope="row"><label for="%s">%s</label></th><td>',
	esc_attr( OPTION_SUSPENSION_PAGE_ID ),
	esc_html__( 'Suspension page', 'account-tripwire' )
);

$acttrip_page_dropdown = wp_dropdown_pages(
	array(
		'echo'              => false,
		'name'              => esc_attr( OPTION_SUSPENSION_PAGE_ID ),
		'id'                => esc_attr( OPTION_SUSPENSION_PAGE_ID ),
		'selected'          => (int) $suspension_page_id,
		'show_option_none'  => esc_html__( 'None: use the built-in message', 'account-tripwire' ),
		'option_none_value' => '0',
	)
);

// A site with no published pages gets no dropdown; the hidden field keeps the setting in the form.
if ( '' === $acttrip_page_dropdown ) {
	printf(
		'<input type="hidden" name="%s" value="0">%s',
		esc_attr( OPTION_SUSPENSION_PAGE_ID ),
		esc_html__( 'This site has no published pages, so the built-in message is used.', 'account-tripwire' )
	);
} else {
	echo $acttrip_page_dropdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built and escaped by wp_dropdown_pages().
}

printf(
	'<p class="description">%s</p></td></tr>',
	esc_html(
		sprintf(
			/* translators: 1 and 2: shortcodes to copy */
			__( 'The page suspended users see instead of the site. On it, you can use %1$s and %2$s.', 'account-tripwire' ),
			'[' . SHORTCODE_SUSPENDED_UNTIL . ']',
			'[' . SHORTCODE_LOGOUT_LINK . ']'
		)
	)
);

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" name="%1$s" id="%1$s" value="%3$s" class="regular-text"><p class="description">%4$s</p></td></tr>',
	esc_attr( OPTION_ALERT_ADDRESSES ),
	esc_html__( 'Send alerts to', 'account-tripwire' ),
	esc_attr( $alert_addresses ),
	esc_html__( 'Email addresses, separated by commas. They are told when an alarm trips, at most once an hour. Leave blank to send no alerts.', 'account-tripwire' )
);

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="number" name="%1$s" id="%1$s" value="%3$d" min="%4$d" max="%5$d" class="small-text"> %6$s<p class="description">%7$s</p></td></tr>',
	esc_attr( OPTION_EVENT_RETENTION_DAYS ),
	esc_html__( 'Keep events for', 'account-tripwire' ),
	(int) $event_retention_days,
	(int) EVENT_RETENTION_DAYS_MIN,
	(int) EVENT_RETENTION_DAYS_MAX,
	esc_html_x( 'days', 'unit suffix after a number input', 'account-tripwire' ),
	esc_html__( 'Events include the user\'s IP address. They are kept for longer if an alarm needs them.', 'account-tripwire' )
);

printf(
	'<tr><th scope="row">%s</th><td><label><input type="checkbox" name="%s" value="1" %s> %s</label><p class="description">%s</p></td></tr>',
	esc_html__( 'AI agents', 'account-tripwire' ),
	esc_attr( OPTION_ABILITIES_ENABLED ),
	checked( $abilities_enabled, true, false ),
	esc_html__( 'Let AI agents ask about suspensions and activity', 'account-tripwire' ),
	esc_html__( 'This is read-only, and the agent must sign in as an administrator. Answers include usernames and IP addresses, which an agent usually sends to the company that runs it.', 'account-tripwire' )
);

printf(
	'<tr><th scope="row">%s</th><td><label><input type="checkbox" name="%s" value="1" %s> %s</label></td></tr>',
	esc_html__( 'Uninstalling', 'account-tripwire' ),
	esc_attr( OPTION_DELETE_DATA_ON_UNINSTALL ),
	checked( $delete_data_on_uninstall, true, false ),
	esc_html__( 'Delete all plugin data when the plugin is deleted', 'account-tripwire' )
);

echo '</tbody></table>';

submit_button();

echo '</form></div>';
