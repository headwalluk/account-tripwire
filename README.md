# Account Tripwire

[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-7.2+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](LICENSE)

Account Tripwire is a WordPress plugin that suspends a user account for a set time when it behaves like a
script, for example by submitting several quizzes within a few seconds. It works like `fail2ban`, but for
logged-in users: alarms watch for patterns of activity, and tripping one suspends the account.

It is for site owners whose members can overload a site by automating it. A suspended user can log in, but
sees only a page saying when the suspension ends. Suspensions end by themselves, and an administrator can
end one early.

**Status:** in development. Alarms work for LearnDash quizzes and WordPress comments. Alarms and suspensions can be managed in wp-admin.

## Documentation

- [Design](docs/design.md): an early draft, to be rewritten before the first release
- [Changelog](CHANGELOG.md)
- [Security policy](SECURITY.md): how to report a vulnerability

## Licence

GPL v2 or later. See [LICENSE](LICENSE).
