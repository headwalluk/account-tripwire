# Settings

Go to **Settings → Account Tripwire**. Only users with the `manage_options` capability, normally administrators, can see or change anything here.

This page covers the **Settings** tab. See also [Alarms](alarms.md) and [Suspensions](suspensions.md).

## Mode

| Mode | Records activity | Suspends automatically | Enforces suspensions |
|---|---|---|---|
| Detect and suspend (default) | Yes | Yes | Yes |
| Log only | Yes | No | Yes, including any already in force and those you make by hand |
| Off | No | No | No |

In **Log only**, the history shows who would have been suspended and until when, with the status "log only".

**Off** lets suspended users back in straight away. Their suspensions aren't deleted, so any that haven't expired apply again if you switch the plugin back on. While it is off, administrators see a reminder on every admin screen.

Each alarm also has its own mode. The plugin's mode takes priority: in Log only, no alarm suspends anyone.

## Suspension page

The page suspended users see instead of the site. It is an ordinary WordPress page, so you can build it with any editor or page builder. It must be published, and can't be password-protected.

Two shortcodes fill in the details:

| Shortcode | Shows |
|---|---|
| `[acttrip_suspended_until]` | When the suspension ends, in your site's time zone and formats |
| `[acttrip_logout_link]` | A link to log out |

Both show nothing to anyone who isn't suspended, so you can preview the page safely.

Suggested wording:

> **Your account is temporarily suspended**
>
> We detected unusual activity on your account, so it is suspended until [acttrip_suspended_until].
>
> If you think this is a mistake, please email help@example.com.
>
> [acttrip_logout_link]

Give an email address or phone number, not a link to your contact page: a suspended user can't open other pages while logged in. Forms on the suspension page won't work for them either, because sending one is refused.

Leave the page out of your menus. Anyone can open it, but it makes no sense to people who aren't suspended.

## Send alerts to

Email addresses, separated by commas. **Blank means no alerts**, which is the default.

An alert is sent when an alarm suspends someone, or when a log-only alarm trips. At most one is sent each hour for the whole site, however many people are suspended, so a sudden flood of suspensions can't become a flood of email. Each alert says how many users are suspended at that moment, and links to the full list.

Suspending someone by hand never sends an alert. The suspended user is never emailed.

## Keep events for

How many days to keep the record of what users did, from 1 to 365. The default is 30. If an alarm looks further back than this, events are kept for as long as that alarm needs. See [Privacy](how-it-works.md#privacy).

## AI agents

Lets an AI agent ask about suspensions and activity. It is read-only, and on by default. Only an agent that signs in as an administrator can use it. Answers include usernames and IP addresses. Untick it to switch it off. See [AI agents](ai-agents.md).

## Uninstalling

Tick this if you want everything deleted (settings, alarms, events and the suspension history) when you delete the plugin. Otherwise it is kept, in case you install the plugin again.
