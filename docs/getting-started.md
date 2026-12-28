# Getting started

## Requirements

- WordPress 7.2 or later
- PHP 8.2 or later
- LearnDash is optional. The plugin is tested with LearnDash 5.2.2.1 and 5.3.3.3

Multisite networks aren't supported.

## Install

**The plugin starts working as soon as it is activated**, and will suspend anyone who trips an alarm. To watch first without suspending anyone, set the mode before you activate it, as shown below.

1. Download `account-tripwire.zip` from the [latest release](https://github.com/headwalluk/account-tripwire/releases/latest)
2. In wp-admin, go to **Plugins → Add New Plugin → Upload Plugin**, choose the zip and click **Install Now**
3. If you want to watch first, run this with WP-CLI:

   ```bash
   wp option update acttrip_mode log_only
   ```

4. Click **Activate**

Activity from before the plugin was activated is never counted, so installing it can't suspend anyone for something they did earlier.

## What to do first

1. **Look at the alarms** in **Settings → Account Tripwire → Alarms**. The defaults are a starting point, and your members may work faster or slower than most. See [Alarms](alarms.md)
2. **If you use LearnDash, try the alarms on past activity:**

   ```bash
   wp acttrip scan --users
   ```

   This lists the people who would have been suspended in the last 30 days. It changes nothing. If you recognise genuine members in the list, raise the limits
3. **Make a suspension page** that tells people how to contact you. Until you do, suspended users see a plain built-in message. See [Settings](settings.md#suspension-page)
4. **Decide whether you want alerts by email.** They are off until you enter an address

Administrators are never suspended automatically, so you can't lock yourself out by testing. To see what a suspended user sees, suspend a test account from its edit screen and log in as that user in a private window.

## Updates

New versions appear on the Plugins and Updates screens, like any other plugin's. They come from this plugin's GitHub releases. Updating never changes your settings, or any alarm you have edited, added or deleted. It can add new default alarms, and improve those you haven't edited. See [Alarms](alarms.md#updates).

## Uninstall

Deactivating the plugin lifts every suspension until you activate it again, and keeps all data.

Deleting the plugin also keeps its data, unless you first tick **Delete all plugin data when the plugin is deleted** in the settings.
