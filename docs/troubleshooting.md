# Troubleshooting

## Genuine members are being suspended

Let everyone back in and stop new suspensions, then look at the cause.

1. In **Settings → Account Tripwire**, set the mode to **Log only**
2. On the **Suspensions** tab, click **Unsuspend all** and tick the box to say they were suspended by mistake

Or with WP-CLI:

```bash
wp acttrip mode log_only
wp acttrip unsuspend --all --mistake
```

3. Look at the reasons in the history. They name the alarm and the count that tripped it
4. Raise that alarm's limit. If it counts LearnDash quizzes, check the new limit with `wp acttrip scan --users`
5. Set the mode back to **Detect and suspend**

## I am suspended and can't reach wp-admin

Only another administrator, or someone with access to the server, can have done this. Ask them to end it, or use WP-CLI:

```bash
wp acttrip unsuspend your-login
```

Without WP-CLI, rename the folder `wp-content/plugins/account-tripwire` over SFTP. That deactivates the plugin, and no suspension is enforced while it is inactive.

## Someone I expected to be suspended wasn't

- Check that the plugin's mode is **Detect and suspend**, and the alarm's own mode is **Suspend**. The comment alarm only logs by default
- Administrators are never suspended automatically. Test with an ordinary account
- Moderators aren't counted by the comment alarm
- Look at the count again. An alarm set to 3 in 10 seconds needs all three within 10 seconds
- Run `wp acttrip alarms`. It lists the alarms after any custom code has changed them. One with a value out of range is ignored, and the reason is in the PHP error log

## A suspended user can still see pages

- Check that the mode isn't **Off**
- They may have logged out. Suspension applies to the account, so they can see whatever any visitor can
- A cache may be serving the page without running WordPress. The plugin tells caches not to store anything it sends to a suspended user, but it can't stop a cache that gives stored pages to logged-in users. Set the cache to skip logged-in users, which most do by default

## Suspended users see a plain message, not my page

The page has to be published and not password-protected, and has to be chosen in the settings. If its address has anything extra on the end (such as `?preview=true`), the plain message is shown on purpose.

## The suspension page looks broken

Styles, scripts and images are normally served as files, so they still work. Anything the page loads through WordPress as the logged-in user is refused, such as a form, a live chat or a list that loads in the background. Keep the page simple.

## A form or quiz just stops for a suspended user

Background requests are refused with status 403, and it is up to the script on the page to explain that. LearnDash's quiz script doesn't. The user sees the suspension page as soon as they load another page.

## Alerts aren't arriving

- They are off until you enter an address
- At most one is sent each hour for the whole site
- Suspending someone by hand doesn't send one
- If WordPress couldn't send it, there is a line in the PHP error log

## Where errors are logged

Problems are written to the PHP error log, on lines that start `Account_Tripwire [error]:`.

If the database can't be read, the plugin logs the error and lets the request through. A fault should never lock out everyone.
