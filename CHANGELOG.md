# Changelog

All notable changes to Account Tripwire will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2026-12-28

### Added

- Suspensions, made by hand for now. A suspended user reaches only the suspension page and the log out link. Everything else is refused: pages, wp-admin, `admin-ajax.php`, the REST API and XML-RPC, however the user signed in.
- A suspension page chosen in the settings, with the shortcodes `[acttrip_suspended_until]` and `[acttrip_logout_link]`. Without one, a built-in message is shown.
- `wp acttrip list`, `suspend`, `unsuspend` and `history`.

## [0.1.0] - 2026-12-28

### Added

- Settings, a notice while the plugin is off, and `wp acttrip mode`.
