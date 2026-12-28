<?php
/**
 * Suspensions Class
 *
 * @package Account_Tripwire
 * @since 0.2.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table. Never cached: parallel requests must see a new suspension at once.

/**
 * Creates, finds and ends suspensions in the plugin's own table.
 *
 * The unique active_key column holds a user's current suspension and is NULL on every other row,
 * so the database itself refuses a second one, however many requests try at the same moment.
 *
 * @since 0.2.0
 */
class Suspensions {

	/**
	 * Get the table's full name.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private function get_table_name(): string {
		global $wpdb;

		return $wpdb->prefix . TABLE_SUSPENSIONS;
	}

	/**
	 * Create or upgrade the table.
	 *
	 * @since 0.2.0
	 * @return bool Whether the table exists afterwards.
	 */
	public function install_table(): bool {
		return install_table(
			$this->get_table_name(),
			"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			active_key varchar(32) DEFAULT NULL,
			started_at bigint(20) unsigned NOT NULL,
			expires_at bigint(20) unsigned NOT NULL,
			ended_at bigint(20) unsigned NOT NULL DEFAULT 0,
			reason varchar(255) NOT NULL DEFAULT '',
			alarm_id varchar(64) NOT NULL DEFAULT '',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			ended_by bigint(20) unsigned NOT NULL DEFAULT 0,
			is_mistake tinyint(1) unsigned NOT NULL DEFAULT 0,
			is_log_only tinyint(1) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY active_key (active_key),
			KEY user_started (user_id,started_at),
			KEY started_at (started_at)"
		);
	}

	/**
	 * Get a user's current suspension.
	 *
	 * @since 0.2.0
	 * @param int $user_id User to look up.
	 * @return ?Suspension Null when the user isn't suspended.
	 */
	public function get_active( int $user_id ): ?Suspension {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE active_key = %s AND expires_at > %d',
				$this->get_table_name(),
				$this->get_active_key( $user_id ),
				time()
			)
		);

		if ( null === $row && '' !== $wpdb->last_error ) {
			log_error( sprintf( 'Could not check whether user %d is suspended: %s', $user_id, $wpdb->last_error ) );
		}

		return null === $row ? null : $this->create_from_row( $row );
	}

	/**
	 * Suspend a user, or lengthen the suspension they already have. Never shortens one.
	 *
	 * @since 0.2.0
	 * @param int    $user_id    User to suspend.
	 * @param int    $seconds    Length from now.
	 * @param string $reason     Why, for administrators.
	 * @param string $alarm_id   Alarm that tripped, or '' when made by hand.
	 * @param int    $created_by User making it by hand, or 0.
	 * @return string One of the SUSPEND_RESULT_* values.
	 */
	public function suspend( int $user_id, int $seconds, string $reason, string $alarm_id = '', int $created_by = 0 ): string {
		global $wpdb;

		$active_key = $this->get_active_key( $user_id );
		$expires_at = time() + max( 1, $seconds );
		$reason     = mb_substr( $reason, 0, SUSPENSION_REASON_MAX_LENGTH );
		$result     = SUSPEND_RESULT_FAILED;

		if ( $this->insert( $active_key, $user_id, $expires_at, $reason, $alarm_id, $created_by, false ) ) {
			$result = SUSPEND_RESULT_CREATED;

			/**
			 * Fires when a user is suspended. A lengthened suspension doesn't fire it again.
			 *
			 * @since 0.2.0
			 * @param int    $user_id    The suspended user.
			 * @param int    $expires_at When the suspension ends, as a Unix timestamp.
			 * @param string $reason     Why, for administrators.
			 */
			do_action( 'acttrip_user_suspended', $user_id, $expires_at, $reason );
		} else {
			$insert_error = $wpdb->last_error;

			// An alarm that lengthens a suspension becomes its cause. Lengthening by hand leaves the cause alone.
			if ( '' === $alarm_id ) {
				$query = $wpdb->prepare( 'UPDATE %i SET expires_at = %d WHERE active_key = %s AND expires_at < %d', $this->get_table_name(), $expires_at, $active_key, $expires_at );
			} else {
				$query = $wpdb->prepare( 'UPDATE %i SET expires_at = %d, alarm_id = %s, reason = %s WHERE active_key = %s AND expires_at < %d', $this->get_table_name(), $expires_at, $alarm_id, $reason, $active_key, $expires_at );
			}

			$updated_count = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared in both branches above.

			if ( 1 === $updated_count ) {
				$result = SUSPEND_RESULT_EXTENDED;
			} elseif ( $this->get_active( $user_id ) instanceof Suspension ) {
				$result = SUSPEND_RESULT_UNCHANGED;
			} else {
				log_error( sprintf( 'User %d could not be suspended: %s', $user_id, $insert_error ) );
			}
		}

		return $result;
	}

	/**
	 * Record the suspension a log-only alarm would have made.
	 *
	 * @since 0.3.0
	 * @param int    $user_id  User who tripped it.
	 * @param int    $seconds  Length from now.
	 * @param string $reason   Why, for administrators.
	 * @param string $alarm_id Alarm that tripped.
	 * @return bool False when one is already in force, which includes losing a race to another request.
	 */
	public function add_log_only( int $user_id, int $seconds, string $reason, string $alarm_id ): bool {
		return $this->insert( $this->get_log_only_key( $user_id, $alarm_id ), $user_id, time() + max( 1, $seconds ), mb_substr( $reason, 0, SUSPENSION_REASON_MAX_LENGTH ), $alarm_id, 0, true );
	}

	/**
	 * Insert a row, unless another one holds its key.
	 *
	 * @since 0.3.0
	 * @param string $active_key  Unique key of the user's current suspension.
	 * @param int    $user_id     User ID.
	 * @param int    $expires_at  When it ends by itself.
	 * @param string $reason      Why, already cut to length.
	 * @param string $alarm_id    Alarm that tripped, or ''.
	 * @param int    $created_by  User making it by hand, or 0.
	 * @param bool   $is_log_only Whether nobody is really suspended.
	 * @return bool Whether this request inserted it.
	 */
	private function insert( string $active_key, int $user_id, int $expires_at, string $reason, string $alarm_id, int $created_by, bool $is_log_only ): bool {
		global $wpdb;

		$now = time();

		// An expired suspension keeps its key until the next one needs it.
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET active_key = NULL WHERE active_key = %s AND expires_at <= %d', $this->get_table_name(), $active_key, $now ) );

		// IGNORE: of several parallel requests, one inserts and the rest affect no rows.
		$inserted_count = $wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (user_id, active_key, started_at, expires_at, reason, alarm_id, created_by, is_log_only) VALUES (%d, %s, %d, %d, %s, %s, %d, %d)',
				$this->get_table_name(),
				$user_id,
				$active_key,
				$now,
				$expires_at,
				$reason,
				$alarm_id,
				$created_by,
				(int) $is_log_only
			)
		);

		return 1 === $inserted_count;
	}

	/**
	 * Get the last suspension a log-only alarm would have made.
	 *
	 * @since 0.5.0
	 * @param int    $user_id  User ID.
	 * @param string $alarm_id Alarm ID.
	 * @return ?Suspension
	 */
	public function get_last_log_only( int $user_id, string $alarm_id ): ?Suspension {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d AND alarm_id = %s AND is_log_only = 1 ORDER BY id DESC LIMIT 1', $this->get_table_name(), $user_id, $alarm_id )
		);

		return null === $row ? null : $this->create_from_row( $row );
	}

	/**
	 * Count the users who are suspended now.
	 *
	 * @since 0.5.0
	 * @return int
	 */
	public function count_active(): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE active_key IS NOT NULL AND is_log_only = 0 AND expires_at > %d', $this->get_table_name(), time() )
		);
	}

	/**
	 * Count every suspension and log-only record in the history.
	 *
	 * @since 0.5.1
	 * @return int
	 */
	public function count_history(): int {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->get_table_name() ) );
	}

	/**
	 * Get the condition that limits a query of the users table to users who are suspended now.
	 *
	 * @since 0.5.0
	 * @return string SQL, starting with AND.
	 */
	public function get_suspended_users_sql(): string {
		global $wpdb;

		return $wpdb->prepare(
			" AND {$wpdb->users}.ID IN ( SELECT user_id FROM %i WHERE active_key IS NOT NULL AND is_log_only = 0 AND expires_at > %d )",
			$this->get_table_name(),
			time()
		);
	}

	/**
	 * End every suspension, in one query, so that thousands can't outlast the request.
	 *
	 * @since 0.5.0
	 * @param int  $ended_by   User ending them, or 0.
	 * @param bool $is_mistake Whether they were mistakes.
	 * @return int|false Number ended, or false when the database refused.
	 */
	public function unsuspend_all( int $ended_by = 0, bool $is_mistake = false ): int|false {
		global $wpdb;

		$now         = time();
		$ended_count = $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET active_key = NULL, ended_at = %d, ended_by = %d, is_mistake = %d WHERE active_key IS NOT NULL AND is_log_only = 0 AND expires_at > %d',
				$this->get_table_name(),
				$now,
				$ended_by,
				(int) $is_mistake,
				$now
			)
		);

		if ( false === $ended_count ) {
			log_error( sprintf( 'The suspensions could not be ended: %s', $wpdb->last_error ) );
		} elseif ( $ended_count > 0 ) {
			/**
			 * Fires when every suspension is ended at once. acttrip_user_unsuspended doesn't fire for each user.
			 *
			 * @since 0.5.1
			 * @param int $ended_count Number of users who were suspended.
			 */
			do_action( 'acttrip_all_users_unsuspended', $ended_count );
		} else {
			// Nobody was suspended.
		}

		return $ended_count;
	}

	/**
	 * Delete a user's records, apart from a suspension still in force.
	 *
	 * @since 0.5.0
	 * @param int $user_id User ID.
	 * @return int|false Number deleted, or false when the database refused.
	 */
	public function delete_ended( int $user_id ): int|false {
		global $wpdb;

		$deleted_count = $wpdb->query(
			$wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d AND NOT ( active_key <=> %s AND expires_at > %d )', $this->get_table_name(), $user_id, $this->get_active_key( $user_id ), time() )
		);

		if ( false === $deleted_count ) {
			log_error( sprintf( 'The past suspensions of user %d could not be deleted: %s', $user_id, $wpdb->last_error ) );
		}

		return $deleted_count;
	}

	/**
	 * Get the last second whose events no longer count, because a suspension has ended since.
	 *
	 * Events count again from the second a suspension expires. After an early release they count from the
	 * next second, because the same second can hold the events that led to it.
	 *
	 * @since 0.3.0
	 * @param int $user_id User ID.
	 * @return int 0 when they have never been suspended.
	 */
	public function get_counts_after( int $user_id ): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT MAX( IF( ended_at > 0, ended_at, expires_at - 1 ) ) FROM %i WHERE user_id = %d AND is_log_only = 0', $this->get_table_name(), $user_id )
		);
	}

	/**
	 * Get the last second of the last suspension a log-only alarm would have made.
	 *
	 * @since 0.3.0
	 * @param int    $user_id  User ID.
	 * @param string $alarm_id Alarm ID.
	 * @return int 0 when there has been none.
	 */
	public function get_log_only_until( int $user_id, string $alarm_id ): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT MAX( expires_at ) - 1 FROM %i WHERE user_id = %d AND alarm_id = %s AND is_log_only = 1', $this->get_table_name(), $user_id, $alarm_id )
		);
	}

	/**
	 * Count a user's automatic suspensions, for alarms that catch repeat offenders.
	 *
	 * Leaves out mistakes, and everything up to the last suspension the same alarm made. Leaves out the current
	 * suspension too: a parallel request has just made it for the same offence.
	 *
	 * @since 0.3.0
	 * @param int    $user_id  User ID.
	 * @param int    $after    Unix timestamp; earlier suspensions don't count.
	 * @param string $alarm_id The alarm doing the counting.
	 * @return int
	 */
	public function count_automatic_after( int $user_id, int $after, string $alarm_id ): int {
		global $wpdb;

		$active_key = $this->get_active_key( $user_id );
		$now        = time();
		$last_id    = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT MAX( id ) FROM %i WHERE user_id = %d AND alarm_id = %s AND is_mistake = 0 AND NOT ( active_key <=> %s AND expires_at > %d )',
				$this->get_table_name(),
				$user_id,
				$alarm_id,
				$active_key,
				$now
			)
		);

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE user_id = %d AND started_at > %d AND id > %d AND alarm_id <> '' AND is_mistake = 0 AND is_log_only = 0 AND NOT ( active_key <=> %s AND expires_at > %d )",
				$this->get_table_name(),
				$user_id,
				$after,
				$last_id,
				$active_key,
				$now
			)
		);
	}

	/**
	 * End a user's suspension early.
	 *
	 * @since 0.2.0
	 * @param int  $user_id    Suspended user.
	 * @param int  $ended_by   User ending it, or 0 for WP-CLI.
	 * @param bool $is_mistake Whether the user should never have been suspended.
	 * @return bool False when the user wasn't suspended.
	 */
	public function unsuspend( int $user_id, int $ended_by = 0, bool $is_mistake = false ): bool {
		global $wpdb;

		$now           = time();
		$updated_count = $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET active_key = NULL, ended_at = %d, ended_by = %d, is_mistake = %d WHERE active_key = %s AND expires_at > %d',
				$this->get_table_name(),
				$now,
				$ended_by,
				(int) $is_mistake,
				$this->get_active_key( $user_id ),
				$now
			)
		);

		if ( false === $updated_count ) {
			log_error( sprintf( 'User %d could not be unsuspended: %s', $user_id, $wpdb->last_error ) );
		}

		$is_ended = 1 === $updated_count;

		if ( $is_ended ) {
			/**
			 * Fires when a suspension is ended early. One that expires doesn't fire it.
			 *
			 * @since 0.2.0
			 * @param int $user_id The user who was suspended.
			 */
			do_action( 'acttrip_user_unsuspended', $user_id );
		}

		return $is_ended;
	}

	/**
	 * Get current suspensions, soonest to end first.
	 *
	 * @since 0.2.0
	 * @param int $limit Most rows to return.
	 * @return Suspension[]
	 */
	public function get_all_active( int $limit ): array {
		global $wpdb;

		return $this->create_from_rows(
			$wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE active_key IS NOT NULL AND is_log_only = 0 AND expires_at > %d ORDER BY expires_at, id LIMIT %d',
					$this->get_table_name(),
					time(),
					$limit
				)
			)
		);
	}

	/**
	 * Get past and current suspensions, newest first.
	 *
	 * @since 0.2.0
	 * @param int $user_id User to look up, or 0 for everyone.
	 * @param int $limit   Most rows to return.
	 * @param int $offset  Number to skip.
	 * @return Suspension[]
	 */
	public function get_history( int $user_id, int $limit, int $offset = 0 ): array {
		global $wpdb;

		if ( $user_id > 0 ) {
			$query = $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d ORDER BY started_at DESC, id DESC LIMIT %d OFFSET %d', $this->get_table_name(), $user_id, $limit, $offset );
		} else {
			$query = $wpdb->prepare( 'SELECT * FROM %i ORDER BY started_at DESC, id DESC LIMIT %d OFFSET %d', $this->get_table_name(), $limit, $offset );
		}

		return $this->create_from_rows( $wpdb->get_results( $query ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared in both branches above.
	}

	/**
	 * Count the suspensions that match some filters.
	 *
	 * @since 0.7.0
	 * @param array{status: string, user_id?: int, after?: int} $filters An ABILITY_STATUS_* value, a user and a start time.
	 * @return ?int Null when the database refused.
	 */
	public function count_matching( array $filters ): ?int {
		global $wpdb;

		$count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->get_table_name() ) . $this->get_filter_sql( $filters ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Both parts are prepared.

		return null === $count ? null : (int) $count;
	}

	/**
	 * Get the suspensions that match some filters, newest first.
	 *
	 * @since 0.7.0
	 * @param array{status: string, user_id?: int, after?: int} $filters As for count_matching().
	 * @param int                                               $limit   Most rows to return.
	 * @param int                                               $offset  Number to skip.
	 * @return ?Suspension[] Null when the database refused.
	 */
	public function get_matching( array $filters, int $limit, int $offset ): ?array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i', $this->get_table_name() ) . $this->get_filter_sql( $filters ) . $wpdb->prepare( ' ORDER BY started_at DESC, id DESC LIMIT %d OFFSET %d', $limit, $offset ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Every part is prepared.
		);

		return '' === $wpdb->last_error ? $this->create_from_rows( $rows ) : null;
	}

	/**
	 * Build the WHERE clause for some filters.
	 *
	 * @since 0.7.0
	 * @param array{status: string, user_id?: int, after?: int} $filters As for count_matching().
	 * @return string Prepared SQL.
	 */
	private function get_filter_sql( array $filters ): string {
		global $wpdb;

		$user_id = $filters['user_id'] ?? 0;
		$sql     = $wpdb->prepare( ' WHERE started_at >= %d', $filters['after'] ?? 0 );

		if ( ABILITY_STATUS_CURRENT === $filters['status'] ) {
			$sql .= $wpdb->prepare( ' AND active_key IS NOT NULL AND is_log_only = 0 AND expires_at > %d', time() );
		} elseif ( ABILITY_STATUS_LOG_ONLY === $filters['status'] ) {
			$sql .= ' AND is_log_only = 1';
		} else {
			// The whole history.
		}

		return $user_id > 0 ? $sql . $wpdb->prepare( ' AND user_id = %d', $user_id ) : $sql;
	}

	/**
	 * Count what the alarms have done since a given time, leaving out mistakes.
	 *
	 * @since 0.7.0
	 * @param int $after Unix timestamp.
	 * @return ?array{users: int, suspensions: int, log_only_trips: int} Null when the database refused.
	 */
	public function count_trips( int $after ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT user_id ) AS user_count, COALESCE( SUM( is_log_only = 0 ), 0 ) AS suspension_count, COALESCE( SUM( is_log_only = 1 ), 0 ) AS log_only_count FROM %i WHERE started_at >= %d AND alarm_id <> '' AND is_mistake = 0",
				$this->get_table_name(),
				$after
			)
		);

		return null === $row ? null : array(
			'users'          => (int) $row->user_count,
			'suspensions'    => (int) $row->suspension_count,
			'log_only_trips' => (int) $row->log_only_count,
		);
	}

	/**
	 * Rank users by how often alarms have suspended them, then by how often alarms have only logged them.
	 *
	 * @since 0.7.0
	 * @param int $after Unix timestamp.
	 * @param int $limit Most users to return.
	 * @return ?object[] Rows with user_id, suspension_count, log_only_count and last_tripped_at. Null when the database refused.
	 */
	public function get_offenders( int $after, int $limit ): ?array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, SUM( is_log_only = 0 ) AS suspension_count, SUM( is_log_only = 1 ) AS log_only_count, MAX( started_at ) AS last_tripped_at FROM %i WHERE started_at >= %d AND alarm_id <> '' AND is_mistake = 0 GROUP BY user_id ORDER BY suspension_count DESC, log_only_count DESC, last_tripped_at DESC, user_id LIMIT %d",
				$this->get_table_name(),
				$after,
				$limit
			)
		);

		return '' === $wpdb->last_error ? $rows : null;
	}

	/**
	 * Delete every suspension of a user who has been deleted.
	 *
	 * @since 0.2.0
	 * @param mixed $user_id The deleted user.
	 */
	public function delete_for_user( mixed $user_id ): void {
		global $wpdb;

		if ( is_numeric( $user_id ) && (int) $user_id > 0 && false === $wpdb->delete( $this->get_table_name(), array( 'user_id' => (int) $user_id ), array( '%d' ) ) ) {
			log_error( sprintf( 'The suspensions of deleted user %d could not be deleted: %s', (int) $user_id, $wpdb->last_error ) );
		}
	}

	/**
	 * Get the active_key value of a user's current suspension.
	 *
	 * @since 0.2.0
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function get_active_key( int $user_id ): string {
		return 'user:' . $user_id;
	}

	/**
	 * Get the active_key value of the suspension a log-only alarm would have made. Hashed to fit the column.
	 *
	 * @since 0.3.0
	 * @param int    $user_id  User ID.
	 * @param string $alarm_id Alarm ID.
	 * @return string
	 */
	private function get_log_only_key( int $user_id, string $alarm_id ): string {
		return md5( 'log:' . $user_id . ':' . $alarm_id );
	}

	/**
	 * Build a list of suspensions from database rows.
	 *
	 * @since 0.2.0
	 * @param mixed $rows Rows from $wpdb->get_results().
	 * @return Suspension[]
	 */
	private function create_from_rows( mixed $rows ): array {
		return array_map( array( $this, 'create_from_row' ), is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Build a suspension from a database row.
	 *
	 * @since 0.2.0
	 * @param object $row Database row.
	 * @return Suspension
	 */
	private function create_from_row( object $row ): Suspension {
		return new Suspension(
			(int) $row->id,
			(int) $row->user_id,
			(int) $row->started_at,
			(int) $row->expires_at,
			(int) $row->ended_at,
			(string) $row->reason,
			(string) $row->alarm_id,
			(int) $row->created_by,
			(int) $row->ended_by,
			(bool) (int) $row->is_mistake,
			(bool) (int) $row->is_log_only
		);
	}
}
