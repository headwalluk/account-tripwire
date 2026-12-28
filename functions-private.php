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
 * Get the URL of the plugin's settings page.
 *
 * @since 0.1.0
 * @return string
 */
function get_settings_url(): string {
	return admin_url( 'options-general.php?page=' . SETTINGS_PAGE_SLUG );
}
