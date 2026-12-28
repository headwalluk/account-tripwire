<?php
/**
 * Abilities Class
 *
 * @package Account_Tripwire
 * @since 0.7.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers and runs the read-only abilities that let an AI agent ask about suspensions and activity.
 *
 * Nothing here writes. See docs/developers/abilities.md.
 *
 * @since 0.7.0
 */
class Abilities {

	/**
	 * Whether the abilities are switched on in the settings.
	 *
	 * @since 0.7.0
	 * @return bool
	 */
	private function is_enabled(): bool {
		return Plugin::instance()->get_settings()->get_bool( OPTION_ABILITIES_ENABLED );
	}

	/**
	 * Register the category.
	 *
	 * @since 0.7.0
	 */
	public function register_category(): void {
		if ( $this->is_enabled() ) {
			wp_register_ability_category(
				ABILITY_CATEGORY,
				array(
					'label'       => PLUGIN_NAME,
					'description' => __( 'Read-only queries about suspended users, and the activity that led to it.', 'account-tripwire' ),
				)
			);
		}
	}

	/**
	 * Register every ability.
	 *
	 * @since 0.7.0
	 */
	public function register_abilities(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$this->register(
			ABILITY_GET_STATUS,
			array(
				'label'            => __( 'Get the suspension status of the site', 'account-tripwire' ),
				'description'      => __( 'Returns how many users are suspended now, how many suspensions the alarms have made recently, the plugin\'s mode and its alarms. In the mode "log_only" alarms suspend nobody. In the mode "off" nothing is recorded and suspensions are not enforced.', 'account-tripwire' ),
				'output_schema'    => $this->get_status_schema(),
				'execute_callback' => array( $this, 'get_status' ),
			)
		);

		$this->register(
			ABILITY_LIST_SUSPENSIONS,
			array(
				'label'            => __( 'List suspensions', 'account-tripwire' ),
				'description'      => __( 'Lists suspensions, newest first, with the reason for each. By default it lists the users who are suspended now. It can also list past ones, and alarms that only logged.', 'account-tripwire' ),
				'input_schema'     => $this->create_input_schema(
					array(
						'status' => array(
							'type'        => 'string',
							'enum'        => ABILITY_STATUS_FILTERS,
							'default'     => ABILITY_STATUS_CURRENT,
							'description' => __( '"current" for users suspended now, "log_only" for alarms that tripped without suspending anyone, or "all" for the whole history.', 'account-tripwire' ),
						),
						'user'   => $this->get_user_input(),
						'days'   => $this->get_days_input( __( 'Only suspensions that started in this many days. Leave out for any time.', 'account-tripwire' ) ),
						'limit'  => $this->get_limit_input(),
						'offset' => array(
							'type'    => 'integer',
							'minimum' => 0,
							'default' => 0,
						),
					)
				),
				'output_schema'    => $this->create_object_schema(
					array(
						'total'       => array(
							'type'        => 'integer',
							'description' => __( 'How many matched, before limit and offset.', 'account-tripwire' ),
						),
						'suspensions' => array(
							'type'  => 'array',
							'items' => $this->get_suspension_schema(),
						),
					)
				),
				'execute_callback' => array( $this, 'list_suspensions' ),
			)
		);

		$this->register(
			ABILITY_LIST_OFFENDERS,
			array(
				'label'            => __( 'List the worst offenders', 'account-tripwire' ),
				'description'      => __( 'Ranks users by how often alarms have suspended them, worst first, then by how often alarms have only logged them. Includes each user\'s most recent IP address. Suspensions made by hand, and those ended as a mistake, are not counted.', 'account-tripwire' ),
				'input_schema'     => $this->create_input_schema(
					array(
						'days'  => $this->get_days_input( __( 'How many days to look back.', 'account-tripwire' ) ) + array( 'default' => ABILITY_DAYS_DEFAULT ),
						'limit' => $this->get_limit_input(),
					)
				),
				'output_schema'    => $this->create_object_schema(
					array(
						'days'      => array( 'type' => 'integer' ),
						'total'     => array(
							'type'        => 'integer',
							'description' => __( 'How many users tripped an alarm, before the limit.', 'account-tripwire' ),
						),
						'offenders' => array(
							'type'  => 'array',
							'items' => $this->get_offender_schema(),
						),
					)
				),
				'execute_callback' => array( $this, 'list_offenders' ),
			)
		);

		$this->register(
			ABILITY_GET_USER_ACTIVITY,
			array(
				'label'            => __( 'Get a user\'s activity', 'account-tripwire' ),
				'description'      => __( 'Returns whether a user is suspended, how often each kind of activity has been recorded, the IP addresses they used, and their latest events. Only the activity that alarms can count is recorded, and old events are deleted, so no events does not mean that the user was inactive. Administrators are not recorded.', 'account-tripwire' ),
				'input_schema'     => $this->create_input_schema(
					array(
						'user'  => $this->get_user_input(),
						'limit' => $this->get_limit_input() + array( 'description' => __( 'Most events to return, newest first.', 'account-tripwire' ) ),
					),
					array( 'user' )
				),
				'output_schema'    => $this->get_activity_schema(),
				'execute_callback' => array( $this, 'get_user_activity' ),
			)
		);
	}

	/**
	 * Register one ability, with what they all share.
	 *
	 * @since 0.7.0
	 * @param string $name       An ABILITY_* name.
	 * @param array  $properties Its label, description, schemas and callback.
	 */
	private function register( string $name, array $properties ): void {
		wp_register_ability(
			$name,
			$properties + array(
				'category'              => ABILITY_CATEGORY,
				'required_capabilities' => array( 'manage_options' ),
				'meta'                  => array(
					'annotations' => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'public'      => true,
				),
			)
		);
	}

	/**
	 * Run account-tripwire/get-status.
	 *
	 * @since 0.7.0
	 * @return array|\WP_Error
	 */
	public function get_status(): array|\WP_Error {
		$plugin      = Plugin::instance();
		$suspensions = $plugin->get_suspensions();
		$recent      = array();
		$now         = time();

		foreach ( array( 1, 7, 30 ) as $days ) {
			$totals = $suspensions->count_trips( $now - $days * DAY_IN_SECONDS );

			if ( null !== $totals ) {
				$recent[] = array( 'days' => $days ) + $totals;
			}
		}

		$suspended_count = $suspensions->count_matching( array( 'status' => ABILITY_STATUS_CURRENT ) );

		if ( null === $suspended_count || 3 !== count( $recent ) ) {
			$result = $this->create_database_error();
		} else {
			$result = array(
				'plugin_version'       => ACTTRIP_VERSION,
				'mode'                 => $plugin->get_settings()->get_string( OPTION_MODE ),
				'suspended_users'      => $suspended_count,
				'recent'               => $recent,
				'event_retention_days' => $plugin->get_settings()->get_int( OPTION_EVENT_RETENTION_DAYS ),
				'alarms'               => array_map(
					fn( Alarm $alarm ): array => array(
						'id'                 => $alarm->id,
						'name'               => $alarm->name,
						'event_type'         => $alarm->event_type,
						'count'              => $alarm->count,
						'window_seconds'     => $alarm->window,
						'suspension_seconds' => $alarm->suspension,
						'mode'               => $alarm->mode,
					),
					array_values( $plugin->get_alarms() )
				),
			);
		}

		return $result;
	}

	/**
	 * Run account-tripwire/list-suspensions.
	 *
	 * @since 0.7.0
	 * @param mixed $input Input that WordPress has checked against the schema.
	 * @return array|\WP_Error
	 */
	public function list_suspensions( mixed $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$has_user    = isset( $input['user'] );
		$user        = $has_user ? $this->get_user( $input ) : null;
		$suspensions = Plugin::instance()->get_suspensions();
		$filters     = array(
			'status'  => (string) ( $input['status'] ?? ABILITY_STATUS_CURRENT ),
			'user_id' => $user->ID ?? 0,
			'after'   => isset( $input['days'] ) ? time() - (int) $input['days'] * DAY_IN_SECONDS : 0,
		);

		if ( $has_user && null === $user ) {
			$result = $this->create_user_error();
		} else {
			$total = $suspensions->count_matching( $filters );
			$found = $suspensions->get_matching( $filters, $this->get_limit( $input ), max( 0, (int) ( $input['offset'] ?? 0 ) ) );

			if ( null === $total || null === $found ) {
				$result = $this->create_database_error();
			} else {
				cache_users( array_unique( array_column( $found, 'user_id' ) ) );

				$result = array(
					'total'       => $total,
					'suspensions' => array_map( array( $this, 'describe_suspension' ), $found ),
				);
			}
		}

		return $result;
	}

	/**
	 * Run account-tripwire/list-offenders.
	 *
	 * @since 0.7.0
	 * @param mixed $input Input that WordPress has checked against the schema.
	 * @return array|\WP_Error
	 */
	public function list_offenders( mixed $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$days        = (int) ( $input['days'] ?? ABILITY_DAYS_DEFAULT );
		$after       = time() - $days * DAY_IN_SECONDS;
		$suspensions = Plugin::instance()->get_suspensions();
		$totals      = $suspensions->count_trips( $after );
		$rows        = $suspensions->get_offenders( $after, $this->get_limit( $input ) );
		$user_ids    = array_map( 'intval', array_column( $rows ?? array(), 'user_id' ) );
		$addresses   = Plugin::instance()->get_events()->get_latest_addresses( $user_ids );
		$offenders   = array();

		if ( null === $totals || null === $rows || null === $addresses ) {
			$result = $this->create_database_error();
		} else {
			cache_users( $user_ids );

			foreach ( $rows as $row ) {
				$user_id     = (int) $row->user_id;
				$latest      = $addresses[ $user_id ] ?? null;
				$offenders[] = $this->describe_user( $user_id ) + array(
					'suspensions'     => (int) $row->suspension_count,
					'log_only_trips'  => (int) $row->log_only_count,
					'last_tripped_at' => $this->format_time( (int) $row->last_tripped_at ),
					'suspended_until' => $this->get_suspended_until( $user_id ),
					'last_ip_address' => null === $latest || '' === $latest->ip_address ? null : $latest->ip_address,
					'last_event_at'   => null === $latest ? null : $this->format_time( (int) $latest->occurred_at ),
				);
			}

			$result = array(
				'days'      => $days,
				'total'     => $totals['users'],
				'offenders' => $offenders,
			);
		}

		return $result;
	}

	/**
	 * Run account-tripwire/get-user-activity.
	 *
	 * @since 0.7.0
	 * @param mixed $input Input that WordPress has checked against the schema.
	 * @return array|\WP_Error
	 */
	public function get_user_activity( mixed $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$user  = $this->get_user( $input );

		if ( null === $user ) {
			$result = $this->create_user_error();
		} else {
			$events    = Plugin::instance()->get_events();
			$types     = $events->summarise_types( $user->ID );
			$addresses = $events->summarise_addresses( $user->ID, ABILITY_ADDRESSES_MAX );
			$latest    = $events->get_latest( $user->ID, $this->get_limit( $input ) );

			if ( null === $types || null === $addresses || null === $latest ) {
				$result = $this->create_database_error();
			} else {
				$result = $this->describe_user( $user->ID ) + array(
					'suspended_until' => $this->get_suspended_until( $user->ID ),
					'activity'        => array_map(
						fn( object $row ): array => array(
							'event_type' => $row->event_type,
							'count'      => (int) $row->event_count,
							'last_at'    => $this->format_time( (int) $row->last_at ),
						),
						$types
					),
					'ip_addresses'    => array_map(
						fn( object $row ): array => array(
							'ip_address' => $row->ip_address,
							'count'      => (int) $row->event_count,
							'last_at'    => $this->format_time( (int) $row->last_at ),
						),
						$addresses
					),
					'events'          => array_map(
						fn( object $row ): array => array(
							'event_type'  => $row->event_type,
							'occurred_at' => $this->format_time( (int) $row->occurred_at ),
							'ip_address'  => '' === $row->ip_address ? null : $row->ip_address,
						),
						$latest
					),
				);
			}
		}

		return $result;
	}

	/**
	 * Get the user named in the input.
	 *
	 * @since 0.7.0
	 * @param array $input Ability input.
	 * @return ?\WP_User
	 */
	private function get_user( array $input ): ?\WP_User {
		$identifier = $input['user'] ?? '';

		return is_scalar( $identifier ) ? find_user( (string) $identifier ) : null;
	}

	/**
	 * Get the limit from the input.
	 *
	 * @since 0.7.0
	 * @param array $input Ability input.
	 * @return int
	 */
	private function get_limit( array $input ): int {
		return min( ABILITY_LIMIT_MAX, max( 1, (int) ( $input['limit'] ?? ABILITY_LIMIT_DEFAULT ) ) );
	}

	/**
	 * Get when a user's current suspension ends.
	 *
	 * @since 0.7.0
	 * @param int $user_id User ID.
	 * @return ?string Null when they aren't suspended.
	 */
	private function get_suspended_until( int $user_id ): ?string {
		$suspension = Plugin::instance()->get_suspensions()->get_active( $user_id );

		return $suspension instanceof Suspension ? $this->format_time( $suspension->expires_at ) : null;
	}

	/**
	 * Identify a user, without their email address.
	 *
	 * @since 0.7.0
	 * @param int $user_id User ID.
	 * @return array{user_id: int, user_login: string, display_name: string}
	 */
	private function describe_user( int $user_id ): array {
		$user = get_userdata( $user_id );

		return array(
			'user_id'      => $user_id,
			'user_login'   => $user instanceof \WP_User ? $user->user_login : '',
			'display_name' => $user instanceof \WP_User ? $user->display_name : '',
		);
	}

	/**
	 * Describe one suspension.
	 *
	 * @since 0.7.0
	 * @param Suspension $suspension The suspension.
	 * @return array
	 */
	private function describe_suspension( Suspension $suspension ): array {
		return $this->describe_user( $suspension->user_id ) + array(
			'status'     => $suspension->get_status(),
			'started_at' => $this->format_time( $suspension->started_at ),
			'expires_at' => $this->format_time( $suspension->expires_at ),
			'ended_at'   => $suspension->ended_at > 0 ? $this->format_time( $suspension->ended_at ) : null,
			'alarm_id'   => $suspension->is_automatic() ? $suspension->alarm_id : null,
			'reason'     => $suspension->reason,
		);
	}

	/**
	 * Format a time as ISO 8601, in UTC.
	 *
	 * @since 0.7.0
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	private function format_time( int $timestamp ): string {
		return gmdate( 'c', $timestamp );
	}

	/**
	 * Say that there is no such user.
	 *
	 * @since 0.7.0
	 * @return \WP_Error
	 */
	private function create_user_error(): \WP_Error {
		return new \WP_Error( 'acttrip_user_not_found', __( 'There is no user with that ID, username or email address.', 'account-tripwire' ), array( 'status' => 404 ) );
	}

	/**
	 * Log a failed query, and say so. Without this, an agent would report that nobody is suspended.
	 *
	 * @since 0.7.0
	 * @return \WP_Error
	 */
	private function create_database_error(): \WP_Error {
		log_error( 'An ability could not read the database.' );

		return new \WP_Error( 'acttrip_database_error', __( 'The database could not be read, so there is no answer.', 'account-tripwire' ), array( 'status' => 500 ) );
	}

	/**
	 * Build an input schema. The empty default lets an agent leave the input out.
	 *
	 * @since 0.7.0
	 * @param array    $properties Fields.
	 * @param string[] $required   Names of required fields.
	 * @return array
	 */
	private function create_input_schema( array $properties, array $required = array() ): array {
		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);

		return $schema + ( array() === $required ? array( 'default' => array() ) : array( 'required' => $required ) );
	}

	/**
	 * Build the schema of an object that always has all of its fields.
	 *
	 * @since 0.7.0
	 * @param array $properties Fields.
	 * @return array
	 */
	private function create_object_schema( array $properties ): array {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => array_keys( $properties ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Get the schema of the "user" input.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_user_input(): array {
		return array(
			'type'        => array( 'integer', 'string' ),
			'description' => __( 'The user: an ID, username or email address.', 'account-tripwire' ),
		);
	}

	/**
	 * Get the schema of the "days" input.
	 *
	 * @since 0.7.0
	 * @param string $description What it limits.
	 * @return array
	 */
	private function get_days_input( string $description ): array {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'maximum'     => ABILITY_DAYS_MAX,
			'description' => $description,
		);
	}

	/**
	 * Get the schema of the "limit" input.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_limit_input(): array {
		return array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => ABILITY_LIMIT_MAX,
			'default' => ABILITY_LIMIT_DEFAULT,
		);
	}

	/**
	 * Get the schema of a time.
	 *
	 * @since 0.7.0
	 * @param bool $is_nullable Whether it can be missing.
	 * @return array
	 */
	private function get_time_schema( bool $is_nullable = false ): array {
		return array(
			'type'   => $is_nullable ? array( 'string', 'null' ) : 'string',
			'format' => 'date-time',
		);
	}

	/**
	 * Get the schema of the fields that identify a user.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_user_properties(): array {
		return array(
			'user_id'      => array( 'type' => 'integer' ),
			'user_login'   => array( 'type' => 'string' ),
			'display_name' => array( 'type' => 'string' ),
		);
	}

	/**
	 * Get the schema of the status.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_status_schema(): array {
		$modes = array(
			'type' => 'string',
			'enum' => MODES,
		);

		return $this->create_object_schema(
			array(
				'plugin_version'       => array( 'type' => 'string' ),
				'mode'                 => $modes,
				'suspended_users'      => array(
					'type'        => 'integer',
					'description' => __( 'How many users are suspended now.', 'account-tripwire' ),
				),
				'recent'               => array(
					'type'        => 'array',
					'description' => __( 'What the alarms have done in the last 1, 7 and 30 days. Suspensions made by hand, and those ended as a mistake, are not counted.', 'account-tripwire' ),
					'items'       => $this->create_object_schema(
						array(
							'days'           => array( 'type' => 'integer' ),
							'users'          => array( 'type' => 'integer' ),
							'suspensions'    => array( 'type' => 'integer' ),
							'log_only_trips' => array( 'type' => 'integer' ),
						)
					),
				),
				'event_retention_days' => array( 'type' => 'integer' ),
				'alarms'               => array(
					'type'  => 'array',
					'items' => $this->create_object_schema(
						array(
							'id'                 => array( 'type' => 'string' ),
							'name'               => array( 'type' => 'string' ),
							'event_type'         => array( 'type' => 'string' ),
							'count'              => array( 'type' => 'integer' ),
							'window_seconds'     => array( 'type' => 'integer' ),
							'suspension_seconds' => array( 'type' => 'integer' ),
							'mode'               => $modes,
						)
					),
				),
			)
		);
	}

	/**
	 * Get the schema of a suspension.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_suspension_schema(): array {
		return $this->create_object_schema(
			$this->get_user_properties() + array(
				'status'     => array(
					'type' => 'string',
					'enum' => SUSPENSION_STATUSES,
				),
				'started_at' => $this->get_time_schema(),
				'expires_at' => $this->get_time_schema(),
				'ended_at'   => $this->get_time_schema( true ) + array( 'description' => __( 'When it was ended early.', 'account-tripwire' ) ),
				'alarm_id'   => array(
					'type'        => array( 'string', 'null' ),
					'description' => __( 'The alarm that made it, or null when it was made by hand.', 'account-tripwire' ),
				),
				'reason'     => array( 'type' => 'string' ),
			)
		);
	}

	/**
	 * Get the schema of an offender.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_offender_schema(): array {
		return $this->create_object_schema(
			$this->get_user_properties() + array(
				'suspensions'     => array( 'type' => 'integer' ),
				'log_only_trips'  => array( 'type' => 'integer' ),
				'last_tripped_at' => $this->get_time_schema(),
				'suspended_until' => $this->get_time_schema( true ),
				'last_ip_address' => array(
					'type'        => array( 'string', 'null' ),
					'description' => __( 'The address of their latest recorded event, or null when none is left.', 'account-tripwire' ),
				),
				'last_event_at'   => $this->get_time_schema( true ),
			)
		);
	}

	/**
	 * Get the schema of a user's activity.
	 *
	 * @since 0.7.0
	 * @return array
	 */
	private function get_activity_schema(): array {
		return $this->create_object_schema(
			$this->get_user_properties() + array(
				'suspended_until' => $this->get_time_schema( true ),
				'activity'        => array(
					'type'  => 'array',
					'items' => $this->create_object_schema(
						array(
							'event_type' => array( 'type' => 'string' ),
							'count'      => array( 'type' => 'integer' ),
							'last_at'    => $this->get_time_schema(),
						)
					),
				),
				'ip_addresses'    => array(
					'type'        => 'array',
					'description' => __( 'Addresses used, latest first.', 'account-tripwire' ),
					'items'       => $this->create_object_schema(
						array(
							'ip_address' => array( 'type' => 'string' ),
							'count'      => array( 'type' => 'integer' ),
							'last_at'    => $this->get_time_schema(),
						)
					),
				),
				'events'          => array(
					'type'  => 'array',
					'items' => $this->create_object_schema(
						array(
							'event_type'  => array( 'type' => 'string' ),
							'occurred_at' => $this->get_time_schema(),
							'ip_address'  => array( 'type' => array( 'string', 'null' ) ),
						)
					),
				),
			)
		);
	}
}
