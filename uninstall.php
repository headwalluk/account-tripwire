<?php
/**
 * Account Tripwire: Uninstaller
 *
 * Runs when the plugin is deleted from the Plugins screen, not on deactivation.
 * Deletes nothing unless the "Delete all plugin data" setting is on.
 *
 * @package Account_Tripwire
 */

namespace Account_Tripwire;

// Bail out if not invoked by WordPress's uninstall handler.
defined( 'WP_UNINSTALL_PLUGIN' ) || die();

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/includes/class-github-updater.php';

$acttrip_should_delete_data = (bool) filter_var(
	get_option( OPTION_DELETE_DATA_ON_UNINSTALL, DEFAULT_DELETE_DATA_ON_UNINSTALL ),
	FILTER_VALIDATE_BOOLEAN
);

if ( $acttrip_should_delete_data ) {
	global $wpdb;

	// Keys are found by prefix so data from older versions goes too; each is then
	// deleted through the WordPress API so object caches are cleared with it.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off prefix lookup at uninstall; there is no API for it.
	$acttrip_meta_keys = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( META_PREFIX ) . '%'
		)
	);

	$acttrip_option_names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( OPTION_PREFIX ) . '%'
		)
	);
	// phpcs:enable

	foreach ( $acttrip_meta_keys as $acttrip_meta_key ) {
		delete_metadata( 'user', 0, $acttrip_meta_key, '', true );
	}

	foreach ( $acttrip_option_names as $acttrip_option_name ) {
		delete_option( $acttrip_option_name );
	}

	Github_Updater::delete_cache( basename( __DIR__ ) );
}
