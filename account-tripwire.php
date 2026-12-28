<?php
/**
 * Plugin Name: Account Tripwire
 * Plugin URI: https://headwall-hosting.com/plugins/account-tripwire/
 * Description: Suspends a user account for a set time when it behaves like a script.
 * Version: 0.7.1
 * Requires at least: 7.2
 * Requires PHP: 8.2
 * Author: Paul Faulkner
 * Author URI: https://headwall-hosting.com/a-web-guys-blog/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: account-tripwire
 * Domain Path: /languages
 *
 * @package Account_Tripwire
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

define( 'ACTTRIP_VERSION', '0.7.1' );
define( 'ACTTRIP_FILE', __FILE__ );
define( 'ACTTRIP_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACTTRIP_URL', plugin_dir_url( __FILE__ ) );
define( 'ACTTRIP_BASENAME', plugin_basename( __FILE__ ) );

require_once ACTTRIP_PATH . 'constants.php';
require_once ACTTRIP_PATH . 'functions-private.php';

require_once ACTTRIP_PATH . 'includes/class-settings.php';
require_once ACTTRIP_PATH . 'includes/class-suspension.php';
require_once ACTTRIP_PATH . 'includes/class-suspensions.php';
require_once ACTTRIP_PATH . 'includes/class-suspension-page.php';
require_once ACTTRIP_PATH . 'includes/class-request-guard.php';
require_once ACTTRIP_PATH . 'includes/class-events.php';
require_once ACTTRIP_PATH . 'includes/class-alarm.php';
require_once ACTTRIP_PATH . 'includes/class-alarm-monitor.php';
require_once ACTTRIP_PATH . 'includes/interface-integration.php';
require_once ACTTRIP_PATH . 'includes/interface-past-events.php';
require_once ACTTRIP_PATH . 'includes/class-comments-integration.php';
require_once ACTTRIP_PATH . 'includes/class-learndash-integration.php';
require_once ACTTRIP_PATH . 'includes/class-default-alarms.php';
require_once ACTTRIP_PATH . 'includes/class-alarm-simulation.php';
require_once ACTTRIP_PATH . 'includes/class-alerts.php';
require_once ACTTRIP_PATH . 'includes/class-personal-data.php';
require_once ACTTRIP_PATH . 'includes/class-admin-notices.php';
require_once ACTTRIP_PATH . 'includes/class-alarms-tab.php';
require_once ACTTRIP_PATH . 'includes/class-suspensions-tab.php';
require_once ACTTRIP_PATH . 'includes/class-users-screen.php';
require_once ACTTRIP_PATH . 'includes/class-abilities.php';
require_once ACTTRIP_PATH . 'includes/class-plugin.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once ACTTRIP_PATH . 'includes/class-cli-commands.php';
	WP_CLI::add_command( 'acttrip', 'Account_Tripwire\CLI_Commands' );
}

// GitHub auto-updates (admin, cron and WP-CLI only).
if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once ACTTRIP_PATH . 'includes/class-github-updater.php';
	new Account_Tripwire\Github_Updater( ACTTRIP_FILE, Account_Tripwire\UPDATER_GITHUB_REPO, ACTTRIP_VERSION, 'acttrip_updater_enabled' );
}

/**
 * Activation hook: create the tables and write the default settings.
 *
 * Must-use installs never fire this; Plugin::check_version() covers them.
 *
 * @since 0.1.0
 */
function acttrip_activate(): void {
	Account_Tripwire\Plugin::instance()->install();
}
register_activation_hook( __FILE__, 'acttrip_activate' );

/**
 * Deactivation hook: stop the daily clean-up.
 *
 * @since 0.3.0
 */
function acttrip_deactivate(): void {
	wp_clear_scheduled_hook( Account_Tripwire\CRON_CLEAN_UP );
}
register_deactivation_hook( __FILE__, 'acttrip_deactivate' );

/**
 * Initialise the plugin.
 *
 * @since 0.1.0
 */
function acttrip_run(): void {
	$plugin = Account_Tripwire\Plugin::instance();
	$plugin->run();
}
acttrip_run();
