# Suspensions

Suspensions end by themselves when their time is up. This page covers what you can do by hand. You need the `manage_options` capability.

Everything here can also be done with [WP-CLI](wp-cli.md).

## Seeing who is suspended

- **Users screen:** the **Suspended until** column shows when each suspension ends, and the **Suspended** link above the list shows only those users
- **Settings → Account Tripwire → Suspensions:** how many users are suspended now, and the full history for all users
- **A user's edit screen:** their current suspension and their latest ten

The history shows when each suspension started and ended, and why. "Log only" means an alarm tripped but nobody was suspended.

## Suspending someone

- **One user:** open their edit screen, go to the **Account Tripwire** section, enter a number of hours and click **Suspend**. You can add a reason, which the user never sees
- **Several users:** select them on the Users screen and choose **Suspend** from the bulk actions. This lasts 24 hours

It takes effect on the user's next request. They aren't told by email.

Suspending someone who is already suspended can make the suspension longer, never shorter. To shorten one, unsuspend them and start again.

You can't suspend yourself. There is deliberately no button to suspend everyone.

## Unsuspending

- **One user:** click **Unsuspend** on their edit screen
- **Several users:** choose **Unsuspend** from the bulk actions on the Users screen
- **Everyone:** click **Unsuspend all** on the Suspensions tab. You are asked to confirm

They can use the site straight away, and their counts start again from zero.

Tick **This was a mistake** if the user did nothing wrong. Otherwise the suspension still counts towards the [Repeat offender](alarms.md#repeat-offenders) alarm. The bulk action on the Users screen doesn't offer this, so use the edit screen or WP-CLI when it matters.
