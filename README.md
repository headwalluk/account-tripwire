# Account Tripwire

[![Version](https://img.shields.io/github/v/release/headwalluk/account-tripwire?label=version&color=blue)](https://github.com/headwalluk/account-tripwire/releases/latest)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-7.2+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](LICENSE)

Account Tripwire is a WordPress plugin that suspends a user account for a set time when it behaves like a script, for example by submitting several quizzes within a few seconds. It works like `fail2ban`, but for logged-in users: alarms watch for patterns of activity, and tripping one suspends the account.

It is for site owners whose members can overload a site by automating it. A suspended user can log in, but sees only a page saying when the suspension ends. Suspensions end by themselves, and an administrator can end one early.

It watches LearnDash quizzes and WordPress comments, and a developer can add other activity. It is not made or endorsed by the LearnDash team.

## Documentation

### Site owners

- [Getting started](docs/getting-started.md): requirements, installing, and what to do first
- [How it works](docs/how-it-works.md): what is counted, what a suspended user can reach, privacy and limits
- [Settings](docs/settings.md): every setting, and how to make a suspension page
- [Alarms](docs/alarms.md): the default alarms, how to choose limits, and how to try them on past activity
- [Suspensions](docs/suspensions.md): suspending and unsuspending people, and the history
- [WP-CLI](docs/wp-cli.md): every command
- [AI agents](docs/ai-agents.md): letting an agent answer questions about suspensions, read-only
- [Troubleshooting](docs/troubleshooting.md): common problems, and how to let everyone back in

### Developers

- [Hooks and filters](docs/developers/hooks-and-filters.md): everything that other code can rely on
- [Abilities](docs/developers/abilities.md): the four read-only abilities, with their inputs and outputs
- [Extending Account Tripwire](docs/developers/extending.md): recipes, from exempting a role to watching another plugin
- [Design](docs/developers/design.md): how the plugin is built, and why
- [Changelog](CHANGELOG.md): what changed in each release
- [Security policy](SECURITY.md): how to report a vulnerability

## Licence

GPL v2 or later. See [LICENSE](LICENSE).
