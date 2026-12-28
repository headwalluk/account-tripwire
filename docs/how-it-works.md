# How it works

1. The plugin records an **event** when a logged-in user does something it watches, such as submitting a quiz
2. It checks each **alarm** that counts that kind of event. An alarm is a number of events within a length of time, such as 3 in 10 seconds
3. If an alarm trips, the user is **suspended** for that alarm's length of time
4. Until then, almost everything they request while logged in is refused

There is only one kind of suspension. Whichever alarm trips, the user sees the same page.

## What is counted

| Activity | What counts as an event |
|---|---|
| LearnDash quiz submitted | A quiz sent to the site by a logged-in user. The submission that trips an alarm is refused before LearnDash processes it, which is where most of the work is |
| Comment attempted | Each attempt by a logged-in user to post a comment, even one that WordPress then refuses as too quick. Exact duplicates, which WordPress refuses earlier, aren't counted. Users who can moderate comments are skipped |
| Account suspended automatically | Used by the "Repeat offender" alarm. See [Alarms](alarms.md#repeat-offenders) |

Visitors who aren't logged in are never counted or blocked.

An event is counted only if the plugin can tell that the user meant to send it. Otherwise another website could make a member's browser send requests, and get them suspended.

**When a suspension ends, that user's counts start again from zero**, whether it ran out or you ended it early. Their old activity can't suspend them a second time.

## What a suspended user can reach

They stay logged in, and their password isn't changed.

| Request | What happens |
|---|---|
| The suspension page | Shown |
| Log out | Works |
| Any other page, and wp-admin | Sent to the suspension page |
| Background requests from a page (`admin-ajax.php`) | Refused with status 403 |
| REST API, including application passwords | Refused with status 403 |
| XML-RPC | Refused with an XML-RPC error |

If you haven't chosen a suspension page, or it has been unpublished or deleted, they see a built-in message with the time the suspension ends.

Scheduled tasks and WP-CLI are never blocked.

## Who is never suspended

- Administrators (users with the `manage_options` capability) are never suspended automatically, and their activity isn't recorded. Another administrator can still suspend one by hand
- Nobody can suspend themselves from wp-admin
- A developer can [exempt other users](developers/extending.md#exempt-a-role)

## Privacy

For each event, the plugin stores the user's ID, the type of activity, the time and the IP address. It uses the address of the connection to your server, so behind a proxy that hides visitors' addresses it stores the proxy's address. IP addresses are only a record: nothing is counted or blocked by address.

- Events are deleted after 30 days by default, or after the longest time any alarm needs, if that is longer
- Suspensions are kept as a history until the user is deleted or their data is erased
- Deleting a user deletes all of their records
- WordPress's tools for exporting and erasing personal data include the plugin's records. Erasing keeps a suspension that is still in force, and tells you so
- The plugin suggests a paragraph for your privacy policy, in **Settings → Privacy → Policy Guide**

Everything stays in your own database. The plugin's only connection to another service is to GitHub, to check for updates. If you connect an [AI agent](ai-agents.md) to the site as an administrator, it can read usernames and IP addresses from the plugin, and usually passes them to the company that runs it. You can switch this off in the settings.

## Limits

- **It limits people, not servers.** Many members using the site normally at the same time can still overload it
- **It doesn't know a script from a fast person.** It only counts. Someone who stays just under every limit is never suspended
- Requests already being processed when an alarm trips may still finish
- A refused request still loads WordPress. It avoids the slow work, not the whole cost
- LearnDash's quiz page doesn't explain a refused submission. The user finds out when they load another page
