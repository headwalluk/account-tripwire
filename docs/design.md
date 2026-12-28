# Design

For developers working on Account Tripwire. This is the plan for version 1; nothing is built yet.

## What it does

1. An **integration** reports an event, such as "user 123 submitted a quiz"
2. The core stores the event and checks the **alarms** for that event type
3. If an alarm trips, the user is **suspended** for a set time
4. Until then, every request they make while logged in is refused or sent to the **suspension page**

The core knows nothing about LearnDash. An integration reports events and suggests default alarms, and
does nothing else. Later ones (BuddyPress, WooCommerce) should need no changes to the core.

## Modes

| Mode | Effect |
|---|---|
| Off | Records nothing. Existing suspensions are not enforced |
| Log only (default) | Records events and alarms, and sends alerts. Suspends nobody automatically |
| Enforce | Suspends users when an alarm trips |

Manual suspensions apply in both log-only and enforce modes.

## Events and alarms

- Events go in the plugin's own table: user ID, event type, time, IP address. Index user, type and time
- **Insert the event, then count.** Scripts send requests in parallel, so a counter kept in user meta
  loses updates
- An alarm is an event type, a count and a number of seconds. The default for LearnDash is
  3 submissions in 10 seconds
- One burst makes one suspension and one alert, however many requests were in it
- Use `REMOTE_ADDR` for the IP address. Don't read forwarded headers, which a client can set
- IP addresses are personal data. Delete events after 30 days by default, and support WordPress's
  personal data export and erase tools

## Suspensions

- The expiry time is held in user meta, in UTC. A suspension ends when that time passes, so it doesn't
  depend on cron
- Keep the reason, the start time and who or what created it
- Sessions are left alone. The user stays logged in, so that they see the suspension page
- It must not rely on `wp_login` or `authenticate`. Some single sign-on plugins set the login cookie
  directly and fire neither
- Don't change or reset passwords

## What a suspended user can reach

| Request | Response |
|---|---|
| The suspension page | Shown |
| Log out | Allowed |
| Any other page, and wp-admin | `302` to the suspension page |
| `admin-ajax.php` | `403`, JSON |
| REST API | `403`, JSON |
| XML-RPC | Refused with an XML-RPC error |

- API requests get a `403`, not a redirect. A script would follow the redirect, receive a `200`, and make
  the site build a full page each time
- Check on `init`, as early as possible. That covers pages, wp-admin and `admin-ajax.php` for users with a
  login cookie
- **`init` is not enough for application passwords**, because WordPress accepts those only once it knows
  the request is for an API. Check again on `rest_authentication_errors`, and cover XML-RPC
- Send no-cache headers on every response to a suspended user, including the redirect and the page
- If the page is unset, unpublished or deleted, show a plain `403` message with the expiry time. Never
  redirect to a missing page, and never loop

## The suspension page

An ordinary WordPress page chosen by the site operator, so it works with any page builder. Shortcodes
fill in the details, in the site's time zone and formats:

- `[acttrip_suspended_until]`: when the suspension ends
- `[acttrip_logout_link]`: a log out link

For anyone who isn't suspended, both print nothing. Suggested wording:

> **Your account is temporarily suspended**
> We detected unusual activity on your account, so access is suspended until [time and date]. If you
> think this is a mistake, please contact [address].

## LearnDash integration

- Hook `wp_ajax_wp_pro_quiz_completed_quiz` **before** LearnDash's own handler (priority 10). That is where
  the browser submits a quiz, and most of the slow work comes after it
- When an alarm trips in enforce mode, end the request there with a `403`. The rest of the batch is
  refused as it arrives
- **Verify LearnDash's quiz nonce before recording the event.** Without that, another website could make a
  member's browser send submissions, and get them suspended. LearnDash checks
  `sfwd-quiz-nonce-{quiz}-{quizId}-{user ID}` in `quiz_nonce`
- Don't use `learndash_quiz_completed` for counting. It fires after the slow work, and also when an essay
  is graded or an administrator edits a user
- Do nothing if LearnDash isn't active, or if the hook is missing

The same rule applies to every integration: never record an event from a request that hasn't been
verified.

## Settings

| Setting | Default |
|---|---|
| Mode | Log only |
| Alarm: count and seconds, for each event type | 3 in 10 seconds (LearnDash quiz submission) |
| Suspension length | 24 hours |
| Suspension page | None |
| Alert email addresses | The site's admin address |
| Keep events for | 30 days |

## Hooks

Proposed names and arguments. They become public contracts at the first release.

| Filter | Arguments | Purpose |
|---|---|---|
| `acttrip_is_user_exempt` | `bool $is_exempt, int $user_id, string $event_type` | Never suspend this user automatically |
| `acttrip_alarms` | `array $alarms` | Add, change or remove alarms |
| `acttrip_suspension_seconds` | `int $seconds, int $user_id, string $event_type` | Change the length, for example for repeat offenders |
| `acttrip_is_request_allowed` | `bool $is_allowed, int $user_id` | Let a suspended user make a particular request |
| `acttrip_alert_recipients` | `array $recipients, int $user_id` | Change who is emailed |
| `acttrip_integrations` | `array $integrations` | Register an integration |

| Action | Arguments |
|---|---|
| `acttrip_alarm_tripped` | `int $user_id, string $event_type, int $event_count` |
| `acttrip_user_suspended` | `int $user_id, int $expires_at, string $reason` |
| `acttrip_user_unsuspended` | `int $user_id` |

```php
// Never suspend anyone automatically.
add_filter( 'acttrip_is_user_exempt', '__return_true' );
```

## Exemptions

- Users who can `manage_options` are never suspended automatically
- Nobody can suspend themselves
- Exemption stops automatic suspension only. An administrator can still suspend an exempt user by hand

## Tools for administrators

Sites may have tens of thousands of users, so nothing may load them all.

- **Users screen:** a filter for suspended (yes or no), a column showing the expiry, and bulk Suspend and
  Unsuspend
- **User profile:** suspend for a chosen time, unsuspend, and recent history
- **Unsuspend all:** a button with a confirmation step
- **There is no "suspend all".** It would be maintenance mode under another name, and one misclick would
  lock out every member

An expired suspension must count as "not suspended" in the filter, even if its meta hasn't been removed.
For "no", exclude the few suspended IDs instead of joining on a missing meta key.

| WP-CLI command | Purpose |
|---|---|
| `wp acttrip list` | Suspended users |
| `wp acttrip suspend <user> [--hours=<hours>]` | Suspend a user |
| `wp acttrip unsuspend <user>` / `--all` | End one suspension, or all of them |
| `wp acttrip history [<user>]` | Past alarms and suspensions |
| `wp acttrip scan [--days=<days>]` | Test the alarms against LearnDash's past completions, and list who would have tripped them |

`scan` lets an operator check the threshold before switching to enforce. It reads completion times, not
submission times, so it is a guide only. LearnDash's activity table can hold tens of millions of rows:
query by `activity_completed`, which is indexed, and check the plan with `EXPLAIN`.

## Limits

- A script that submits one quiz at a time won't trip the default alarm
- Requests already past the check when the alarm trips will finish
- The default thresholds are public, so someone could stay just under them. Sites can change theirs

## Not in version 1

- A limit on simultaneous requests per user. Add it if log-only mode shows that loading quizzes, not just
  submitting them, overloads a site
- Longer suspensions for repeat offenders (possible with a filter)
- BuddyPress and WooCommerce integrations
- Multisite
