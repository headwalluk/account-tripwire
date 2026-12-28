# Design

For developers working on Account Tripwire. It records the decisions that aren't obvious from the code, and the reasons for them. [How it works](../how-it-works.md) describes the behaviour.

## Structure

An **integration** reports events. The core stores them, checks the alarms and suspends. The core knows nothing about LearnDash, and a new integration should need no change to it.

| Part | Job |
|---|---|
| `Plugin` | Wires the hooks and owns the shared objects |
| `Alarm_Monitor` | Records an event, checks the alarms, suspends |
| `Request_Guard` | Refuses a suspended user's requests |
| `Suspensions`, `Events` | One database table each |
| `Integration` | What an integration must provide |
| `Alarm_Simulation` | The alarm rules in memory, for `wp acttrip scan`. When the rules change, change it too |

## Requests arrive in parallel

Scripts send many requests at once, so every rule here has to hold when 20 of them run side by side.

- **Store the event, then count.** A counter in user meta loses updates. With a row for each event, the later requests see them all
- **Creating a suspension is atomic.** The current one has a unique `active_key`, so only one insert succeeds. Only the request that created it announces it
- **The current suspension is always read from the table**, never from a cache or user meta. With a persistent object cache, parallel requests could keep a stale copy
- **A repeat offender alarm ignores the current suspension.** An alarm trips only when none is in force, so a current one must have come from the same burst
- **The suspension is checked again after counting.** Another request may have made one in between, which also resets the counts. A request that passes this check just before the suspension is made still finishes
- **The hourly alert is claimed with a conditional `UPDATE`**, so one request wins

## Counting

- Counts restart when a suspension ends, so that old events can't suspend someone twice. Events count again from the second a suspension expires. After an early release they count from the next second, because events from before and after the release can't be told apart within the same one
- Repeat offender alarms read the suspensions table, because the events have been reset
- A log-only alarm records when its suspension would have ended, and stays quiet until then. Otherwise it would trip on every event
- The event type list merges the registered types, those in the events table and those used by alarms. It queries the table, so it is built only for display

## Never trust an unverified event

An integration must not report an event unless the request has been verified. Otherwise another website could make a member's browser send it, and get them suspended.

- **LearnDash:** the plugin checks the nonce that LearnDash is about to check
- **Comments:** WordPress's comment form has no nonce for ordinary users, so a request whose `Origin` header is `null` or another site is skipped. Browsers always send that header with a cross-site `POST`

IP addresses come from `REMOTE_ADDR` only. A client can put anything in a forwarded header.

## Refusing requests

- **Login cookies are checked on `init`**, priority 1. That covers pages, wp-admin and `admin-ajax.php`. WordPress hasn't identified REST requests by then, so the guard recognises their URLs itself
- **Application passwords are checked on `rest_authentication_errors`**, because WordPress accepts them only once it knows the request is for an API. XML-RPC is checked after its own login
- **It doesn't rely on `wp_login` or `authenticate`** for browsers. Some single sign-on plugins set the login cookie directly
- **API requests get a `403`, not a redirect.** A script would follow the redirect, and make the site build a full page each time
- **The suspension page is allowed only as a plain `GET` of its own URL.** A `POST` or an extra query parameter could show another page, or run another plugin's action. `check_template()` then confirms that WordPress really is showing that page
- **Nothing redirects from the suspension page's own URL**, so a redirect can't loop
- **A database error lets the request through**, and is logged. A fault shouldn't lock out a whole site

## LearnDash

- The hook is `wp_ajax_wp_pro_quiz_completed_quiz` at priority 5. LearnDash's handler, at 10, does the slow work and ends the request
- `learndash_quiz_completed` is no use for counting. It fires after the slow work, and also when an essay is graded or an administrator edits a user
- `scan` reads completions from LearnDash's activity table, which can hold tens of millions of rows. It reads a day at a time by `activity_completed`, which is indexed

## WordPress comments

The hook is `check_comment_flood` at priority 5, ahead of WordPress's own check. The form, the REST API and XML-RPC all reach it. It counts attempts, because WordPress refuses a second comment within 15 seconds, so a burst never publishes more than one.

## Administration

- A site may have tens of thousands of users, and all of them may be suspended at once. Nothing loads them all, and Unsuspend all is a single query
- Bulk actions on the Users screen run on `load-users.php`, because WordPress drops the nonce before `handle_bulk_actions-users`
- The fields on a user's edit screen belong to a separate form, through their `form` attribute. Inside WordPress's form, pressing Enter in any profile field would press our button
- There is no "suspend all". One wrong click would lock out every member

## Abilities

- They are on by default. The `manage_options` capability is what protects them, and an agent signed in with it can already read far more through the REST API. The setting is for sites that don't want IP addresses passed to an agent's provider
- They only read. Suspending or unsuspending through an agent would need its own setting and more thought about mistakes
- A failed query returns an error. Counting it as zero would have an agent report that nobody is suspended
- `scan` isn't included, because it can take too long for a web request

## Default alarms

The `acttrip_default_alarms` option records the last shipped values of each default alarm a site has been given. On each request they are compared with the shipped ones, and anything new is applied:

| Recorded | Stored | Result |
|---|---|---|
| No | No | New: added |
| Yes | Matches the record | Not edited: gets the new values, and keeps its name |
| Yes | Differs | Edited: left alone |
| Yes | No | Deleted: stays deleted |

Names aren't compared, because they are stored in whichever language was in use at the time.

**Release a new default alarm in `log_only` first.** It reaches existing sites, and an update shouldn't start suspending people for something new without evidence from real use. A later release can change it to `suspend`, which reaches every site that hasn't edited it.

Resetting replaces the record as well as the alarms, so that deleted defaults come back.

## Not included

- BuddyPress and WooCommerce integrations
- Multisite
- Blocking by IP address, which is better done before WordPress loads
- A limit on simultaneous requests
