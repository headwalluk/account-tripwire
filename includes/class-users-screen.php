<?php
/**
 * Users Screen Class
 *
 * @package Account_Tripwire
 * @since 0.5.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Suspensions on the Users screen and on each user's own edit screen.
 *
 * @since 0.5.0
 */
class Users_Screen {

	/**
	 * Add the "Suspended until" column.
	 *
	 * @since 0.5.0
	 * @param mixed $columns Column headings, keyed by column name.
	 * @return mixed
	 */
	public function add_column( mixed $columns ): mixed {
		if ( is_array( $columns ) && current_user_can( 'manage_options' ) ) {
			$columns[ USERS_COLUMN ] = __( 'Suspended until', 'account-tripwire' );
		}

		return $columns;
	}

	/**
	 * Fill in the column for one user.
	 *
	 * @since 0.5.0
	 * @param mixed $output      What the cell holds so far.
	 * @param mixed $column_name Column name.
	 * @param mixed $user_id     The row's user.
	 * @return mixed
	 */
	public function render_column( mixed $output, mixed $column_name, mixed $user_id ): mixed {
		if ( USERS_COLUMN === $column_name && is_numeric( $user_id ) ) {
			$suspension = Plugin::instance()->get_suspensions()->get_active( (int) $user_id );
			$output     = null === $suspension ? '' : esc_html( Plugin::instance()->get_suspension_page()->format_expiry( $suspension->expires_at ) );
		}

		return $output;
	}

	/**
	 * Add the "Suspended" filter above the list.
	 *
	 * @since 0.5.0
	 * @param mixed $views Filter links, keyed by name.
	 * @return mixed
	 */
	public function add_view( mixed $views ): mixed {
		if ( is_array( $views ) && current_user_can( 'manage_options' ) ) {
			if ( $this->is_filtered() ) {
				$views = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views );
			}

			$views[ QUERY_ARG_SUSPENDED ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
				esc_url( admin_url( 'users.php?' . QUERY_ARG_SUSPENDED . '=1' ) ),
				$this->is_filtered() ? ' class="current" aria-current="page"' : '',
				esc_html_x( 'Suspended', 'filter on the list of users', 'account-tripwire' ),
				esc_html( number_format_i18n( Plugin::instance()->get_suspensions()->count_active() ) )
			);
		}

		return $views;
	}

	/**
	 * Mark the list's query when the filter is on.
	 *
	 * @since 0.5.0
	 * @param mixed $query_args WP_User_Query arguments.
	 * @return mixed
	 */
	public function filter_list( mixed $query_args ): mixed {
		if ( is_array( $query_args ) && $this->is_filtered() ) {
			$query_args[ QUERY_ARG_SUSPENDED ] = true;

			// WordPress clears its cache of user queries when users change, not when suspensions do.
			$query_args['cache_results'] = false;
		}

		return $query_args;
	}

	/**
	 * Limit a marked query to suspended users.
	 *
	 * @since 0.5.0
	 * @param mixed $user_query The WP_User_Query, before it runs.
	 */
	public function limit_query( mixed $user_query ): void {
		if ( $user_query instanceof \WP_User_Query && true === $user_query->get( QUERY_ARG_SUSPENDED ) ) {
			$user_query->query_where .= Plugin::instance()->get_suspensions()->get_suspended_users_sql();
		}
	}

	/**
	 * Whether the "Suspended" filter is on.
	 *
	 * @since 0.5.0
	 * @return bool
	 */
	private function is_filtered(): bool {
		return '1' === get_query_text( QUERY_ARG_SUSPENDED ) && current_user_can( 'manage_options' );
	}

	/**
	 * Add the bulk actions.
	 *
	 * @since 0.5.0
	 * @param mixed $actions Action labels, keyed by name.
	 * @return mixed
	 */
	public function add_bulk_actions( mixed $actions ): mixed {
		if ( is_array( $actions ) && current_user_can( 'manage_options' ) ) {
			$actions[ BULK_ACTION_SUSPEND ] = sprintf(
				/* translators: %d is a number of hours */
				_n( 'Suspend for %d hour', 'Suspend for %d hours', DEFAULT_SUSPENSION_HOURS, 'account-tripwire' ),
				DEFAULT_SUSPENSION_HOURS
			);

			$actions[ BULK_ACTION_UNSUSPEND ] = _x( 'Unsuspend', 'bulk action on users', 'account-tripwire' );
		}

		return $actions;
	}

	/**
	 * Carry out a bulk action. Runs on load-users.php.
	 *
	 * Not on handle_bulk_actions-users: by then WordPress has redirected and dropped the nonce from the URL.
	 *
	 * @since 0.5.0
	 */
	public function handle_bulk_action(): void {
		$actions = array_intersect( array( get_query_text( 'action' ), get_query_text( 'action2' ) ), array( BULK_ACTION_SUSPEND, BULK_ACTION_UNSUSPEND ) );
		$action  = (string) reset( $actions );

		if ( '' !== $action ) {
			check_admin_referer( 'bulk-users' );

			$user_ids      = array_map( 'absint', (array) ( $_GET['users'] ?? array() ) );
			$changed_count = 0;
			$has_failed    = false;

			foreach ( $user_ids as $user_id ) {
				if ( ! $this->can_manage( $user_id ) ) {
					continue;
				}

				$is_suspending = BULK_ACTION_SUSPEND === $action;
				$is_changed    = $is_suspending ? $this->suspend( $user_id, DEFAULT_SUSPENSION_HOURS, '' ) : Plugin::instance()->get_suspensions()->unsuspend( $user_id, get_current_user_id() );

				if ( $is_changed ) {
					++$changed_count;
				} else {
					$has_failed = $has_failed || NOTICE_FAILED === $this->explain_no_change( $user_id, $is_suspending );
				}
			}

			if ( $has_failed ) {
				$notice = NOTICE_FAILED;
			} elseif ( 0 === $changed_count ) {
				$notice = NOTICE_NOT_CHANGED;
			} else {
				$notice = BULK_ACTION_SUSPEND === $action ? NOTICE_SUSPENDED : NOTICE_UNSUSPENDED;
			}

			$referer     = wp_get_referer();
			$return_path = false === $referer ? admin_url( 'users.php' ) : remove_query_arg( array( 'action', 'action2', 'users', '_wpnonce', '_wp_http_referer' ), $referer );

			Plugin::instance()->get_admin_notices()->redirect( $return_path, $notice, $changed_count );
		}
	}

	/**
	 * Whether the current user may suspend and unsuspend another one.
	 *
	 * @since 0.5.0
	 * @param int $user_id The other user.
	 * @return bool False for themselves, and for a user who doesn't exist.
	 */
	private function can_manage( int $user_id ): bool {
		return get_current_user_id() !== $user_id && get_userdata( $user_id ) instanceof \WP_User && current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $user_id );
	}

	/**
	 * Suspend a user by hand.
	 *
	 * @since 0.5.0
	 * @param int    $user_id User to suspend.
	 * @param int    $hours   Number of hours from now.
	 * @param string $reason  Why, for administrators.
	 * @return bool Whether they are now suspended for longer than before.
	 */
	private function suspend( int $user_id, int $hours, string $reason ): bool {
		$result = Plugin::instance()->get_suspensions()->suspend( $user_id, $hours * HOUR_IN_SECONDS, $reason, '', get_current_user_id() );

		return in_array( $result, array( SUSPEND_RESULT_CREATED, SUSPEND_RESULT_EXTENDED ), true );
	}

	/**
	 * Tell a change that wasn't needed from one that failed.
	 *
	 * @since 0.5.2
	 * @param int  $user_id       User who was to be changed.
	 * @param bool $is_suspending Whether they were to be suspended, rather than unsuspended.
	 * @return string NOTICE_NOT_CHANGED or NOTICE_FAILED.
	 */
	private function explain_no_change( int $user_id, bool $is_suspending ): string {
		$is_suspended = Plugin::instance()->get_suspensions()->get_active( $user_id ) instanceof Suspension;

		return $is_suspended === $is_suspending ? NOTICE_NOT_CHANGED : NOTICE_FAILED;
	}

	/**
	 * Show the section on another user's edit screen.
	 *
	 * @since 0.5.0
	 * @param mixed $user The WP_User being edited.
	 */
	public function render_profile_section( mixed $user ): void {
		if ( $user instanceof \WP_User && $this->can_manage( $user->ID ) ) {
			$suspension = Plugin::instance()->get_suspensions()->get_active( $user->ID );
			$history    = Plugin::instance()->get_suspensions()->get_history( $user->ID, HISTORY_PROFILE_ROWS );
			$has_users  = false;

			require ACTTRIP_PATH . 'views/profile-section.php';
		}
	}

	/**
	 * Print the form that the section's fields belong to, outside the profile form.
	 *
	 * The fields name it in their form attribute. Inside the profile form, pressing Enter in any
	 * profile field would press our button.
	 *
	 * @since 0.5.0
	 */
	public function render_profile_form(): void {
		$user_id = absint( get_query_text( 'user_id' ) );

		if ( $this->can_manage( $user_id ) ) {
			printf( '<form id="%s" method="post" action="%s">', esc_attr( PROFILE_FORM_ID ), esc_url( admin_url( 'admin-post.php' ) ) );
			printf( '<input type="hidden" name="action" value="%s"><input type="hidden" name="user_id" value="%d">', esc_attr( ACTION_CHANGE_USER ), (int) $user_id );
			wp_nonce_field( ACTION_CHANGE_USER, '_wpnonce', false );
			echo '</form>';
		}
	}

	/**
	 * Suspend or unsuspend a user from their edit screen.
	 *
	 * @since 0.5.0
	 */
	public function change_user(): never {
		verify_admin_action( ACTION_CHANGE_USER );

		$user_id = absint( get_posted_text( 'user_id' ) );
		$change  = get_posted_text( FIELD_CHANGE );
		$count   = 1;

		if ( ! $this->can_manage( $user_id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to edit this user.', 'account-tripwire' ), '', array( 'response' => 403 ) );
		}

		if ( BULK_ACTION_UNSUSPEND === $change ) {
			$is_ended = Plugin::instance()->get_suspensions()->unsuspend( $user_id, get_current_user_id(), '1' === get_posted_text( FIELD_IS_MISTAKE ) );
			$notice   = $is_ended ? NOTICE_UNSUSPENDED : $this->explain_no_change( $user_id, false );
		} else {
			$hours = filter_var(
				get_posted_text( FIELD_HOURS ),
				FILTER_VALIDATE_INT,
				array(
					'options' => array(
						'min_range' => SUSPENSION_HOURS_MIN,
						'max_range' => SUSPENSION_HOURS_MAX,
					),
				)
			);

			if ( false === $hours ) {
				$notice = NOTICE_INVALID_HOURS;
			} else {
				$notice = $this->suspend( $user_id, $hours, get_posted_text( FIELD_REASON ) ) ? NOTICE_SUSPENDED : $this->explain_no_change( $user_id, true );
			}
		}

		Plugin::instance()->get_admin_notices()->redirect( admin_url( 'user-edit.php?user_id=' . $user_id ), $notice, $count );
	}
}
