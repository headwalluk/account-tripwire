<?php
/**
 * Events Class
 *
 * @package Account_Tripwire
 * @since 0.3.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table. Never cached: parallel requests must see each other's events at once.

/**
 * Stores and counts events in the plugin's own table.
 *
 * @since 0.3.0
 */
class Events {

	/**
	 * Get the table's full name.
	 *
	 * @since 0.3.0
	 * @return string
	 */
	private function get_table_name(): string {
		global $wpdb;

		return $wpdb->prefix . TABLE_EVENTS;
	}

	/**
	 * Create or upgrade the table.
	 *
	 * @since 0.3.0
	 * @return bool Whether the table exists afterwards.
	 */
	public function install_table(): bool {
		return install_table(
			$this->get_table_name(),
			"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			event_type varchar(64) NOT NULL,
			occurred_at bigint(20) unsigned NOT NULL,
			ip_address varchar(45) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY user_type_time (user_id,event_type,occurred_at),
			KEY event_type (event_type),
			KEY occurred_at (occurred_at)"
		);
	}

	/**
	 * Store an event that has just happened.
	 *
	 * @since 0.3.0
	 * @param int    $user_id    User who did it.
	 * @param string $event_type Event type.
	 * @return bool Whether it was stored.
	 */
	public function add( int $user_id, string $event_type ): bool {
		global $wpdb;

		// REMOTE_ADDR only: a client can put anything in a forwarded header.
		$ip_address = filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated as an IP address here.

		$is_stored = 1 === $wpdb->insert(
			$this->get_table_name(),
			array(
				'user_id'     => $user_id,
				'event_type'  => $event_type,
				'occurred_at' => time(),
				'ip_address'  => false === $ip_address ? '' : $ip_address,
			),
			array( '%d', '%s', '%d', '%s' )
		);

		if ( ! $is_stored ) {
			log_error( sprintf( 'Event %s for user %d was not stored: %s', $event_type, $user_id, $wpdb->last_error ) );
		}

		return $is_stored;
	}

	/**
	 * Count a user's events of one type after a given time.
	 *
	 * @since 0.3.0
	 * @param int    $user_id    User ID.
	 * @param string $event_type Event type.
	 * @param int    $after      Unix timestamp; events in that second don't count.
	 * @return int
	 */
	public function count_after( int $user_id, string $event_type, int $after ): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d AND event_type = %s AND occurred_at > %d', $this->get_table_name(), $user_id, $event_type, $after )
		);
	}

	/**
	 * Get every event type in the table.
	 *
	 * @since 0.3.0
	 * @return string[]
	 */
	public function get_logged_types(): array {
		global $wpdb;

		return $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT event_type FROM %i ORDER BY event_type', $this->get_table_name() ) );
	}

	/**
	 * Delete events from before a given time, in batches that don't hold up other requests.
	 *
	 * @since 0.3.0
	 * @param int $before Unix timestamp.
	 * @return int Number deleted. What is left over goes in the next run.
	 */
	public function delete_before( int $before ): int {
		global $wpdb;

		$total_count = 0;
		$batch       = 0;

		do {
			$deleted_count = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE occurred_at < %d LIMIT %d', $this->get_table_name(), $before, CLEAN_UP_BATCH_SIZE ) );
			$total_count  += (int) $deleted_count;
			++$batch;
		} while ( CLEAN_UP_BATCH_SIZE === $deleted_count && $batch < CLEAN_UP_BATCHES_MAX );

		if ( false === $deleted_count ) {
			log_error( sprintf( 'Old events could not be deleted: %s', $wpdb->last_error ) );
		}

		return $total_count;
	}

	/**
	 * Get one page of a user's events, oldest first.
	 *
	 * @since 0.5.0
	 * @param int $user_id User ID.
	 * @param int $limit   Most to get.
	 * @param int $offset  Number to skip.
	 * @return object[] Rows, with id, event_type, occurred_at and ip_address.
	 */
	public function get_for_user( int $user_id, int $limit, int $offset ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT id, event_type, occurred_at, ip_address FROM %i WHERE user_id = %d ORDER BY id LIMIT %d OFFSET %d', $this->get_table_name(), $user_id, $limit, $offset )
		);
	}

	/**
	 * Get a user's latest events, newest first.
	 *
	 * @since 0.7.0
	 * @param int $user_id User ID.
	 * @param int $limit   Most to get.
	 * @return ?object[] Rows with event_type, occurred_at and ip_address. Null when the database refused.
	 */
	public function get_latest( int $user_id, int $limit ): ?array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT event_type, occurred_at, ip_address FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT %d', $this->get_table_name(), $user_id, $limit )
		);

		return '' === $wpdb->last_error ? $rows : null;
	}

	/**
	 * Get the latest event of each of several users.
	 *
	 * @since 0.7.0
	 * @param int[] $user_ids User IDs.
	 * @return ?array<int,object> Rows with occurred_at and ip_address, keyed by user ID. Null when the database refused.
	 */
	public function get_latest_addresses( array $user_ids ): ?array {
		global $wpdb;

		$rows = array();

		if ( array() !== $user_ids ) {
			$placeholders = implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) );

			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $placeholders holds only %d.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT user_id, occurred_at, ip_address FROM %i WHERE id IN ( SELECT MAX( id ) FROM %i WHERE user_id IN ( {$placeholders} ) GROUP BY user_id )",
					array( $this->get_table_name(), $this->get_table_name(), ...$user_ids )
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders

			$rows = '' === $wpdb->last_error ? array_column( $rows, null, 'user_id' ) : null;
		}

		return $rows;
	}

	/**
	 * Count a user's events of each type, most recent type first.
	 *
	 * @since 0.7.0
	 * @param int $user_id User ID.
	 * @return ?object[] Rows with event_type, event_count and last_at. Null when the database refused.
	 */
	public function summarise_types( int $user_id ): ?array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT event_type, COUNT(*) AS event_count, MAX( occurred_at ) AS last_at FROM %i WHERE user_id = %d GROUP BY event_type ORDER BY last_at DESC, event_type', $this->get_table_name(), $user_id )
		);

		return '' === $wpdb->last_error ? $rows : null;
	}

	/**
	 * Count a user's events from each IP address, most recent address first.
	 *
	 * @since 0.7.0
	 * @param int $user_id User ID.
	 * @param int $limit   Most addresses to return.
	 * @return ?object[] Rows with ip_address, event_count and last_at. Null when the database refused.
	 */
	public function summarise_addresses( int $user_id, int $limit ): ?array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT ip_address, COUNT(*) AS event_count, MAX( occurred_at ) AS last_at FROM %i WHERE user_id = %d AND ip_address <> '' GROUP BY ip_address ORDER BY last_at DESC, ip_address LIMIT %d", $this->get_table_name(), $user_id, $limit )
		);

		return '' === $wpdb->last_error ? $rows : null;
	}

	/**
	 * Delete every event of a user, such as one who has been deleted.
	 *
	 * @since 0.3.0
	 * @param mixed $user_id User ID.
	 * @return int|false Number deleted, or false when the database refused.
	 */
	public function delete_for_user( mixed $user_id ): int|false {
		global $wpdb;

		$deleted_count = is_numeric( $user_id ) && (int) $user_id > 0 ? $wpdb->delete( $this->get_table_name(), array( 'user_id' => (int) $user_id ), array( '%d' ) ) : 0;

		if ( false === $deleted_count ) {
			log_error( sprintf( 'The events of user %d could not be deleted: %s', (int) $user_id, $wpdb->last_error ) );
		}

		return $deleted_count;
	}
}
