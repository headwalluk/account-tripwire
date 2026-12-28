# CLAUDE.md

Repository: public
Follows the headwall-wp-plugin skill. Load it before working on this plugin; this file holds
only what is specific to Account Tripwire.

## Project Overview

- **Namespace:** `Account_Tripwire` · **Text domain:** `account-tripwire` · **Prefixes:** `acttrip_`, `ACTTRIP_`
- **PHP / WordPress floor:** 8.2 / 7.2
- **Translations:** `en_GB` only for now. More languages are planned for about 1.3.0, once the alarms have proved themselves
- **Background:** `dev-notes/00-handoff.md`, if it exists
- **Project tracking:** HISP Projects, project 57. Use the `hisp-projects` skill, and read the bundle
  at the start of a session. Its `10-requirements` page is the specification
- **Design:** `docs/developers/design.md` gives the reasons behind the code. Update it, and the operator pages in `docs/`, with any
  change in behaviour. The default alarms' numbers are repeated only in `docs/alarms.md`

## Key files

- `includes/class-plugin.php`: wires every hook, owns the shared instances
- `includes/class-request-guard.php`: refuses suspended users' requests. High impact
- `includes/class-alarm-monitor.php`: records events, checks alarms, suspends. High impact
- `includes/class-events.php`: the events table; `includes/class-alarm.php`: one alarm
- `includes/interface-integration.php`: what an integration provides. Integrations attach their own hooks in
  `register_hooks()`, an exception to the rule that `class-plugin.php` wires them all, so that other plugins
  can add one
- `includes/class-learndash-integration.php`: checks the same nonce as LearnDash, at priority 5, before its
  handler at 10 does the slow work. Never commit any LearnDash code
- `includes/class-alarm-simulation.php`: the alarm rules in memory, for `wp acttrip scan`. When the rules in
  `class-alarm-monitor.php` change, change it too
- `includes/class-users-screen.php`: Users screen and user edit screen. Bulk actions run on `load-users.php`,
  because WordPress drops the nonce before `handle_bulk_actions-users`. The profile fields belong to a separate
  form through their `form` attribute, so that Enter in a profile field never presses our button
- `includes/class-alarms-tab.php`, `includes/class-suspensions-tab.php`: settings page tabs
- `includes/class-alerts.php`: off unless addresses are set. One email an hour at most, claimed atomically in
  `acttrip_last_alert_at`
- `includes/class-suspensions.php`: the suspensions table; `Suspension` is one row
- `includes/class-suspension-page.php`: the operator's page, its shortcodes and the built-in message
- `includes/class-settings.php`: validated settings, the settings page and the "off" notice
- `includes/class-cli-commands.php`: `wp acttrip`
- `includes/class-abilities.php`: read-only abilities for AI agents, on by default. Names and fields are public contracts
- `includes/class-github-updater.php`: copied from Quick 2FA. Never edit it here

## Data storage

- Options `acttrip_*`: settings, plus `acttrip_version`. Activation never overwrites a stored option, so a
  site can set `acttrip_mode` before activating the plugin
- Table `acttrip_suspensions`: every suspension. The unique `active_key` column marks a user's current one,
  which is what makes creating it atomic. It is never cached, and never copied to user meta: with a
  persistent object cache, parallel requests could keep a stale copy
- Table `acttrip_events`: one row per event, deleted daily after the retention period or the longest alarm
  window, whichever is longer
- When any suspension ends, that user's counts start again. Alarms that count `account_suspended` read the
  suspensions table instead, and keep their own count
- `acttrip_default_alarms`: the last shipped values of each default alarm, so that updates can refresh the
  unedited ones (`includes/class-default-alarms.php`). Never change a default alarm's ID. Release a new one
  as `log_only` first
- `Plugin::check_version()` runs `dbDelta` whenever the stored version differs, so bump the version with any
  schema change

## High-impact code

This plugin decides who can use a site. A mistake locks out real people, or lets suspended ones in.
Take extra care with:

- The request check that blocks suspended users
- The counting and alarm code
- The exemption check
- Anything that suspends or unsuspends in bulk

<!-- wp-translate:begin v=1.2.0 hash=f8a4969d266fc96965541a0f980266d0fcab3af2d96876820ba5c375e09c1253 -->
## Translating this plugin (wp-translate conventions)

This plugin's `.po`/`.mo` files are generated from source by
[wp-translate](https://github.com/headwalluk/wp-translate-tool), which
machine-translates strings with DeepL. Machine translation is only as good as
the strings you give it — follow these conventions when adding or editing
user-facing text.

### 1. Disambiguate short or ambiguous strings with `_x()`

DeepL handles full sentences well but guesses badly on short, context-free
labels. Give it context with `_x()` (or `esc_html_x()`, `_ex()`):

```php
// Ambiguous out of context — DeepL may read "Sent" as "late", "Folder" as "leaflet"
__( 'Sent', 'account-tripwire' );

// Disambiguated — the context is passed to the translator and to DeepL
_x( 'Sent', 'email delivery status', 'account-tripwire' );
_x( 'Folder', 'IMAP mailbox', 'account-tripwire' );
_x( 'Open', 'verb; button label', 'account-tripwire' );
```

The context (2nd argument) is never shown to users. Use it whenever a string is a
single word, a short label, or has more than one plausible meaning.

### 2. Use placeholders, never concatenation

Build dynamic text with `printf`/`sprintf` so the whole sentence translates as a
unit, and add a `translators:` comment to explain each placeholder:

```php
/* translators: %s is the user's display name */
printf( esc_html__( 'Welcome back, %s', 'account-tripwire' ), $name );
```

Never split a sentence across multiple translation calls — word order differs
between languages.

### 3. Use `_n()` for anything that can be counted

Never build a count-dependent sentence by hand, and never settle for a single
form that reads correctly only for one number. Languages differ in how many
plural forms they have — English and German have two, French treats 0 as
singular, Polish and Russian have three, Japanese has one, Arabic has six — and
`_n()` is the only way to express that.

```php
// Wrong — "1 reviews", and untranslatable into languages with other forms
printf( esc_html__( '%d reviews', 'account-tripwire' ), $count );

// Right — wp-translate fills every form the target locale needs
printf(
    esc_html( _n( '%d review', '%d reviews', $count, 'account-tripwire' ) ),
    $count
);
```

Keep the placeholder in **both** forms, even when the singular reads fine
without it (`'%d review'`, not `'One review'`) — some locales use the singular
slot for other numbers too.

For a short or ambiguous countable noun, use `_nx()` — the plural equivalent of
`_x()` — so the context reaches DeepL:

```php
// "Review" alone is ambiguous: critique? opinion? inspection?
_nx( '%d review', '%d reviews', $count, 'customer feedback on a company', 'account-tripwire' );
```

**Locales needing more than two forms will have their extra slots left empty for
a human translator.** DeepL supplies a singular and a plural; nobody can invent
Polish's third form from those, and wp-translate deliberately leaves it blank
rather than filling it with a plausible guess. Expect to see empty
`msgstr[2]` entries in `pl_PL` — that is correct behaviour, not a failure.

### 4. Acronyms and technical tokens

wp-translate keeps common acronyms (`TLS`, `API`, `SMTP`, `URL`, `ID`, `UTC`, …)
verbatim automatically. If you introduce an unusual acronym or product name that
must not be translated, keep it as its own standalone string so it is recognised,
or ask the maintainer to add it to the tool's acronym list.

### 5. Don't translate dates — let WordPress localise them

Never add month or day-of-week names (full or abbreviated) as translatable
strings. DeepL frequently mistranslates short forms like `Mon`, `Tue`, `Jan`,
`Feb` even with context hints. WordPress already ships locale-aware names — use
`$wp_locale`:

```php
global $wp_locale;
$wp_locale->get_month( $month_number );        // "January" (1-based)
$wp_locale->get_month_abbrev( $month_name );   // "Jan"
$wp_locale->get_weekday( $weekday_number );     // "Monday" (0 = Sunday)
$wp_locale->get_weekday_abbrev( $weekday_name ); // "Mon"
```

For formatted dates, prefer `wp_date()` / `date_i18n()`, which localise month and
day names automatically.

### 6. English source dialect

Write source strings in standard English. wp-translate handles English targets
locally (no DeepL): `en`/`en_US` use the source as-is, and `en_GB`/`en_AU`/… get
American spellings converted to British automatically (`color` → `colour`).

### Running wp-translate

After changing strings, regenerate translations:

```bash
wp-translate /path/to/this-plugin              # auto-detect locales from languages/
wp-translate /path/to/this-plugin en_GB,fr_FR  # explicit locales
wp-translate /path/to/this-plugin --dry-run    # preview; no API calls, no writes
```

Requires WP-CLI (`wp`) and a DeepL API key at `~/.config/deepl.env`. The tool
regenerates the `.pot` from source, translates new/changed strings for each
locale, and compiles the `.mo` files.
<!-- wp-translate:end -->
