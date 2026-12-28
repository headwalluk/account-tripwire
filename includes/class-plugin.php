<?php
/**
 * Main Plugin Class
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Wires every hook and owns the shared instances.
 *
 * @since 0.1.0
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @since 0.1.0
	 * @var ?Plugin
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings instance; created on first use by get_settings().
	 *
	 * @since 0.1.0
	 * @var ?Settings
	 */
	private ?Settings $settings = null;

	/**
	 * Suspensions store; created on first use by get_suspensions().
	 *
	 * @since 0.2.0
	 * @var ?Suspensions
	 */
	private ?Suspensions $suspensions = null;

	/**
	 * Suspension page; created on first use by get_suspension_page().
	 *
	 * @since 0.2.0
	 * @var ?Suspension_Page
	 */
	private ?Suspension_Page $suspension_page = null;

	/**
	 * Request guard; created on first use by get_request_guard().
	 *
	 * @since 0.2.0
	 * @var ?Request_Guard
	 */
	private ?Request_Guard $request_guard = null;

	/**
	 * Get the single instance of the class.
	 *
	 * @since 0.1.0
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Get the settings instance, creating it on first use.
	 *
	 * @since 0.1.0
	 * @return Settings
	 */
	public function get_settings(): Settings {
		if ( null === $this->settings ) {
			$this->settings = new Settings();
		}

		return $this->settings;
	}

	/**
	 * Get the suspensions store, creating it on first use.
	 *
	 * @since 0.2.0
	 * @return Suspensions
	 */
	public function get_suspensions(): Suspensions {
		if ( null === $this->suspensions ) {
			$this->suspensions = new Suspensions();
		}

		return $this->suspensions;
	}

	/**
	 * Get the suspension page, creating it on first use.
	 *
	 * @since 0.2.0
	 * @return Suspension_Page
	 */
	public function get_suspension_page(): Suspension_Page {
		if ( null === $this->suspension_page ) {
			$this->suspension_page = new Suspension_Page();
		}

		return $this->suspension_page;
	}

	/**
	 * Get the request guard, creating it on first use.
	 *
	 * @since 0.2.0
	 * @return Request_Guard
	 */
	public function get_request_guard(): Request_Guard {
		if ( null === $this->request_guard ) {
			$this->request_guard = new Request_Guard();
		}

		return $this->request_guard;
	}

	/**
	 * Attach every hook.
	 *
	 * @since 0.1.0
	 */
	public function run(): void {
		$settings        = $this->get_settings();
		$suspension_page = $this->get_suspension_page();
		$request_guard   = $this->get_request_guard();

		// Settings: reload validated values after any write, and the settings page.
		add_action( 'added_option', array( $settings, 'flush_cache' ) );
		add_action( 'updated_option', array( $settings, 'flush_cache' ) );
		add_action( 'deleted_option', array( $settings, 'flush_cache' ) );
		add_action( 'admin_menu', array( $settings, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . ACTTRIP_BASENAME, array( $settings, 'add_settings_action_link' ) );
		add_action( 'admin_init', array( $settings, 'register_settings' ) );
		add_action( 'admin_notices', array( $settings, 'render_off_notice' ) );

		// Start-up, before the request guard: translations, then tables and defaults after an install or update.
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'init', array( $this, 'check_version' ), 0 );

		// Suspended users: login cookies on init, then the sign-ins that WordPress only accepts later.
		add_action( 'init', array( $request_guard, 'check_request' ), 1 );
		add_action( 'template_redirect', array( $request_guard, 'check_template' ), 0 );
		add_filter( 'rest_authentication_errors', array( $request_guard, 'check_rest_authentication' ), PHP_INT_MAX );
		add_filter( 'authenticate', array( $request_guard, 'check_xmlrpc_authentication' ), PHP_INT_MAX );
		add_filter( 'xmlrpc_login_error', array( $request_guard, 'describe_xmlrpc_error' ), 10, 2 );

		// The suspension page's shortcodes.
		add_shortcode( SHORTCODE_SUSPENDED_UNTIL, array( $suspension_page, 'render_suspended_until' ) );
		add_shortcode( SHORTCODE_LOGOUT_LINK, array( $suspension_page, 'render_logout_link' ) );

		// Deleted users leave no records behind.
		add_action( 'deleted_user', array( $this->get_suspensions(), 'delete_for_user' ) );
	}

	/**
	 * Load the translations shipped in the plugin's languages/ directory.
	 *
	 * @since 0.1.0
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'account-tripwire', false, dirname( ACTTRIP_BASENAME ) . '/languages' );
	}

	/**
	 * Install or upgrade when the stored version isn't this one.
	 *
	 * @since 0.2.0
	 */
	public function check_version(): void {
		if ( get_option( OPTION_VERSION ) !== ACTTRIP_VERSION ) {
			$this->install();
		}
	}

	/**
	 * Create the tables, write any missing settings and record the version.
	 *
	 * The version is recorded only when the tables exist, so a failure is logged and tried again.
	 *
	 * @since 0.2.0
	 */
	public function install(): void {
		add_missing_settings();

		if ( $this->get_suspensions()->install_table() ) {
			update_option( OPTION_VERSION, ACTTRIP_VERSION, true );
		}
	}
}
