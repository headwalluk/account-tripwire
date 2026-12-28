<?php
/**
 * Private helper functions
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Get the default value of every setting, keyed by option name.
 *
 * @since 0.1.0
 * @return array<string,mixed>
 */
function get_default_settings(): array {
	static $default_settings = null;

	if ( null === $default_settings ) {
		$default_settings = array(
			OPTION_MODE                     => DEFAULT_MODE,
			OPTION_SUSPENSION_PAGE_ID       => DEFAULT_SUSPENSION_PAGE_ID,
			OPTION_ALERT_ADDRESSES          => DEFAULT_ALERT_ADDRESSES,
			OPTION_ALARMS                   => array(),
			OPTION_EVENT_RETENTION_DAYS     => DEFAULT_EVENT_RETENTION_DAYS,
			OPTION_DELETE_DATA_ON_UNINSTALL => DEFAULT_DELETE_DATA_ON_UNINSTALL,
			OPTION_ABILITIES_ENABLED        => DEFAULT_ABILITIES_ENABLED,
		);
	}

	return $default_settings;
}

/**
 * Write the default for each setting that isn't stored, leaving stored ones alone.
 *
 * @since 0.1.0
 */
function add_missing_settings(): void {
	foreach ( get_default_settings() as $option_name => $default_value ) {
		// add_option() does nothing when the option exists.
		add_option( $option_name, $default_value, '', true );
	}
}

/**
 * Log a genuine failure; always written, whatever WP_DEBUG says.
 *
 * @since 0.2.0
 * @param string $message Message to log.
 */
function log_error( string $message ): void {
	error_log( __NAMESPACE__ . ' [error]: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Failures log unconditionally.
}

/**
 * Create or upgrade one of the plugin's tables.
 *
 * @since 0.3.0
 * @param string $table_name Full table name.
 * @param string $columns    Column and key definitions, in the form dbDelta() needs.
 * @return bool Whether the table exists afterwards.
 */
function install_table( string $table_name, string $columns ): bool {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta( "CREATE TABLE {$table_name} (\n{$columns}\n) {$wpdb->get_charset_collate()};" );

	$is_installed = $table_name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Runs once per version, to check the result.

	if ( ! $is_installed ) {
		log_error( sprintf( 'The table %s could not be created: %s', $table_name, $wpdb->last_error ) );
	}

	return $is_installed;
}

/**
 * Whether a browser says that another website sent this request.
 *
 * Browsers always send Origin with a cross-site POST, and it may be the word "null".
 *
 * @since 0.3.0
 * @return bool False when there is no Origin header.
 */
function is_cross_site_request(): bool {
	$origin = $_SERVER['HTTP_ORIGIN'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared, never stored or printed.
	$host   = $_SERVER['HTTP_HOST'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared, never stored or printed.

	$origin_host = is_string( $origin ) ? (string) wp_parse_url( $origin, PHP_URL_HOST ) : '';
	$own_hosts   = array(
		(string) wp_parse_url( home_url(), PHP_URL_HOST ),
		(string) wp_parse_url( site_url(), PHP_URL_HOST ),
		(string) wp_parse_url( 'https://' . ( is_string( $host ) ? $host : '' ), PHP_URL_HOST ),
	);

	return '' !== $origin && ( '' === $origin_host || ! in_array( strtolower( $origin_host ), array_map( 'strtolower', $own_hosts ), true ) );
}

/**
 * Get the URL of the plugin's settings page.
 *
 * @since 0.1.0
 * @param string $tab A TAB_* value.
 * @return string
 */
function get_settings_url( string $tab = TAB_SETTINGS ): string {
	$url = admin_url( 'options-general.php?page=' . SETTINGS_PAGE_SLUG );

	return TAB_SETTINGS === $tab ? $url : add_query_arg( QUERY_ARG_TAB, $tab, $url );
}

/**
 * Stop unless an administrator sent this form themselves. Call it first in every admin-post handler.
 *
 * @since 0.5.0
 * @param string $action An ACTION_* value.
 */
function verify_admin_action( string $action ): void {
	check_admin_referer( $action );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'account-tripwire' ), '', array( 'response' => 403 ) );
	}
}

/**
 * Get a text value from the submitted form.
 *
 * @since 0.5.0
 * @param string $key Field name.
 * @return string '' when it is missing or not text.
 */
function get_posted_text( string $key ): string {
	$value = $_POST[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Callers use verify_admin_action() first; sanitised below.

	return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

/**
 * Get a text value from the URL. It only chooses what to show, unless the caller has checked a nonce.
 *
 * @since 0.5.0
 * @param string $key Query argument.
 * @return string '' when it is missing or not text.
 */
function get_query_text( string $key ): string {
	$value = $_GET[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Changes nothing by itself; sanitised below.

	return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

/**
 * Get the label of each unit of time an alarm can use, keyed by its length in seconds, longest first.
 *
 * @since 0.5.0
 * @return array<int,string>
 */
function get_duration_unit_labels(): array {
	return array(
		DAY_IN_SECONDS    => _x( 'days', 'unit of time in a drop-down', 'account-tripwire' ),
		HOUR_IN_SECONDS   => _x( 'hours', 'unit of time in a drop-down', 'account-tripwire' ),
		MINUTE_IN_SECONDS => _x( 'minutes', 'unit of time in a drop-down', 'account-tripwire' ),
		1                 => _x( 'seconds', 'unit of time in a drop-down', 'account-tripwire' ),
	);
}

/**
 * Split a length of time into a whole number of the longest unit that fits exactly.
 *
 * @since 0.5.0
 * @param int $seconds Length in seconds.
 * @return array{0: int, 1: int} The number, and the unit's length in seconds.
 */
function split_duration( int $seconds ): array {
	$unit = 1;

	foreach ( array( DAY_IN_SECONDS, HOUR_IN_SECONDS, MINUTE_IN_SECONDS ) as $unit_seconds ) {
		if ( 0 === $seconds % $unit_seconds ) {
			$unit = $unit_seconds;
			break;
		}
	}

	return array( intdiv( $seconds, $unit ), $unit );
}

/**
 * Turn a submitted number and unit back into seconds.
 *
 * @since 0.5.0
 * @param string $amount Submitted number.
 * @param string $unit   Submitted unit, as its length in seconds.
 * @return int 0 when either isn't valid, which no alarm accepts.
 */
function join_duration( string $amount, string $unit ): int {
	$options = array(
		'options' => array(
			'min_range' => 1,
			'max_range' => YEAR_IN_SECONDS,
		),
	);

	return array_key_exists( $unit, get_duration_unit_labels() ) ? (int) filter_var( $amount, FILTER_VALIDATE_INT, $options ) * (int) $unit : 0;
}

/**
 * Describe a length of time exactly, such as "90 seconds" or "5 days".
 *
 * Not human_time_diff(), which rounds: an alarm's limits must be shown as they are.
 *
 * @since 0.5.0
 * @param int $seconds Length in seconds.
 * @return string
 */
function format_duration( int $seconds ): string {
	list( $amount, $unit ) = split_duration( $seconds );

	if ( DAY_IN_SECONDS === $unit ) {
		/* translators: %d is a number of days */
		$text = _n( '%d day', '%d days', $amount, 'account-tripwire' );
	} elseif ( HOUR_IN_SECONDS === $unit ) {
		/* translators: %d is a number of hours */
		$text = _n( '%d hour', '%d hours', $amount, 'account-tripwire' );
	} elseif ( MINUTE_IN_SECONDS === $unit ) {
		/* translators: %d is a number of minutes */
		$text = _n( '%d minute', '%d minutes', $amount, 'account-tripwire' );
	} else {
		/* translators: %d is a number of seconds */
		$text = _n( '%d second', '%d seconds', $amount, 'account-tripwire' );
	}

	return sprintf( $text, $amount );
}

/**
 * Find a user by ID, login or email address, in that order.
 *
 * @since 0.7.0
 * @param string $identifier User ID, login or email address.
 * @return ?\WP_User
 */
function find_user( string $identifier ): ?\WP_User {
	$user = false;

	foreach ( array( 'id', 'login', 'email' ) as $field ) {
		$user = 'id' === $field && ! ctype_digit( $identifier ) ? false : get_user_by( $field, $identifier );

		if ( $user instanceof \WP_User ) {
			break;
		}
	}

	return $user instanceof \WP_User ? $user : null;
}

/**
 * Get the label of each alarm mode.
 *
 * @since 0.5.0
 * @return array<string,string>
 */
function get_mode_labels(): array {
	return array(
		MODE_SUSPEND  => _x( 'Suspend', 'alarm mode', 'account-tripwire' ),
		MODE_LOG_ONLY => _x( 'Log only', 'alarm mode', 'account-tripwire' ),
		MODE_OFF      => _x( 'Off', 'alarm mode', 'account-tripwire' ),
	);
}

/**
 * Get the label of an event type, marked when no active integration reports it.
 *
 * @since 0.5.0
 * @param string $event_type  Event type.
 * @param array  $event_types Known types, from Plugin::get_event_types().
 * @return string
 */
function get_event_type_label( string $event_type, array $event_types ): string {
	$label = $event_types[ $event_type ]['label'] ?? $event_type;

	if ( ! ( $event_types[ $event_type ]['is_registered'] ?? false ) ) {
		/* translators: %s is the technical name of an activity */
		$label = sprintf( __( '%s (not registered)', 'account-tripwire' ), $label );
	}

	return $label;
}

/**
 * Describe where a suspension stands.
 *
 * @since 0.5.0
 * @param Suspension $suspension The suspension.
 * @return string
 */
function get_status_label( Suspension $suspension ): string {
	$labels = array(
		SUSPENSION_STATUS_LOG_ONLY => _x( 'Logged only, not suspended', 'suspension status', 'account-tripwire' ),
		SUSPENSION_STATUS_ACTIVE   => _x( 'Suspended', 'suspension status', 'account-tripwire' ),
		SUSPENSION_STATUS_MISTAKE  => _x( 'Ended early, as a mistake', 'suspension status', 'account-tripwire' ),
		SUSPENSION_STATUS_ENDED    => _x( 'Ended early', 'suspension status', 'account-tripwire' ),
		SUSPENSION_STATUS_EXPIRED  => _x( 'Expired', 'suspension status', 'account-tripwire' ),
	);

	return $labels[ $suspension->get_status() ];
}

/**
 * Say who made a suspension by hand.
 *
 * @since 0.5.0
 * @param Suspension $suspension The suspension.
 * @return string '' for an automatic one, whose reason names the alarm.
 */
function get_source_label( Suspension $suspension ): string {
	$creator = get_userdata( $suspension->created_by );

	if ( $suspension->is_automatic() ) {
		$label = '';
	} elseif ( $creator instanceof \WP_User ) {
		/* translators: %s is a username */
		$label = sprintf( __( 'By %s.', 'account-tripwire' ), $creator->user_login );
	} else {
		$label = __( 'By hand.', 'account-tripwire' );
	}

	return $label;
}
