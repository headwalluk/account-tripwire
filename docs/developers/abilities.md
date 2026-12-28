# Abilities

Account Tripwire registers four read-only abilities with the WordPress Abilities API, in the category `account-tripwire`. They are registered unless the setting **AI agents** is switched off. For site owners, see [AI agents](../ai-agents.md).

Names, inputs and outputs are public contracts. Within a major version, fields are only added.

## Calling them

Every ability is annotated `readonly`, so over the REST API it is called with `GET`, and its input goes in the `input` query parameter:

```
GET /wp-json/wp-abilities/v1/abilities/account-tripwire/list-offenders/run?input[days]=7&input[limit]=1
```

With WP-CLI, name a user who has permission:

```bash
wp ability run account-tripwire/list-offenders --input='{"days":7}' --user=admin
```

From PHP:

```php
$ability = wp_get_ability( 'account-tripwire/get-status' );
$result  = $ability instanceof WP_Ability ? $ability->execute() : null;
```

- The caller needs the `manage_options` capability
- Times are ISO 8601 in UTC, such as `2027-01-04T09:30:00+00:00`
- `user` can be an ID, a username or an email address
- `limit` is from 1 to 100, and 20 by default
- An unknown user gives the error `acttrip_user_not_found`. If the database can't be read, the error is `acttrip_database_error`, never an empty result

## `account-tripwire/get-status`

**Input:** none.

| Field | Type | |
|---|---|---|
| `plugin_version` | string | |
| `mode` | string | `suspend`, `log_only` or `off`. When it is `off`, suspensions aren't enforced |
| `suspended_users` | integer | Users suspended now |
| `recent` | array | What the alarms did in the last 1, 7 and 30 days: `days`, `users`, `suspensions` and `log_only_trips` |
| `event_retention_days` | integer | |
| `alarms` | array | `id`, `name`, `event_type`, `count`, `window_seconds`, `suspension_seconds` and `mode` |

`recent` leaves out suspensions made by hand and those ended as a mistake.

## `account-tripwire/list-suspensions`

| Input | Type | |
|---|---|---|
| `status` | string | `current` (default) for users suspended now, `log_only` for alarms that suspended nobody, or `all` for the whole history |
| `user` | integer or string | Only this user |
| `days` | integer | Only suspensions that started in this many days, up to 3650 |
| `limit`, `offset` | integer | |

Returns `total`, the number that matched, and `suspensions`, newest first:

| Field | Type | |
|---|---|---|
| `user_id`, `user_login`, `display_name` | | |
| `status` | string | `active`, `log_only`, `ended_as_mistake`, `ended_early` or `expired` |
| `started_at`, `expires_at` | time | |
| `ended_at` | time or null | Set when it was ended early |
| `alarm_id` | string or null | Null when it was made by hand |
| `reason` | string | |

## `account-tripwire/list-offenders`

Users ranked by how often alarms have suspended them, then by how often alarms have only logged them. Suspensions made by hand and those ended as a mistake don't count.

| Input | Type | |
|---|---|---|
| `days` | integer | How far to look back, up to 3650. The default is 30 |
| `limit` | integer | |

Returns `days`, `total`, the number of users who tripped an alarm, and `offenders`, worst first:

| Field | Type | |
|---|---|---|
| `user_id`, `user_login`, `display_name` | | |
| `suspensions`, `log_only_trips` | integer | |
| `last_tripped_at` | time | |
| `suspended_until` | time or null | Null when they aren't suspended now |
| `last_ip_address` | string or null | From their latest recorded event. Null when none is left |
| `last_event_at` | time or null | |

## `account-tripwire/get-user-activity`

| Input | Type | |
|---|---|---|
| `user` | integer or string | Required |
| `limit` | integer | Most events to return |

| Field | Type | |
|---|---|---|
| `user_id`, `user_login`, `display_name` | | |
| `suspended_until` | time or null | |
| `activity` | array | For each kind of event: `event_type`, `count` and `last_at` |
| `ip_addresses` | array | Up to 20, latest first: `ip_address`, `count` and `last_at` |
| `events` | array | Newest first: `event_type`, `occurred_at` and `ip_address` |

Counts cover the events still stored. See [Privacy](../how-it-works.md#privacy).
