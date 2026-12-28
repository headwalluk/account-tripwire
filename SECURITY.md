# Security policy

## Reporting a vulnerability

**Please don't report a vulnerability in a public GitHub issue.**

Use GitHub's private form: [Report a vulnerability](https://github.com/headwalluk/account-tripwire/security/advisories/new).
If you can't use GitHub, email `webmaster@headwall-hosting.com`.

Please include:

- the version you tested, and the WordPress and PHP versions
- a small script or set of steps that reproduces the problem, and what happened when you ran it
- what an attacker could do with it, and what they'd need first (logged out, a customer, an editor)
- anything you haven't confirmed

Reports prepared with AI tools are welcome if you've run the reproduction yourself.

## What counts

Account Tripwire decides who can use a site, and records user IDs and IP addresses, so these are the reports we're
most interested in:

- a suspended user reaching pages, wp-admin, the REST API, `admin-ajax.php` or XML-RPC
- anyone getting another user suspended, for example from another website
- someone who isn't an administrator suspending or unsuspending users, or changing settings
- a suspended user's page being cached and shown to other people, or the other way round
- stored events or IP addresses being shown to people who shouldn't see them

Staying just under an alarm's limit isn't a vulnerability: the default limits are public, and site owners can change them. Please open an
[ordinary issue](https://github.com/headwalluk/account-tripwire/issues) for those.

## What happens next

We'll try to reproduce the problem and tell you what we find. If it's confirmed, we'll release a
fix, then publish a GitHub security advisory. Please keep the details private until then. We'll
credit you in the advisory and the changelog unless you'd rather we didn't.

We decide case by case whether to request a CVE. There's no bug bounty.

## Supported versions

Fixes go into a new release of the latest version. Older versions aren't patched, so please check
that the problem is still there in the latest release.
