# Changelog

All notable changes to Account Tripwire will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.7.1] - 2026-12-28

### Changed

- The abilities for AI agents are on by default. To switch them off, untick **AI agents** in the settings.

### Fixed

- On a site with a persistent object cache, settings deleted by uninstalling could come back when the plugin was installed again.

## [0.7.0] - 2026-12-28

### Added

- AI agents can ask about suspensions, the worst offenders and a user's activity, through four read-only abilities in the WordPress Abilities API. Off by default: switch it on in the settings.

### Changed

- `wp acttrip history` shows the status "ended as mistake", not "ended as a mistake".

## [0.6.0] - 2026-12-28

### Added

- Updates now add new default alarms, and refresh the default alarms that you haven't edited. Alarms you have edited or deleted stay as you left them.
- "Reset all alarms to defaults" on the Alarms tab, and `wp acttrip reset-alarms`.
- The "Quiz hour" alarm: 80 LearnDash quizzes within an hour suspend a user for a day.

### Changed

- Quiz burst now trips at 5 quizzes within 10 seconds, not 3.
- Quiz marathon now trips at 300 quizzes within 12 hours, not 150, and suspends for 1 day, not 5.
- Comment burst only logs by default.

## [0.5.3] - 2026-12-28

### Added

- Documentation for site owners and developers.
- A description in the "View details" panel on the Plugins screen.

## [0.5.2] - 2026-12-28

### Fixed

- Parallel requests in one burst could count as a repeat offence, and suspend a first offender for five days.
- A request running in parallel with the one that suspended its user could still be processed.
- Events in the same second as a suspension's expiry were not counted.
- A personal data erasure that failed in the database was reported as complete.
- Unsuspending users reported success when the database refused the change.

## [0.5.1] - 2026-12-28

### Changed

- Email alerts are off unless addresses are set, and at most one is sent an hour.
- The Suspensions tab shows the whole history, 50 to a page.
- Unsuspend all, on the settings page and in WP-CLI, ends every suspension in one query. It fires the new `acttrip_all_users_unsuspended` action once, instead of `acttrip_user_unsuspended` for each user.

## [0.5.0] - 2026-12-28

### Added

- Settings page tabs: Alarms, to add, edit and delete alarms, and Suspensions, with the latest history and Unsuspend all.
- Users screen: a Suspended filter, a "Suspended until" column, and bulk actions to suspend and unsuspend.
- Each user's edit screen: suspend, unsuspend and history.
- An email to administrators when an alarm suspends a user or a log-only alarm trips, and the `acttrip_alert_recipients` filter.
- Support for WordPress's personal data export and erase tools, and suggested privacy policy text.

### Changed

- Lengths of time are shown exactly, not rounded.

## [0.4.0] - 2026-12-28

### Added

- LearnDash: submitted quizzes are counted, and three alarms are added the first time LearnDash is active. When one trips, that submission is refused before LearnDash processes it.
- `wp acttrip scan`, which tries the alarms against LearnDash's past completions without suspending anyone.
- The banner.

## [0.3.0] - 2026-12-28

### Added

- Alarms. Each counts one type of event within a time window, and suspends the user for its own length of time when the limit is reached. Each can suspend, only log, or be off.
- WordPress comments: five attempts to comment within a minute suspend a logged-in user for an hour.
- Repeat offenders: a second automatic suspension within 30 days lasts five days.
- The `acttrip_record_event` action, for custom code to report its own events, and filters to add alarms, event types and integrations.
- `wp acttrip alarms`.

## [0.2.0] - 2026-12-28

### Added

- Suspensions, made by hand for now. A suspended user reaches only the suspension page and the log out link. Everything else is refused: pages, wp-admin, `admin-ajax.php`, the REST API and XML-RPC, however the user signed in.
- A suspension page chosen in the settings, with the shortcodes `[acttrip_suspended_until]` and `[acttrip_logout_link]`. Without one, a built-in message is shown.
- `wp acttrip list`, `suspend`, `unsuspend` and `history`.

## [0.1.0] - 2026-12-28

### Added

- Settings, a notice while the plugin is off, and `wp acttrip mode`.
