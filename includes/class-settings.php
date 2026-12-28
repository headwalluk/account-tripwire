<?php
/**
 * Settings Class
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Plugin settings: typed, validated reads, plus the settings page.
 *
 * @since 0.1.0
 */
class Settings {

	/**
	 * Validated settings for this request, keyed by option name; null until loaded.
	 *
	 * @since 0.1.0
	 * @var ?array<string,mixed>
	 */
	private ?array $values = null;

	/**
	 * Validation rules, keyed by option name; null until first built.
	 *
	 * @since 0.1.0
	 * @var ?array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private ?array $rules = null;

	/**
	 * Invalid-value messages already logged this request, as keys; survives flush_cache().
	 *
	 * @since 0.1.0
	 * @var array<string,true>
	 */
	private array $logged_errors = array();

	/**
	 * Get a string setting.
	 *
	 * @since 0.1.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return string
	 * @throws \LogicException When $key is not a string setting.
	 */
	public function get_string( string $key ): string {
		$value = $this->get_value( $key );

		if ( ! is_string( $value ) ) {
			throw new \LogicException( sprintf( 'Account Tripwire: %s is not a string setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get an integer setting.
	 *
	 * @since 0.1.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return int
	 * @throws \LogicException When $key is not an integer setting.
	 */
	public function get_int( string $key ): int {
		$value = $this->get_value( $key );

		if ( ! is_int( $value ) ) {
			throw new \LogicException( sprintf( 'Account Tripwire: %s is not an integer setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get a boolean setting.
	 *
	 * @since 0.1.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return bool
	 * @throws \LogicException When $key is not a boolean setting.
	 */
	public function get_bool( string $key ): bool {
		$value = $this->get_value( $key );

		if ( ! is_bool( $value ) ) {
			throw new \LogicException( sprintf( 'Account Tripwire: %s is not a boolean setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get an array setting.
	 *
	 * @since 0.3.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return array
	 * @throws \LogicException When $key is not an array setting.
	 */
	public function get_array( string $key ): array {
		$value = $this->get_value( $key );

		if ( ! is_array( $value ) ) {
			throw new \LogicException( sprintf( 'Account Tripwire: %s is not an array setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Drop the loaded settings when one of them is added, updated or deleted.
	 *
	 * @since 0.1.0
	 * @param mixed $option_name Name of the option that changed.
	 */
	public function flush_cache( mixed $option_name ): void {
		if ( is_string( $option_name ) && array_key_exists( $option_name, $this->get_rules() ) ) {
			$this->values = null;
		}
	}

	/**
	 * Get one validated setting, loading them all on first use.
	 *
	 * @since 0.1.0
	 * @param string $key Option name.
	 * @return mixed
	 * @throws \LogicException When $key is not a setting.
	 */
	private function get_value( string $key ): mixed {
		$values = $this->load();

		if ( ! array_key_exists( $key, $values ) ) {
			throw new \LogicException( sprintf( 'Account Tripwire: %s is not a setting.', esc_html( $key ) ) );
		}

		return $values[ $key ];
	}

	/**
	 * Read and validate every setting, logging each stored value that fails validation.
	 *
	 * A missing option or a blank string takes the default silently; an invalid
	 * stored value takes the default and is logged.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed>
	 */
	private function load(): array {
		if ( null === $this->values ) {
			$defaults = get_default_settings();
			$values   = array();

			foreach ( $this->get_rules() as $key => $rule ) {
				// A null default marks a missing option: get_option() never returns null for a stored one.
				$stored = get_option( $key, null );
				$value  = $defaults[ $key ];

				if ( null !== $stored ) {
					$validated = ( $rule['validate'] )( $stored );

					if ( null === $validated ) {
						$this->log_error_once(
							sprintf(
								'%s: stored value %s is not valid; using the default %s.',
								$key,
								wp_json_encode( $stored ),
								wp_json_encode( $value )
							)
						);
					} elseif ( '' === $validated ) {
						// Blank text setting: the default applies.
					} else {
						$value = $validated;
					}
				}

				$values[ $key ] = $value;
			}

			$this->values = $values;
		}

		return $this->values;
	}

	/**
	 * Get the validation rules for every setting, keyed by option name.
	 *
	 * 'validate' returns the cleaned value, or null when the value is not valid.
	 * 'sanitize' names the method register_setting() calls on save; null for a
	 * setting with no field on the settings page, which must not be registered,
	 * because saving the page writes null to every registered option it lacks.
	 *
	 * @since 0.1.0
	 * @return array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private function get_rules(): array {
		if ( null === $this->rules ) {
			$this->rules = array(
				OPTION_MODE                     => array(
					'type'     => 'string',
					'validate' => fn( mixed $value ): ?string => $this->validate_mode( $value ),
					'sanitize' => 'sanitize_mode',
				),
				OPTION_SUSPENSION_PAGE_ID       => array(
					'type'     => 'integer',
					'validate' => fn( mixed $value ): ?int => $this->validate_range( $value, 0, PHP_INT_MAX ),
					'sanitize' => 'sanitize_suspension_page_id',
				),
				OPTION_ALERT_ADDRESSES          => array(
					'type'     => 'string',
					'validate' => fn( mixed $value ): ?string => $this->validate_email_list( $value ),
					'sanitize' => 'sanitize_alert_addresses',
				),
				OPTION_ALARMS                   => array(
					'type'     => 'array',
					'validate' => fn( mixed $value ): ?array => is_array( $value ) ? $this->validate_alarms( $value ) : null,
					'sanitize' => null,
				),
				OPTION_EVENT_RETENTION_DAYS     => array(
					'type'     => 'integer',
					'validate' => fn( mixed $value ): ?int => $this->validate_range( $value, EVENT_RETENTION_DAYS_MIN, EVENT_RETENTION_DAYS_MAX ),
					'sanitize' => 'sanitize_event_retention_days',
				),
				OPTION_DELETE_DATA_ON_UNINSTALL => array(
					'type'     => 'boolean',
					'validate' => fn( mixed $value ): ?bool => $this->validate_boolean( $value ),
					'sanitize' => 'sanitize_checkbox',
				),
				OPTION_ABILITIES_ENABLED        => array(
					'type'     => 'boolean',
					'validate' => fn( mixed $value ): ?bool => $this->validate_boolean( $value ),
					'sanitize' => 'sanitize_checkbox',
				),
			);
		}

		return $this->rules;
	}

	/**
	 * Validate a plugin mode.
	 *
	 * @since 0.1.0
	 * @param mixed $value Value to check.
	 * @return ?string The mode, or null if it is not one of the MODE_* values.
	 */
	private function validate_mode( mixed $value ): ?string {
		return in_array( $value, MODES, true ) ? $value : null;
	}

	/**
	 * Validate an integer within a range; numeric strings are accepted.
	 *
	 * @since 0.1.0
	 * @param mixed $value   Value to check.
	 * @param int   $minimum Lowest accepted value.
	 * @param int   $maximum Highest accepted value.
	 * @return ?int The integer, or null if it is not an integer in range.
	 */
	private function validate_range( mixed $value, int $minimum, int $maximum ): ?int {
		$number = filter_var(
			$value,
			FILTER_VALIDATE_INT,
			array(
				'options' => array(
					'min_range' => $minimum,
					'max_range' => $maximum,
				),
			)
		);

		return false === $number ? null : $number;
	}

	/**
	 * Validate a boolean; '1', 'yes', 'on', 'true' and their opposites are accepted.
	 *
	 * @since 0.1.0
	 * @param mixed $value Value to check.
	 * @return ?bool The boolean, or null if the value is not recognisably one.
	 */
	private function validate_boolean( mixed $value ): ?bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
	}

	/**
	 * Validate a comma-separated list of email addresses.
	 *
	 * @since 0.1.0
	 * @param mixed $value Value to check.
	 * @return ?string The tidied list, '' when blank, or null if any address is not valid.
	 */
	private function validate_email_list( mixed $value ): ?string {
		$address_list = null;

		if ( is_string( $value ) ) {
			$addresses       = array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' );
			$valid_addresses = array_filter( $addresses, 'is_email' );

			if ( count( $valid_addresses ) === count( $addresses ) ) {
				$address_list = implode( ', ', array_unique( $addresses ) );
			}
		}

		return $address_list;
	}

	/**
	 * Check a set of alarms, dropping each one that isn't valid.
	 *
	 * @since 0.3.0
	 * @param array $alarms     Alarm definitions, keyed by alarm ID.
	 * @param bool  $should_log Whether to log what is dropped. Not for a form, whose sender is told.
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	public function validate_alarms( array $alarms, bool $should_log = true ): array {
		$valid_alarms = array();

		foreach ( $alarms as $alarm_id => $definition ) {
			$definition = is_array( $definition ) ? $definition : array();
			$event_type = $definition['event_type'] ?? null;
			$alarm      = array(
				'name'       => is_string( $definition['name'] ?? null ) ? sanitize_text_field( $definition['name'] ) : '',
				'event_type' => is_string( $event_type ) && preg_match( EVENT_TYPE_PATTERN, $event_type ) ? $event_type : null,
				'count'      => $this->validate_range( $definition['count'] ?? null, ALARM_COUNT_MIN, ALARM_COUNT_MAX ),
				'window'     => $this->validate_range( $definition['window'] ?? null, ALARM_WINDOW_MIN, ALARM_WINDOW_MAX ),
				'suspension' => $this->validate_range( $definition['suspension'] ?? null, ALARM_SUSPENSION_MIN, ALARM_SUSPENSION_MAX ),
				'mode'       => $this->validate_mode( $definition['mode'] ?? null ),
			);

			// An alarm ID follows the same pattern as an event type.
			if ( in_array( null, $alarm, true ) || ! preg_match( EVENT_TYPE_PATTERN, (string) $alarm_id ) ) {
				if ( $should_log ) {
					$this->log_error_once( sprintf( 'Alarm %s is not valid and is ignored: %s', (string) $alarm_id, (string) wp_json_encode( $definition ) ) );
				}
			} else {
				$alarm['name']             = '' === $alarm['name'] ? (string) $alarm_id : $alarm['name'];
				$valid_alarms[ $alarm_id ] = $alarm;
			}
		}

		return $valid_alarms;
	}

	/**
	 * Log a settings problem unless the same message was already logged this request.
	 *
	 * @since 0.1.0
	 * @param string $message Message to log.
	 */
	private function log_error_once( string $message ): void {
		if ( ! array_key_exists( $message, $this->logged_errors ) ) {
			$this->logged_errors[ $message ] = true;
			log_error( $message );
		}
	}

	/**
	 * Add the settings page to the Settings menu.
	 *
	 * @since 0.1.0
	 */
	public function add_settings_page(): void {
		add_options_page(
			/* translators: %s is the plugin name, Account Tripwire */
			sprintf( __( '%s Settings', 'account-tripwire' ), PLUGIN_NAME ),
			PLUGIN_NAME,
			'manage_options',
			SETTINGS_PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Add a Settings link first in the plugin's row on the Plugins screen.
	 *
	 * @since 0.1.0
	 * @param mixed $action_links The row's action links.
	 * @return mixed
	 */
	public function add_settings_action_link( mixed $action_links ): mixed {
		if ( ! is_array( $action_links ) || ! current_user_can( 'manage_options' ) ) {
			return $action_links;
		}

		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_settings_url() ),
			esc_html_x( 'Settings', 'plugin action link', 'account-tripwire' )
		);

		return array_merge( array( 'settings' => $settings_link ), $action_links );
	}

	/**
	 * Register every setting that has a field on the settings page.
	 *
	 * @since 0.1.0
	 */
	public function register_settings(): void {
		$defaults = get_default_settings();

		foreach ( $this->get_rules() as $key => $rule ) {
			if ( null === $rule['sanitize'] ) {
				continue;
			}

			register_setting(
				SETTINGS_GROUP,
				$key,
				array(
					'type'              => $rule['type'],
					'sanitize_callback' => array( $this, $rule['sanitize'] ),
					'default'           => $defaults[ $key ],
				)
			);
		}
	}

	/**
	 * Sanitise the mode setting.
	 *
	 * @since 0.1.0
	 * @param mixed $value Input value.
	 * @return string
	 */
	public function sanitize_mode( mixed $value ): string {
		return $this->validate_mode( $value ) ?? DEFAULT_MODE;
	}

	/**
	 * Sanitise the suspension page setting; anything but a page saves as none.
	 *
	 * @since 0.1.0
	 * @param mixed $value Input value.
	 * @return int
	 */
	public function sanitize_suspension_page_id( mixed $value ): int {
		$page_id = $this->validate_range( $value, 0, PHP_INT_MAX ) ?? DEFAULT_SUSPENSION_PAGE_ID;

		return 'page' === get_post_type( $page_id ) && $page_id > 0 ? $page_id : DEFAULT_SUSPENSION_PAGE_ID;
	}

	/**
	 * Sanitise the alert addresses; a list with an invalid address is refused and the stored one kept.
	 *
	 * @since 0.1.0
	 * @param mixed $value Input value.
	 * @return string
	 */
	public function sanitize_alert_addresses( mixed $value ): string {
		$address_list = $this->validate_email_list( $value );

		if ( null === $address_list ) {
			$address_list = $this->get_string( OPTION_ALERT_ADDRESSES );

			add_settings_error(
				OPTION_ALERT_ADDRESSES,
				'acttrip_invalid_alert_addresses',
				__( 'The alert addresses were not changed, because one of them is not a valid email address.', 'account-tripwire' )
			);
		}

		return $address_list;
	}

	/**
	 * Sanitise the event retention setting.
	 *
	 * @since 0.1.0
	 * @param mixed $value Input value.
	 * @return int
	 */
	public function sanitize_event_retention_days( mixed $value ): int {
		return $this->validate_range( $value, EVENT_RETENTION_DAYS_MIN, EVENT_RETENTION_DAYS_MAX ) ?? DEFAULT_EVENT_RETENTION_DAYS;
	}

	/**
	 * Sanitise a checkbox setting; an unticked box is absent from the form, so saves as false.
	 *
	 * @since 0.1.0
	 * @param mixed $value Input value.
	 * @return bool
	 */
	public function sanitize_checkbox( mixed $value ): bool {
		return $this->validate_boolean( $value ) ?? false;
	}

	/**
	 * Tell administrators, on every admin screen, that the plugin is off.
	 *
	 * @since 0.1.0
	 */
	public function render_off_notice(): void {
		if ( ! current_user_can( 'manage_options' ) || MODE_OFF !== $this->get_string( OPTION_MODE ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			/* translators: %s is the plugin name, Account Tripwire */
			esc_html( sprintf( __( '%s is off.', 'account-tripwire' ), PLUGIN_NAME ) ),
			esc_html__( 'It is not watching for unusual activity, and suspended users can use the site.', 'account-tripwire' ),
			esc_url( get_settings_url() ),
			esc_html__( 'Change the mode', 'account-tripwire' )
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @since 0.1.0
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$requested_tab            = get_query_text( QUERY_ARG_TAB );
		$tabs                     = array(
			TAB_SETTINGS    => _x( 'Settings', 'settings page tab', 'account-tripwire' ),
			TAB_ALARMS      => _x( 'Alarms', 'settings page tab', 'account-tripwire' ),
			TAB_SUSPENSIONS => _x( 'Suspensions', 'settings page tab: suspended accounts', 'account-tripwire' ),
		);
		$current_tab              = array_key_exists( $requested_tab, $tabs ) ? $requested_tab : TAB_SETTINGS;
		$mode                     = $this->get_string( OPTION_MODE );
		$suspension_page_id       = $this->get_int( OPTION_SUSPENSION_PAGE_ID );
		$alert_addresses          = $this->get_string( OPTION_ALERT_ADDRESSES );
		$event_retention_days     = $this->get_int( OPTION_EVENT_RETENTION_DAYS );
		$delete_data_on_uninstall = $this->get_bool( OPTION_DELETE_DATA_ON_UNINSTALL );
		$abilities_enabled        = $this->get_bool( OPTION_ABILITIES_ENABLED );

		require ACTTRIP_PATH . 'views/settings-page.php';
	}
}
