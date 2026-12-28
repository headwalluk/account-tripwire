# Changelog

All notable changes to Account Tripwire will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-28

The first release. Account Tripwire suspends a user account for a set time when it behaves like a script.

**It starts working as soon as it is activated.** To watch first without suspending anyone, run `wp option update acttrip_mode log_only` before you activate it.

### Added

- Alarms. Each one counts one kind of activity within a set time, and suspends the user, or only logs it, when the limit is reached. You can add, edit, disable and delete them, and reset them all to the defaults.
- LearnDash: four alarms for submitted quizzes. When one trips, that submission is refused before LearnDash processes it.
- WordPress comments: an alarm that only logs by default.
- Repeat offenders: a second automatic suspension within 30 days lasts five days.
- Suspended users can log in, but see only a page saying when the suspension ends. The rest of the site is refused, including wp-admin, the REST API and XML-RPC. Administrators are never suspended automatically.
- Suspending, unsuspending and the history of suspensions, in the settings, on the Users screen, on each user's edit screen and with WP-CLI.
- `wp acttrip scan`, which tries the alarms on past LearnDash activity without suspending anyone.
- Email alerts, at most one an hour. They are off until you enter an address.
- Read-only abilities, so that an AI agent signed in as an administrator can answer questions about suspensions. They are on by default, and can be switched off in the settings.
- Support for WordPress's personal data export and erase tools.
- Filters and actions for developers, to report other activity and add alarms.
- British English translation files.

## 0.1.0 to 0.7.1: development releases

Not published.
