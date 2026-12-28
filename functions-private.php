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
 * @return string
 */
function get_settings_url(): string {
	return admin_url( 'options-general.php?page=' . SETTINGS_PAGE_SLUG );
}
