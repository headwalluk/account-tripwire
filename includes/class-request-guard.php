<?php
/**
 * Request Guard Class
 *
 * @package Account_Tripwire
 * @since 0.2.0
 */

namespace Account_Tripwire;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Refuses every request a suspended user makes, except the suspension page and logging out.
 *
 * @since 0.2.0
 */
class Request_Guard {

	/**
	 * Whether check_request() let this request through as the suspension page.
	 *
	 * @since 0.2.0
	 * @var bool
	 */
	private bool $is_suspension_page_expected = false;

	/**
	 * Get the logged-in user's suspension.
	 *
	 * @since 0.2.0
	 * @return ?Suspension Null when not suspended, not logged in, or the plugin is off.
	 */
	public function get_current_suspension(): ?Suspension {
		$plugin  = Plugin::instance();
		$user_id = get_current_user_id();
		$is_off  = MODE_OFF === $plugin->get_settings()->get_string( OPTION_MODE );

		return $user_id > 0 && ! $is_off ? $plugin->get_suspensions()->get_active( $user_id ) : null;
	}

	/**
	 * Check a request made with a login cookie, on init.
	 *
	 * @since 0.2.0
	 */
	public function check_request(): void {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) {
			return;
		}

		$suspension = $this->get_current_suspension();

		if ( $suspension instanceof Suspension ) {
			$this->prevent_caching();

			// REST comes first: ?rest_route= turns any URL into an API request, the suspension page included.
			$this->is_suspension_page_expected = ! $this->is_rest_url() && $this->is_suspension_page_url();

			/**
			 * Filters whether a suspended user's request is allowed.
			 *
			 * @since 0.2.0
			 * @param bool $is_allowed True for the suspension page and for logging out.
			 * @param int  $user_id    The suspended user.
			 */
			$is_allowed = apply_filters( 'acttrip_is_request_allowed', $this->is_suspension_page_expected || $this->is_logout_request(), $suspension->user_id );

			if ( ! filter_var( $is_allowed, FILTER_VALIDATE_BOOLEAN ) ) {
				$this->refuse( $suspension );
			}
		}
	}

	/**
	 * Check that WordPress is about to show the suspension page, when that is why the request was allowed.
	 *
	 * @since 0.2.0
	 */
	public function check_template(): void {
		if ( $this->is_suspension_page_expected && ! is_page( Plugin::instance()->get_suspension_page()->get_page_id() ) ) {
			$suspension = $this->get_current_suspension();

			if ( $suspension instanceof Suspension ) {
				Plugin::instance()->get_suspension_page()->show_built_in_message( $suspension );
			}
		}
	}

	/**
	 * Refuse a REST request made with an application password or any other API sign-in.
	 *
	 * These users are known only once WordPress is serving the API, long after init.
	 *
	 * @since 0.2.0
	 * @param mixed $result Null, true, or a WP_Error from an earlier check.
	 * @return mixed
	 */
	public function check_rest_authentication( mixed $result ): mixed {
		if ( ! is_wp_error( $result ) ) {
			$suspension = $this->get_current_suspension();

			if ( $suspension instanceof Suspension ) {
				$this->prevent_caching();
				$result = new \WP_Error( ERROR_CODE_SUSPENDED, Plugin::instance()->get_suspension_page()->get_message( $suspension ), array( 'status' => 403 ) );
			}
		}

		return $result;
	}

	/**
	 * Refuse a suspended user's XML-RPC sign-in. Other sign-ins pass, so that the user sees the suspension page.
	 *
	 * @since 0.2.0
	 * @param mixed $user The user, or a WP_Error or null from an earlier check.
	 * @return mixed
	 */
	public function check_xmlrpc_authentication( mixed $user ): mixed {
		$plugin        = Plugin::instance();
		$is_xmlrpc     = defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST;
		$is_plugin_off = MODE_OFF === $plugin->get_settings()->get_string( OPTION_MODE );

		if ( $is_xmlrpc && ! $is_plugin_off && $user instanceof \WP_User ) {
			$suspension = $plugin->get_suspensions()->get_active( $user->ID );

			if ( $suspension instanceof Suspension ) {
				$user = new \WP_Error( ERROR_CODE_SUSPENDED, $plugin->get_suspension_page()->get_message( $suspension ) );
			}
		}

		return $user;
	}

	/**
	 * Give the reason in the XML-RPC error, which WordPress otherwise reports as a wrong password.
	 *
	 * @since 0.2.0
	 * @param mixed $xmlrpc_error The IXR_Error about to be sent.
	 * @param mixed $login_error  The WP_Error from the sign-in.
	 * @return mixed
	 */
	public function describe_xmlrpc_error( mixed $xmlrpc_error, mixed $login_error ): mixed {
		if ( $login_error instanceof \WP_Error && ERROR_CODE_SUSPENDED === $login_error->get_error_code() ) {
			$xmlrpc_error = new \IXR_Error( 403, $login_error->get_error_message() );
		}

		return $xmlrpc_error;
	}

	/**
	 * End the request with the refusal that suits its type.
	 *
	 * @since 0.2.0
	 * @param Suspension $suspension The user's suspension.
	 */
	public function refuse( Suspension $suspension ): never {
		$suspension_page = Plugin::instance()->get_suspension_page();
		$message         = $suspension_page->get_message( $suspension );

		$this->prevent_caching();

		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			$this->send_xmlrpc_error( $message );
		} elseif ( $this->is_rest_url() ) {
			wp_send_json(
				array(
					'code'    => ERROR_CODE_SUSPENDED,
					'message' => $message,
					'data'    => array( 'status' => 403 ),
				),
				403
			);
		} elseif ( wp_doing_ajax() || $this->is_script_request() ) {
			wp_send_json_error(
				array(
					'code'    => ERROR_CODE_SUSPENDED,
					'message' => $message,
				),
				403
			);
		} else {
			$url = $suspension_page->get_url();

			// Never redirect from the page's own URL, whatever was wrong with the request: that could loop.
			if ( '' === $url || $this->is_same_path( $url ) ) {
				$suspension_page->show_built_in_message( $suspension );
			} else {
				// Not wp_safe_redirect(): for a host it doesn't know, it falls back to wp-admin, which would loop.
				wp_redirect( $url, 302, PLUGIN_NAME ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The URL is the permalink of a page chosen by an administrator.
			}
		}

		exit;
	}

	/**
	 * Tell browsers, proxies and page caches not to keep the response.
	 *
	 * @since 0.2.0
	 */
	private function prevent_caching(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The name page cache plugins look for.
		}

		if ( ! headers_sent() ) {
			nocache_headers();
		}
	}

	/**
	 * Whether this is a request to log out.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	private function is_logout_request(): bool {
		$action = $_REQUEST['action'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Only compared with a fixed value; wp-login.php checks the log out nonce itself.

		return 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) && 'logout' === $action;
	}

	/**
	 * Whether the request is a plain view of the suspension page.
	 *
	 * Any other query parameter or a POST is refused: either could show another page or run another plugin's action.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	private function is_suspension_page_url(): bool {
		$url = Plugin::instance()->get_suspension_page()->get_url();

		$page_parameters = array();
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $page_parameters );

		$method = $_SERVER['REQUEST_METHOD'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared with fixed values.

		return '' !== $url
			&& in_array( $method, array( 'GET', 'HEAD' ), true )
			&& $this->is_same_path( $url )
			&& wp_unslash( $_GET ) === $page_parameters; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only compared, never used.
	}

	/**
	 * Whether the request is for the WordPress REST API, which WordPress itself hasn't worked out by init.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	private function is_rest_url(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification -- Read-only check of the request type.
		$has_rest_route = ! empty( $_GET['rest_route'] ) || ! empty( $_POST['rest_route'] );

		$home_path    = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		$request_path = trailingslashit( $this->get_request_path() );
		$rest_prefix  = '/' . trim( rest_get_url_prefix(), '/' ) . '/';

		return $has_rest_route
			|| str_starts_with( $request_path, $home_path . $rest_prefix )
			|| str_starts_with( $request_path, $home_path . '/index.php' . $rest_prefix );
	}

	/**
	 * Whether a front-end script sent the request, going by the header jQuery adds.
	 *
	 * @since 0.2.0
	 * @return bool
	 */
	private function is_script_request(): bool {
		$requested_with = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared with a fixed value.

		return is_string( $requested_with ) && 0 === strcasecmp( $requested_with, 'XMLHttpRequest' );
	}

	/**
	 * Whether the request's path is the same as a URL's, ignoring a trailing slash.
	 *
	 * @since 0.2.0
	 * @param string $url URL to compare.
	 * @return bool
	 */
	private function is_same_path( string $url ): bool {
		$url_path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );

		return untrailingslashit( $url_path ) === untrailingslashit( $this->get_request_path() );
	}

	/**
	 * Get the request's decoded path, without its query string.
	 *
	 * @since 0.2.0
	 * @return string
	 */
	private function get_request_path(): string {
		$request_uri = $_SERVER['REQUEST_URI'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared, never stored or printed.

		return rawurldecode( explode( '?', is_string( $request_uri ) ? $request_uri : '', 2 )[0] );
	}

	/**
	 * Send an XML-RPC error. WordPress has no XML-RPC server to send one this early.
	 *
	 * @since 0.2.0
	 * @param string $message Error message.
	 */
	private function send_xmlrpc_error( string $message ): void {
		require_once ABSPATH . WPINC . '/class-IXR.php';

		$error = new \IXR_Error( 403, $message );

		header( 'Content-Type: text/xml; charset=UTF-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $error->getXml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- IXR_Error escapes the message.
	}
}
