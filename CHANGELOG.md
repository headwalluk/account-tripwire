# Changelog

All notable changes to Account Tripwire will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
