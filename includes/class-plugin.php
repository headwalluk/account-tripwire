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
	 * Attach every hook.
	 *
	 * @since 0.1.0
	 */
	public function run(): void {
		$settings = $this->get_settings();

		// Settings: reload validated values after any write, and the settings page.
		add_action( 'added_option', array( $settings, 'flush_cache' ) );
		add_action( 'updated_option', array( $settings, 'flush_cache' ) );
		add_action( 'deleted_option', array( $settings, 'flush_cache' ) );
		add_action( 'admin_menu', array( $settings, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . ACTTRIP_BASENAME, array( $settings, 'add_settings_action_link' ) );
		add_action( 'admin_init', array( $settings, 'register_settings' ) );
		add_action( 'admin_notices', array( $settings, 'render_off_notice' ) );

		// Start-up: translations, and defaults for installs that never fire the activation hook.
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_init', array( $this, 'check_first_run' ), 1 );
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
	 * Write any missing defaults and record the version, on first run and after an update.
	 *
	 * @since 0.1.0
	 */
	public function check_first_run(): void {
		if ( get_option( OPTION_VERSION ) !== ACTTRIP_VERSION ) {
			add_missing_settings();
			update_option( OPTION_VERSION, ACTTRIP_VERSION, true );
		}
	}
}
