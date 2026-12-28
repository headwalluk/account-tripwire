<?php
/**
 * WP-CLI Commands
 *
 * @package Account_Tripwire
 * @since 0.1.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Manage Account Tripwire.
 *
 * @since 0.1.0
 */
class CLI_Commands {

	/**
	 * Show or set the plugin's mode.
	 *
	 * ## OPTIONS
	 *
	 * [<mode>]
	 * : New mode: suspend, log_only or off. Leave out to show the current one.
	 *
	 * [--dry-run]
	 * : Report what would change, without changing anything.
	 *
	 * ## EXAMPLES
	 *
	 *     # Show the current mode
	 *     $ wp acttrip mode
	 *     suspend
	 *
	 *     # Record alarms without suspending anyone
	 *     $ wp acttrip mode log_only
	 *     Success: Mode changed from suspend to log_only.
	 *
	 * @since 0.1.0
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function mode( array $args, array $assoc_args ): void {
		$current_mode = Plugin::instance()->get_settings()->get_string( OPTION_MODE );
		$new_mode     = $args[0] ?? null;
		$is_dry_run   = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		if ( null === $new_mode ) {
			\WP_CLI::line( $current_mode );
		} elseif ( ! in_array( $new_mode, MODES, true ) ) {
			\WP_CLI::error( sprintf( "'%s' is not a mode. Use one of: %s.", $new_mode, implode( ', ', MODES ) ) );
		} elseif ( $new_mode === $current_mode ) {
			\WP_CLI::success( sprintf( 'Mode is already %s.', $current_mode ) );
		} elseif ( $is_dry_run ) {
			\WP_CLI::success( sprintf( 'Dry run: would change the mode from %s to %s.', $current_mode, $new_mode ) );
		} else {
			update_option( OPTION_MODE, $new_mode );

			if ( Plugin::instance()->get_settings()->get_string( OPTION_MODE ) !== $new_mode ) {
				\WP_CLI::error( 'The mode could not be saved.' );
			}

			\WP_CLI::success( sprintf( 'Mode changed from %s to %s.', $current_mode, $new_mode ) );
		}
	}
}
