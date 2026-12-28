# Hooks and filters

These are the parts of Account Tripwire that other code can rely on. Anything not listed here is internal, and may change in any release. That includes the database tables, and every class and function in the `Account_Tripwire` namespace except the two [interfaces](#interfaces).

[Extending Account Tripwire](extending.md) has working examples.

## Compatibility

- Names and arguments don't change within a major version. New arguments are only added at the end
- A renamed hook keeps working under its old name until at least the next major version
- Anything that could break existing code is listed at the top of its release in the [changelog](../../CHANGELOG.md)

## Reporting an event

### `acttrip_record_event`

An action that **your code fires** to report that a user did something. The alarms that count that type are checked straight away.

```php
do_action( 'acttrip_record_event', $user_id, 'report_downloaded' );
```

| Argument | Type | |
|---|---|---|
| `$user_id` | `int` | Who did it |
| `$event_type` | `string` | Your own name for it: lowercase letters, digits and underscores, up to 64 characters |

- **Check a nonce first.** If you report an event from a request that hasn't been verified, another website can make a member's browser send it, and get them suspended
- **It may not return.** If the current user is suspended as a result, the request is refused and ends there. Fire it before the work you want to protect
- Fire it on `init` or later
- Nothing is recorded while the plugin is off, or for an exempt user
- If the plugin isn't active, firing it does nothing

## Filters

| Filter | Arguments | Return |
|---|---|---|
| [`acttrip_is_user_exempt`](#acttrip_is_user_exempt) | `bool $is_exempt, int $user_id, string $event_type` | `bool` |
| [`acttrip_alarms`](#acttrip_alarms) | `array $alarms` | `array` |
| [`acttrip_event_types`](#acttrip_event_types) | `array $event_types` | `array` |
| [`acttrip_suspension_seconds`](#acttrip_suspension_seconds) | `int $seconds, int $user_id, string $event_type, string $alarm_id` | `int` |
| [`acttrip_is_request_allowed`](#acttrip_is_request_allowed) | `bool $is_allowed, int $user_id` | `bool` |
| [`acttrip_alert_recipients`](#acttrip_alert_recipients) | `array $recipients, int $user_id` | `array` |
| [`acttrip_integrations`](#acttrip_integrations) | `array $integrations` | `array` |
| [`acttrip_updater_enabled`](#acttrip_updater_enabled) | `bool $is_enabled` | `bool` |

### `acttrip_is_user_exempt`

Return `true` to leave a user out of the alarms. Their events aren't recorded. They can still be suspended by hand.

Administrators are always exempt, whatever this returns. It isn't applied by `wp acttrip scan`.

### `acttrip_alarms`

Add, change or remove alarms in code. The array is keyed by alarm ID, which follows the same rules as an event type. Each alarm needs every one of these:

| Key | Type | |
|---|---|---|
| `name` | `string` | Shown to administrators |
| `event_type` | `string` | What it counts |
| `count` | `int` | The number that trips it, from 1 to 100,000 |
| `window` | `int` | Seconds, from 1 to a year |
| `suspension` | `int` | Seconds, from 60 to a year |
| `mode` | `string` | `suspend`, `log_only` or `off` |

An alarm with a missing or invalid value is ignored, and the reason is logged. The settings page shows only the stored alarms, with a note that code changes them. `wp acttrip alarms` shows the result.

This runs on every event, so keep it fast.

### `acttrip_event_types`

Labels for event types, keyed by type. Without a label, a type still works, but the settings page shows its raw name marked "(not registered)".

### `acttrip_suspension_seconds`

Change how long a tripped alarm suspends a user for. `$event_type` is the type the alarm counts, so it is `account_suspended` for a repeat offender alarm. Anything that isn't a positive number is ignored.

It also runs for alarms that only log, and may run more than once in a burst, so it shouldn't have side effects.

### `acttrip_is_request_allowed`

Let a suspended user make a particular request. `$is_allowed` is already `true` for the suspension page and for logging out.

- It runs early on `init`, before WordPress has worked out which page is wanted. Conditional tags such as `is_page()` don't work yet
- It can't open the REST API or XML-RPC, which are checked again later
- Returning `false` for the suspension page or logging out locks the user out of those too

### `acttrip_alert_recipients`

Change who is sent an alert about a user. `$recipients` comes from the settings, and holds one blank string when no addresses are set. Return an empty array to send nothing. Values that aren't email addresses are dropped. The limit of one alert an hour still applies.

### `acttrip_integrations`

Add an object that implements [`Account_Tripwire\Integration`](#interfaces). Runs once on `init` at priority 20, so add your filter before then.

### `acttrip_updater_enabled`

Return `false` to stop the plugin checking GitHub for updates.

## Actions

| Action | Arguments | Fires |
|---|---|---|
| `acttrip_alarm_tripped` | `int $user_id, string $event_type, int $event_count, string $alarm_id, bool $is_log_only` | Once for each alarm that trips, however many requests were in the burst |
| `acttrip_user_suspended` | `int $user_id, int $expires_at, string $reason` | When a user is suspended, automatically or by hand. Not when a suspension is made longer |
| `acttrip_user_unsuspended` | `int $user_id` | When a suspension is ended early. Not when it expires, because nothing runs at that moment |
| `acttrip_all_users_unsuspended` | `int $ended_count` | Once after Unsuspend all, in place of the action above for each user |

`$expires_at` is a Unix timestamp. `$reason` is for administrators, so don't show it to the user.

The first two fire inside the request that tripped the alarm, which is often one of many arriving at once. Keep handlers quick, and don't send an email for each one.

## Interfaces

| Interface | Purpose |
|---|---|
| `Account_Tripwire\Integration` | Watches another plugin, describes its events and supplies default alarms |
| `Account_Tripwire\Past_Events` | Optional. Lets `wp acttrip scan` read past activity |

See [Watch another plugin](extending.md#watch-another-plugin).

## Other public contracts

- The shortcodes `[acttrip_suspended_until]` and `[acttrip_logout_link]`
- The [WP-CLI commands](../wp-cli.md) and their options
- The [abilities](abilities.md): their names, inputs and outputs
- The option `acttrip_mode`, for setting the mode before the plugin is first activated: `suspend`, `log_only` or `off`
- The option `acttrip_abilities_enabled`, for switching the abilities on or off: `1` or `0`
- The error code `acttrip_suspended`, sent with status 403:

  ```json
  {"code":"acttrip_suspended","message":"…","data":{"status":403}}
  ```

  That is the REST API's form. `admin-ajax.php` sends `{"success":false,"data":{"code":"acttrip_suspended","message":"…"}}`. The message is plain text, translated, and safe to show to the user
