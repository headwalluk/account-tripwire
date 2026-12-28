<?php
/**
 * LearnDash Integration Class
 *
 * @package Account_Tripwire
 * @since 0.4.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Reports each LearnDash quiz that a logged-in user submits.
 *
 * @since 0.4.0
 */
class LearnDash_Integration implements Integration, Past_Events {

	/**
	 * Get the integration's permanent ID.
	 *
	 * @since 0.4.0
	 * @return string
	 */
	public function get_id(): string {
		return 'learndash';
	}

	/**
	 * Whether LearnDash is active.
	 *
	 * @since 0.4.0
	 * @return bool
	 */
	public function is_available(): bool {
		return defined( 'LEARNDASH_VERSION' );
	}

	/**
	 * Get the event types it reports.
	 *
	 * @since 0.4.0
	 * @return array<string,string>
	 */
	public function get_event_types(): array {
		return array( EVENT_QUIZ_SUBMITTED => __( 'LearnDash quiz submitted', 'account-tripwire' ) );
	}

	/**
	 * Get its default alarms.
	 *
	 * @since 0.4.0
	 * @return array<string,array{name: string, event_type: string, count: int, window: int, suspension: int, mode: string}>
	 */
	public function get_default_alarms(): array {
		return array(
			'learndash_quiz_burst'    => array(
				'name'       => __( 'Quiz burst', 'account-tripwire' ),
				'event_type' => EVENT_QUIZ_SUBMITTED,
				'count'      => 5,
				'window'     => 10,
				'suspension' => DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
			'learndash_quiz_run'      => array(
				'name'       => __( 'Quiz run', 'account-tripwire' ),
				'event_type' => EVENT_QUIZ_SUBMITTED,
				'count'      => 25,
				'window'     => 10 * MINUTE_IN_SECONDS,
				'suspension' => DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
			'learndash_quiz_hour'     => array(
				'name'       => __( 'Quiz hour', 'account-tripwire' ),
				'event_type' => EVENT_QUIZ_SUBMITTED,
				'count'      => 80,
				'window'     => HOUR_IN_SECONDS,
				'suspension' => DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
			'learndash_quiz_marathon' => array(
				'name'       => __( 'Quiz marathon', 'account-tripwire' ),
				'event_type' => EVENT_QUIZ_SUBMITTED,
				'count'      => 300,
				'window'     => 12 * HOUR_IN_SECONDS,
				'suspension' => DAY_IN_SECONDS,
				'mode'       => MODE_SUSPEND,
			),
		);
	}

	/**
	 * Attach its hook, ahead of LearnDash's own handler at priority 10, which does the slow work and ends the request.
	 *
	 * @since 0.4.0
	 */
	public function register_hooks(): void {
		add_action( 'wp_ajax_wp_pro_quiz_completed_quiz', array( $this, 'report_submission' ), 5, 0 );
	}

	/**
	 * Report a submitted quiz, if it carries the nonce that LearnDash is about to check.
	 *
	 * @since 0.4.0
	 */
	public function report_submission(): void {
		$user_id      = get_current_user_id();
		$nonce        = $_POST['quiz_nonce'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only passed to wp_verify_nonce().
		$quiz_post_id = $this->get_posted_id( 'quiz' );
		$pro_quiz_id  = $this->get_posted_id( 'quizId' );

		if ( $user_id > 0 && is_string( $nonce ) && wp_verify_nonce( $nonce, "sfwd-quiz-nonce-{$quiz_post_id}-{$pro_quiz_id}-{$user_id}" ) ) {
			Plugin::instance()->get_alarm_monitor()->handle_event( $user_id, EVENT_QUIZ_SUBMITTED );
		}
	}

	/**
	 * Get an ID from the submitted form, converted as LearnDash converts it for its nonce.
	 *
	 * @since 0.4.0
	 * @param string $key Field name.
	 * @return int 0 when it is missing.
	 */
	private function get_posted_id( string $key ): int {
		$value = $_POST[ $key ] ?? 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- The nonce can't be checked without it; absint() below.

		return is_scalar( $value ) ? absint( $value ) : 0;
	}

	/**
	 * Read completed quizzes from LearnDash's activity table, oldest first.
	 *
	 * The table can be huge, so it is read a day at a time through the index on activity_completed.
	 *
	 * @since 0.4.0
	 * @param int $after  Unix timestamp; read events from this second.
	 * @param int $before Unix timestamp; read events up to, but not in, this second.
	 * @return \Iterator<int,array{user_id: int, event_type: string, occurred_at: int}>
	 */
	public function read_past_events( int $after, int $before ): \Iterator {
		global $wpdb;

		$table_name = \LDLMS_DB::get_table_name( 'user_activity' );

		for ( $day_start = $after; $day_start < $before; $day_start += DAY_IN_SECONDS ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A one-off report from WP-CLI.
				$wpdb->prepare(
					"SELECT user_id, activity_completed FROM %i WHERE activity_completed >= %d AND activity_completed < %d AND activity_type = 'quiz' AND user_id > 0 ORDER BY activity_completed, activity_id",
					$table_name,
					$day_start,
					min( $day_start + DAY_IN_SECONDS, $before )
				)
			);

			foreach ( $rows as $row ) {
				yield array(
					'user_id'     => (int) $row->user_id,
					'event_type'  => EVENT_QUIZ_SUBMITTED,
					'occurred_at' => (int) $row->activity_completed,
				);
			}
		}
	}
}
