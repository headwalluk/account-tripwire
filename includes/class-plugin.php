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
	 * Events store; created on first use by get_events().
	 *
	 * @since 0.3.0
	 * @var ?Events
	 */
	private ?Events $events = null;

	/**
	 * Alarm monitor; created on first use by get_alarm_monitor().
	 *
	 * @since 0.3.0
	 * @var ?Alarm_Monitor
	 */
	private ?Alarm_Monitor $alarm_monitor = null;

	/**
	 * Alerts; created on first use by get_alerts().
	 *
	 * @since 0.5.0
	 * @var ?Alerts
	 */
	private ?Alerts $alerts = null;

	/**
	 * Personal data handler; created on first use by get_personal_data().
	 *
	 * @since 0.5.0
	 * @var ?Personal_Data
	 */
	private ?Personal_Data $personal_data = null;

	/**
	 * Admin notices; created on first use by get_admin_notices().
	 *
	 * @since 0.5.0
	 * @var ?Admin_Notices
	 */
	private ?Admin_Notices $admin_notices = null;

	/**
	 * Alarms tab; created on first use by get_alarms_tab().
	 *
	 * @since 0.5.0
	 * @var ?Alarms_Tab
	 */
	private ?Alarms_Tab $alarms_tab = null;

	/**
	 * Suspensions tab; created on first use by get_suspensions_tab().
	 *
	 * @since 0.5.0
	 * @var ?Suspensions_Tab
	 */
	private ?Suspensions_Tab $suspensions_tab = null;

	/**
	 * Users screen; created on first use by get_users_screen().
	 *
	 * @since 0.5.0
	 * @var ?Users_Screen
	 */
	private ?Users_Screen $users_screen = null;

	/**
	 * Integrations whose plugin or feature is active, keyed by ID; empty until init.
	 *
	 * @since 0.3.0
	 * @var array<string,Integration>
	 */
	private array $integrations = array();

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
	 * Get the events store, creating it on first use.
	 *
	 * @since 0.3.0
	 * @return Events
	 */
	public function get_events(): Events {
		if ( null === $this->events ) {
			$this->events = new Events();
		}

		return $this->events;
	}

	/**
	 * Get the alarm monitor, creating it on first use.
	 *
	 * @since 0.3.0
	 * @return Alarm_Monitor
	 */
	public function get_alarm_monitor(): Alarm_Monitor {
		if ( null === $this->alarm_monitor ) {
			$this->alarm_monitor = new Alarm_Monitor();
		}

		return $this->alarm_monitor;
	}

	/**
	 * Get the alerts, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Alerts
	 */
	public function get_alerts(): Alerts {
		if ( null === $this->alerts ) {
			$this->alerts = new Alerts();
		}

		return $this->alerts;
	}

	/**
	 * Get the personal data handler, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Personal_Data
	 */
	public function get_personal_data(): Personal_Data {
		if ( null === $this->personal_data ) {
			$this->personal_data = new Personal_Data();
		}

		return $this->personal_data;
	}

	/**
	 * Get the admin notices, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Admin_Notices
	 */
	public function get_admin_notices(): Admin_Notices {
		if ( null === $this->admin_notices ) {
			$this->admin_notices = new Admin_Notices();
		}

		return $this->admin_notices;
	}

	/**
	 * Get the Alarms tab, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Alarms_Tab
	 */
	public function get_alarms_tab(): Alarms_Tab {
		if ( null === $this->alarms_tab ) {
			$this->alarms_tab = new Alarms_Tab();
		}

		return $this->alarms_tab;
	}

	/**
	 * Get the Suspensions tab, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Suspensions_Tab
	 */
	public function get_suspensions_tab(): Suspensions_Tab {
		if ( null === $this->suspensions_tab ) {
			$this->suspensions_tab = new Suspensions_Tab();
		}

		return $this->suspensions_tab;
	}

	/**
	 * Get the Users screen, creating it on first use.
	 *
	 * @since 0.5.0
	 * @return Users_Screen
	 */
	public function get_users_screen(): Users_Screen {
		if ( null === $this->users_screen ) {
			$this->users_screen = new Users_Screen();
		}

		return $this->users_screen;
	}

	/**
	 * Get the integrations that have something to watch, keyed by ID. Empty until init priority 20.
	 *
	 * @since 0.4.0
	 * @return array<string,Integration>
	 */
	public function get_integrations(): array {
		return $this->integrations;
	}

	/**
	 * Get every valid alarm, whatever its mode.
	 *
	 * @since 0.3.0
	 * @return array<string,Alarm>
	 */
	public function get_alarms(): array {
		$settings = $this->get_settings();

		/**
		 * Filters the alarms, to add, change or remove them in code.
		 *
		 * @since 0.3.0
		 * @param array $alarms Definitions keyed by alarm ID: name, event_type, count, window, suspension and mode.
		 */
		$definitions = apply_filters( 'acttrip_alarms', $settings->get_array( OPTION_ALARMS ) );
		$definitions = is_array( $definitions ) ? $settings->validate_alarms( $definitions ) : $settings->get_array( OPTION_ALARMS );
		$alarms      = array();

		foreach ( $definitions as $alarm_id => $definition ) {
			$alarms[ $alarm_id ] = new Alarm( (string) $alarm_id, $definition['name'], $definition['event_type'], $definition['count'], $definition['window'], $definition['suspension'], $definition['mode'] );
		}

		return $alarms;
	}

	/**
	 * Get every known event type and its label.
	 *
	 * Merges the registered types with those already logged and those used by alarms, so that a type
	 * from custom code or an inactive plugin still appears. It queries the events table: call it only for display.
	 *
	 * @since 0.3.0
	 * @return array<string,array{label: string, is_registered: bool}>
	 */
	public function get_event_types(): array {
		$registered = array( EVENT_ACCOUNT_SUSPENDED => __( 'Account suspended automatically', 'account-tripwire' ) );

		foreach ( $this->integrations as $integration ) {
			$registered += $integration->get_event_types();
		}

		/**
		 * Filters the registered event types.
		 *
		 * @since 0.3.0
		 * @param array<string,string> $registered Labels keyed by event type.
		 */
		$filtered    = apply_filters( 'acttrip_event_types', $registered );
		$registered  = is_array( $filtered ) ? $filtered : $registered;
		$event_types = array();

		foreach ( $registered as $event_type => $label ) {
			$event_types[ $event_type ] = array(
				'label'         => is_string( $label ) ? $label : (string) $event_type,
				'is_registered' => true,
			);
		}

		foreach ( array_merge( $this->get_events()->get_logged_types(), array_column( $this->get_alarms(), 'event_type' ) ) as $event_type ) {
			$event_types += array(
				$event_type => array(
					'label'         => $event_type,
					'is_registered' => false,
				),
			);
		}

		return $event_types;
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

		// Events and alarms. Integrations start after most plugins have set themselves up, and attach their own hooks.
		add_action( 'init', array( $this, 'start_integrations' ), 20 );
		add_action( 'acttrip_record_event', array( $this->get_alarm_monitor(), 'handle_event' ), 10, 2 );

		// Alerts, for automatic suspensions and log-only alarms.
		add_action( 'acttrip_user_suspended', array( $this->get_alerts(), 'send_suspension_alert' ) );
		add_action( 'acttrip_alarm_tripped', array( $this->get_alerts(), 'send_log_only_alert' ), 10, 5 );

		// Personal data tools, which also run outside wp-admin.
		add_filter( 'wp_privacy_personal_data_exporters', array( $this->get_personal_data(), 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this->get_personal_data(), 'add_eraser' ) );

		if ( is_admin() ) {
			$this->add_admin_hooks();
		}

		// Old events are deleted daily. Deleted users leave no records behind.
		add_action( CRON_CLEAN_UP, array( $this->get_alarm_monitor(), 'clean_up' ) );
		add_action( 'deleted_user', array( $this->get_suspensions(), 'delete_for_user' ) );
		add_action( 'deleted_user', array( $this->get_events(), 'delete_for_user' ) );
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

		$has_suspensions = $this->get_suspensions()->install_table();
		$has_events      = $this->get_events()->install_table();

		if ( $has_suspensions && $has_events ) {
			update_option( OPTION_VERSION, ACTTRIP_VERSION, true );
		}
	}

	/**
	 * Attach the hooks of the admin screens.
	 *
	 * @since 0.5.0
	 */
	private function add_admin_hooks(): void {
		$users_screen = $this->get_users_screen();

		// Results of our own actions.
		add_action( 'admin_notices', array( $this->get_admin_notices(), 'render' ) );
		add_filter( 'removable_query_args', array( $this->get_admin_notices(), 'add_removable_query_args' ) );

		// Settings page tabs.
		add_action( 'admin_post_' . ACTION_SAVE_ALARM, array( $this->get_alarms_tab(), 'save' ) );
		add_action( 'admin_post_' . ACTION_DELETE_ALARM, array( $this->get_alarms_tab(), 'delete' ) );
		add_action( 'admin_post_' . ACTION_UNSUSPEND_ALL, array( $this->get_suspensions_tab(), 'unsuspend_all' ) );

		// Users screen.
		add_filter( 'manage_users_columns', array( $users_screen, 'add_column' ) );
		add_filter( 'manage_users_custom_column', array( $users_screen, 'render_column' ), 10, 3 );
		add_filter( 'views_users', array( $users_screen, 'add_view' ) );
		add_filter( 'users_list_table_query_args', array( $users_screen, 'filter_list' ) );
		add_action( 'pre_user_query', array( $users_screen, 'limit_query' ) );
		add_filter( 'bulk_actions-users', array( $users_screen, 'add_bulk_actions' ) );
		add_action( 'load-users.php', array( $users_screen, 'handle_bulk_action' ) );

		// Another user's edit screen.
		add_action( 'edit_user_profile', array( $users_screen, 'render_profile_section' ) );
		add_action( 'admin_footer-user-edit.php', array( $users_screen, 'render_profile_form' ) );
		add_action( 'admin_post_' . ACTION_CHANGE_USER, array( $users_screen, 'change_user' ) );

		add_action( 'admin_init', array( $this->get_personal_data(), 'add_policy_content' ) );
	}

	/**
	 * Start each integration that has something to watch, and schedule the daily clean-up.
	 *
	 * @since 0.3.0
	 */
	public function start_integrations(): void {
		$built_in = array( new Comments_Integration(), new LearnDash_Integration() );

		/**
		 * Filters the integrations. Add an object that implements Account_Tripwire\Integration.
		 *
		 * @since 0.3.0
		 * @param Integration[] $built_in The plugin's own integrations.
		 */
		$integrations = apply_filters( 'acttrip_integrations', $built_in );

		foreach ( is_array( $integrations ) ? $integrations : $built_in as $integration ) {
			if ( $integration instanceof Integration && $integration->is_available() ) {
				$this->integrations[ $integration->get_id() ] = $integration;
				$integration->register_hooks();
			}
		}

		$this->add_default_alarms();

		if ( false === wp_next_scheduled( CRON_CLEAN_UP ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', CRON_CLEAN_UP );
		}
	}

	/**
	 * Add the default alarms of each integration seen for the first time.
	 *
	 * Each is added once only, so an alarm the operator deletes never comes back.
	 *
	 * @since 0.3.0
	 */
	private function add_default_alarms(): void {
		$stored     = get_option( OPTION_SEEDED_INTEGRATIONS, array() );
		$seeded     = is_array( $stored ) ? $stored : array();
		$new_alarms = array();
		$new_ids    = array_diff( array_merge( array( SEED_ID_CORE ), array_keys( $this->integrations ) ), $seeded );

		foreach ( $new_ids as $integration_id ) {
			$new_alarms += SEED_ID_CORE === $integration_id ? $this->get_core_alarms() : $this->integrations[ $integration_id ]->get_default_alarms();
		}

		if ( array() !== $new_ids ) {
			// Union keeps an alarm that is already stored under the same ID.
			update_option( OPTION_ALARMS, $this->get_settings()->get_array( OPTION_ALARMS ) + $new_alarms, true );
			update_option( OPTION_SEEDED_INTEGRATIONS, array_values( array_merge( $seeded, $new_ids ) ), true );
		}
	}

	/**
	 * Get the default alarms that belong to no integration.
	 *
	 * @since 0.3.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	private function get_core_alarms(): array {
		return array(
			'repeat_offender' => array(
				'name'       => __( 'Repeat offender', 'account-tripwire' ),
				'event_type' => EVENT_ACCOUNT_SUSPENDED,
				'count'      => 2,
				'window'     => 30 * DAY_IN_SECONDS,
				'suspension' => 5 * DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
		);
	}
}
