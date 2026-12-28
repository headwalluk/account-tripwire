# WP-CLI

Run `wp help acttrip <command>` for the full help on any command. Times are in the site's time zone. Wherever a command takes a user, you can give their ID, login or email address.

| Command | Purpose |
|---|---|
| [`wp acttrip mode`](#mode) | Show or set the plugin's mode |
| [`wp acttrip list`](#list) | List the users who are suspended now |
| [`wp acttrip suspend`](#suspend) | Suspend a user |
| [`wp acttrip unsuspend`](#unsuspend) | End one suspension, or all of them |
| [`wp acttrip history`](#history) | Show past and current suspensions |
| [`wp acttrip alarms`](#alarms) | List the alarms |
| [`wp acttrip reset-alarms`](#reset-alarms) | Replace every alarm with the defaults |
| [`wp acttrip scan`](#scan) | Try the alarms on past activity |

A command that fails exits with a non-zero status, so scripts can check it.

## mode

```bash
wp acttrip mode                  # show the current mode
wp acttrip mode log_only         # suspend, log_only or off
wp acttrip mode off --dry-run    # say what would change
```

See [Settings](settings.md#mode) for what each mode does.

## list

```bash
wp acttrip list
wp acttrip list --format=ids --limit=1000
```

- `--limit=<limit>`: most users to list. The default is 100
- `--format=<format>`: `table`, `csv`, `json`, `ids` or `count`

`--limit` applies to `--format=count` too, so raise it if you have more than 100 suspended users.

## suspend

```bash
wp acttrip suspend jsmith --hours=48 --reason="Sharing their login"
```

- `--hours=<hours>`: from 1 to 8760. The default is 24
- `--reason=<reason>`: a note for administrators. The user doesn't see it
- `--dry-run`: say what would happen, without doing it

If the user is already suspended, this can make the suspension longer but never shorter. Unlike wp-admin, WP-CLI doesn't know who you are, so it will let you suspend your own account.

## unsuspend

```bash
wp acttrip unsuspend jsmith --mistake
wp acttrip unsuspend --all --dry-run
wp acttrip unsuspend --all
```

- `--all`: end every suspension
- `--mistake`: record that they should never have been suspended, so it doesn't count towards the Repeat offender alarm
- `--dry-run`: say what would happen, without doing it

## history

```bash
wp acttrip history
wp acttrip history jsmith --limit=10 --format=json
```

- `--limit=<limit>`: most suspensions to show, newest first. The default is 50
- `--format=<format>`: `table`, `csv`, `json` or `count`

The `source` column holds the ID of the alarm, or `manual`.

## alarms

```bash
wp acttrip alarms
```

- `--format=<format>`: `table`, `csv` or `json`

This includes alarms that are added or changed by custom code, which the settings page doesn't show. To change an alarm, use the settings page.

## reset-alarms

```bash
wp acttrip reset-alarms --dry-run
wp acttrip reset-alarms
wp acttrip reset-alarms --yes
```

- `--dry-run`: show whether each alarm would be added, changed, deleted or kept, without doing it
- `--yes`: don't ask for confirmation, for use in scripts

This can't be undone. To keep a copy of your alarms first, run `wp option get acttrip_alarms --format=json > alarms.json`. See [Alarms](alarms.md#resetting-to-the-defaults).

## scan

```bash
wp acttrip scan --days=7
wp acttrip scan --users --format=csv
```

- `--days=<days>`: how far to look back, from 1 to 3650. The default is 30
- `--users`: list the users who would have been suspended, in place of the alarms
- `--format=<format>`: `table`, `csv` or `json`

It reads quizzes completed in LearnDash and suspends nobody. If no active plugin has past activity it can read, it stops with an error. See [Alarms](alarms.md#trying-alarms-on-past-activity) for how to use the result.

The `refused` column is the number of further quizzes each suspension would have turned away.
