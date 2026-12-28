# AI agents

Account Tripwire can answer an AI agent's questions about suspensions on your site. It uses the Abilities API, which is part of WordPress.

It is **read-only**, and on by default. Only an agent that signs in as a user with the `manage_options` capability, normally an administrator, can use it. An agent can't suspend or unsuspend anyone, or change an alarm or a setting, through Account Tripwire.

## What an agent can answer

| Question | Ability |
|---|---|
| How many users are suspended now? What are the alarm limits? | `account-tripwire/get-status` |
| Who is suspended, and why? When was Sam last suspended? | `account-tripwire/list-suspensions` |
| Who is the worst offender this month, and what is their most recent IP address? | `account-tripwire/list-offenders` |
| What has Sam been doing, and from which addresses? | `account-tripwire/get-user-activity` |

## What an agent receives

**An agent usually sends what it reads to the company that runs it.** The answers include:

- user IDs, usernames and display names
- IP addresses
- what users did that alarms can count, and when
- the reasons for suspensions, including any notes you typed

Email addresses and passwords are never included. Check that your privacy policy covers this.

## Connecting an agent

Connect it to the site as an administrator. Most agents use an application password, which you can create at the bottom of the user's profile page.

**Treat that application password like the administrator's own password.** Account Tripwire only lets the agent read, but the password also gives it everything else an administrator can do through WordPress's REST API. Give the agent its own user, so that you can remove it without affecting anyone else.

## Switching it off

In **Settings → Account Tripwire**, untick **Let AI agents ask about suspensions and activity**, and save. Or with WP-CLI:

```bash
wp option update acttrip_abilities_enabled 0
```

Agents then can't see that the abilities exist. Set it to `1` to switch them on again.

## What the answers can't tell you

- **Only some activity is recorded:** what the alarms can count, such as submitted quizzes. "No events" doesn't mean that someone was inactive
- **Old events are deleted**, after 30 days by default. After that a user's IP address is unknown, though their suspensions are still listed
- **Administrators aren't recorded**
- **An IP address isn't a person.** Several people can share one, and one person can use many
- **Users choose their own display names**, and an agent reads them as text. Don't let an agent act on what it finds without checking it yourself

Developers: see [Abilities](developers/abilities.md) for every field.
