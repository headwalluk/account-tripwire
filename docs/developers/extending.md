# Extending Account Tripwire

Recipes for common changes. Put the code in a small plugin of your own or a must-use plugin, not in the theme: it should keep working when the theme changes.

[Hooks and filters](hooks-and-filters.md) lists everything available.

## Exempt a role

```php
/**
 * Never suspend instructors automatically.
 *
 * @param bool $is_exempt Whether the user is already exempt.
 * @param int  $user_id   User ID.
 * @return bool
 */
function example_exempt_instructors( $is_exempt, $user_id ) {
	return $is_exempt || user_can( $user_id, 'group_leader' );
}
add_filter( 'acttrip_is_user_exempt', 'example_exempt_instructors', 10, 2 );
```

## Protect your own code

Say your site builds a slow report when a member clicks a button. Report each click as an event, before the slow part:

```php
/**
 * Build a report, unless the member is asking for too many.
 */
function example_download_report() {
	check_admin_referer( 'example_download_report' );

	// If this trips an alarm, the request is refused here and goes no further.
	do_action( 'acttrip_record_event', get_current_user_id(), 'report_downloaded' );

	example_build_report();
}
add_action( 'admin_post_example_download_report', 'example_download_report' );

/**
 * Give the event a readable name on the settings page.
 *
 * @param array $event_types Labels, keyed by event type.
 * @return array
 */
function example_name_event_type( $event_types ) {
	$event_types['report_downloaded'] = __( 'Report downloaded', 'example' );

	return $event_types;
}
add_filter( 'acttrip_event_types', 'example_name_event_type' );
```

Then add an alarm that counts "Report downloaded" on the settings page, or in code as shown next.

`check_admin_referer()` matters. Without it, another website could make a member's browser send the request, and get them suspended.

## Add an alarm in code

```php
/**
 * Suspend for an hour after 10 reports in a minute.
 *
 * @param array $alarms Alarms, keyed by ID.
 * @return array
 */
function example_add_report_alarm( $alarms ) {
	$alarms['example_report_burst'] = array(
		'name'       => 'Report burst',
		'event_type' => 'report_downloaded',
		'count'      => 10,
		'window'     => MINUTE_IN_SECONDS,
		'suspension' => HOUR_IN_SECONDS,
		'mode'       => 'suspend',
	);

	return $alarms;
}
add_filter( 'acttrip_alarms', 'example_add_report_alarm' );
```

An alarm added this way can't be changed on the settings page. Check it with `wp acttrip alarms`.

## Change the length for some users

```php
/**
 * Halve every suspension for subscribers in their first week.
 *
 * @param int $seconds Length of the suspension.
 * @param int $user_id User ID.
 * @return int
 */
function example_go_easy_on_new_members( $seconds, $user_id ) {
	$user   = get_userdata( $user_id );
	$is_new = $user instanceof WP_User && strtotime( $user->user_registered . ' UTC' ) > time() - WEEK_IN_SECONDS;

	return $is_new ? intdiv( $seconds, 2 ) : $seconds;
}
add_filter( 'acttrip_suspension_seconds', 'example_go_easy_on_new_members', 10, 2 );
```

## Let suspended users open one more page

```php
/**
 * Let suspended users read the help page.
 *
 * @param bool $is_allowed Whether the request is already allowed.
 * @return bool
 */
function example_allow_help_page( $is_allowed ) {
	$request_uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? wp_unslash( $_SERVER['REQUEST_METHOD'] ) : '';

	// The whole address has to match: extra parameters could ask WordPress for something else.
	return $is_allowed || ( 'GET' === $request_method && '/help/' === $request_uri );
}
add_filter( 'acttrip_is_request_allowed', 'example_allow_help_page' );
```

Be careful here. Each request you allow is one that a suspended script can repeat. Allow exact addresses and `GET` only, as above.

## Watch another plugin

An integration keeps everything about one plugin in one place: when to watch, what to count, and which alarms to start with. This one watches a fictional download manager:

```php
/**
 * Add the integration. Its class is declared here, because the interface exists only when Account Tripwire is active.
 *
 * @param array $integrations Integrations so far.
 * @return array
 */
function example_add_integration( $integrations ) {
	/**
	 * Reports files downloaded through Example Downloads.
	 */
	class Example_Downloads_Integration implements Account_Tripwire\Integration {

		/**
		 * Get the permanent ID.
		 *
		 * @return string
		 */
		public function get_id(): string {
			return 'example_downloads';
		}

		/**
		 * Whether the plugin it watches is active.
		 *
		 * @return bool
		 */
		public function is_available(): bool {
			return defined( 'EXAMPLE_DOWNLOADS_VERSION' );
		}

		/**
		 * Get its event types.
		 *
		 * @return array
		 */
		public function get_event_types(): array {
			return array( 'file_downloaded' => __( 'File downloaded', 'example' ) );
		}

		/**
		 * Get the alarms to add the first time it is available.
		 *
		 * @return array
		 */
		public function get_default_alarms(): array {
			return array(
				'example_download_burst' => array(
					'name'       => __( 'Download burst', 'example' ),
					'event_type' => 'file_downloaded',
					'count'      => 20,
					'window'     => MINUTE_IN_SECONDS,
					'suspension' => HOUR_IN_SECONDS,
					'mode'       => 'log_only',
				),
			);
		}

		/**
		 * Attach its hooks. Called on init, only when it is available.
		 */
		public function register_hooks(): void {
			add_action( 'example_downloads_before_send', array( $this, 'report_download' ), 5 );
		}

		/**
		 * Report a download, before the file is sent.
		 */
		public function report_download(): void {
			do_action( 'acttrip_record_event', get_current_user_id(), 'file_downloaded' );
		}
	}

	$integrations[] = new Example_Downloads_Integration();

	return $integrations;
}
add_filter( 'acttrip_integrations', 'example_add_integration' );
```

- **Choose a hook that runs before the slow work**, and only after the request has been verified. If the other plugin checks its nonce later, check the same nonce yourself first
- **Never change an alarm's ID.** A new ID is a new alarm, so sites would get it as well as the old one
- **Return the same default alarms every time.** They are compared with the last ones the site was given. If you change one in an update, sites that haven't edited it get the new values
- **Make default alarms cautious**, or start them in `log_only`. They will run on sites you have never seen

To support `wp acttrip scan`, also implement `Account_Tripwire\Past_Events`. Its one method, `read_past_events( int $after, int $before ): \Iterator`, yields an array with `user_id`, `event_type` and `occurred_at` for each event, oldest first. Read a large table in parts, through an index.

## Turn off updates on a development site

```php
/**
 * Check for updates in production only.
 *
 * @param bool $is_enabled Whether update checks are on.
 * @return bool
 */
function example_update_in_production_only( $is_enabled ) {
	return $is_enabled && 'production' === wp_get_environment_type();
}
add_filter( 'acttrip_updater_enabled', 'example_update_in_production_only' );
```
