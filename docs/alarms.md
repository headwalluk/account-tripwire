# Alarms

An alarm counts one kind of activity by one user. When the count is reached within the time, the alarm trips and the user is suspended.

Manage them in **Settings → Account Tripwire → Alarms**.

## The default alarms

| Alarm | Trips at | Suspends for |
|---|---|---|
| Quiz burst | 3 quizzes submitted within 10 seconds | 1 day |
| Quiz run | 25 quizzes submitted within 10 minutes | 1 day |
| Quiz marathon | 150 quizzes submitted within 12 hours | 5 days |
| Comment burst | 5 attempts to comment within 1 minute | 1 hour |
| Repeat offender | 2 automatic suspensions within 30 days | 5 days |

The quiz alarms are added the first time LearnDash is active. The defaults are added once only: if you change, switch off or delete one, updates never put it back.

## Fields

- **Name:** shown to administrators, in the history and in alerts. Suspended users never see it
- **Activity to count:** what the alarm watches. "(not registered)" means nothing active on the site describes that activity any more, usually because a plugin has been deactivated
- **Trip when the count reaches:** the alarm trips *on* this number. To allow one and stop the second, enter 2
- **Within:** the time in which the count must be reached
- **Suspend for:** from one minute to a year
- **Mode:** Detect and suspend, Log only or Off. Log only is a good way to try a new alarm: the history shows who it would have suspended

One kind of activity can have several alarms. If several trip together, the longest suspension applies.

## Choosing limits

- **Set limits that only a script would reach.** Think about your shortest quiz and your fastest member, then leave plenty of room. An alarm that never suspends a genuine member is worth more than one that catches every script
- **Use several alarms for different patterns.** A short one catches scripts that send many requests at once. A longer one catches those that send them one after another
- **Your limits can be guessed.** The defaults are public. If someone is staying just under them, change yours

## Trying alarms on past activity

If you use LearnDash, `wp acttrip scan` runs your alarms over the quizzes people have already completed. It suspends nobody.

```bash
wp acttrip scan --days=30
wp acttrip scan --days=30 --users
```

The first shows what each alarm would have done on its own, even one that is switched off or in Log only. The second lists the people who would have been suspended by the alarms that are set to suspend.

It is a guide only. LearnDash records completed quizzes, so submissions that failed or were refused don't appear.

## Repeat offenders

The "Repeat offender" alarm counts automatic suspensions. By default, someone's second within 30 days lasts 5 days in place of the usual length.

These don't count towards it:

- suspensions made by hand
- suspensions you ended with "This was a mistake" ticked
- alarms that only logged

Once it has tripped, its count starts again. The user's next offence gets the usual length.

## Deleting or switching off

Deleting an alarm, or setting it to Off, doesn't end the suspensions it has already made. To end them, see [Suspensions](suspensions.md#unsuspending).
