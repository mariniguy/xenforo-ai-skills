# 03 · Debugging by symptom

> What the admin reports, what it usually means, and how to prove it before
> you change code. Built from real support threads on live 2.3 forums.

## First moves, every time

1. **Get the real error.** "Oops! We ran into some problems" and a browser
   "HTTP ERROR 500" page say nothing. The detail is in **Admin CP → Logs →
   Server error log**. If the Admin CP itself is down, set
   `$config['debug'] = true;` in `src/config.php` for a moment so the error
   prints on the page, then turn it off again, because it shows internals to
   visitors.
2. **Ask what was installed and how.** Did the Add-ons page reach 100%? Was
   the zip uploaded through the Admin CP, or were files copied over FTP? Was
   **Upgrade** clicked?
3. **Reproduce on the same XenForo version** before guessing. A local copy of
   the live site's version settles most arguments.
4. **When you can't see the server, write one read-only SQL query** whose
   result tells your hypotheses apart, and ask the admin to paste the row.
   That beats five rounds of "try this".

## Symptom → cause table

| Symptom | Usual cause | Confirm | Fix |
|---|---|---|---|
| One add-on page returns 500, the rest of the site works | PHP fatal error when the controller loads, often a **visibility or signature mismatch** with the parent. Overriding public `preDispatch()` as `protected` is the classic one | Error log names the class. Load the class in CLI | Use the protected hook `preDispatchController()`, and match parent signatures exactly |
| One add-on page returns 500 right after install | Install stopped partway, so the tables don't exist | Add-ons page shows the add-on incomplete or pending. Error 1146 in the log | Continue/retry the install (steps must be idempotent). Don't uninstall |
| `[1146] Table 'xf_…' doesn't exist` | Upgrade step never ran: zip rebuilt at the same version, files uploaded without clicking Upgrade, or an earlier upgrade was skipped | Compare installed version with `addon.json` | Bump the version and add a "create if missing" repair step |
| **Core** actions fail (deleting a user, logging in, registering) with your add-on's table in the trace | Your hook inside a core flow hit a missing table and threw | Stack trace starts in your extension | Never let add-on side work block core flows. Wrap it, log it, carry on ([04](04-class-extensions-hooks.md)) |
| Feature exists in the zip but never shows up | **Template modification didn't match.** The style has a customised copy of the template, the target text differs in this version, or the target template doesn't exist | Admin CP → Appearance → Template modifications shows the status and log per modification. View page source while logged out | Match smaller, stabler anchors. For must-load scripts, inject from PHP instead of template text ([05](05-templates-styles-ui.md)) |
| Script tag present but nothing happens | JS file missing from the zip, blocked by an ad blocker, or a JS error | Network tab for the `.js` file. Console for errors | Add the folder to `build.json`. Avoid URL words blockers match ([08](08-anti-spam-abuse-bots.md)) |
| Works on the default style, broken on the live theme | The theme doesn't render a container you rely on (side navigation, a widget position), or overrides a template you modify | Switch styles and compare | Render your own layout inside your page template. Test on the live theme |
| Page very slow, error log filling with near-identical entries | A template reading an **entity field or relation that doesn't exist** in this version. Templates log the error and return null instead of failing, once per row, on every page load | Error log shows "unknown getter/relation"-style entries | Use the 2.3 field names. Watch the error log while rendering every page |
| Page slow with no errors | Permission checks or relations fetched per row (N+1) | Query count in debug mode | Batch-load permissions and relations with the finder |
| Counter says "1" but the list is empty | Cached count gone stale, or it counts rows whose content was deleted elsewhere | Compare cached and live counts | Count live (or rebuild on change), close orphans, and clear the cache in the upgrade |
| "Nobody got the alert" / "some people didn't get it" | See [07](07-alerts-jobs-notifications.md#why-didnt-x-get-the-alert): dedupe against core alerts, recipient can't view the content, jobs not running, push not subscribed | Query `xf_user_alert` for that user and content, and `xf_job` for pending jobs | Depends on the cause |
| Connected account test: "Unable to retrieve provider key" | The provider's profile request failed and XenForo hides the real error. Built-in Microsoft still calls retired Live endpoints | Run the provider test. Capture the raw HTTP response | Replace the provider's service and data classes via class extension ([10](10-connected-accounts-social-login.md)) |
| Icon renders as an empty box | The icon isn't in 2.3's sprite. XF builds the sprite from icon usage it can detect, so names built dynamically are missed | Inspect the `<svg>`: empty or missing `<use>` target | Reference the icon literally in a template or style property, then rebuild |
| A code event listener never runs | The event name doesn't exist (`template_hook`, `service_setup`, `app_pub_start` are not events), the hint is in the wrong form (`thread_view` instead of `public:thread_view`, or not the entity's class), or the callback class/method isn't found. XenForo checks `is_callable()` and **skips missing callbacks silently**, so a typo or a file left out of the zip gives no error | Compare the listener with the ACP code event list, and load the callback class in CLI | Fix the name, hint or file. Ship every listener class in the zip |
| "Class not found" with a strange name, or a generated PHP file with odd characters | A class name in a double-quoted string: `"\XF\..."` makes `\X` a hex escape, `"\Vendor\news"` makes `\n` a newline | `bin2hex()` the string, or look at the file in a hex viewer | Single quotes, `::class`, or the short `'XF:User'` form ([04](04-class-extensions-hooks.md)) |
| Upgrade refused or the add-on won't install over itself | Same or lower `version_id` | Compare versions | Bump and rebuild |
| Admins lost the Reports / Approval queue links | Those links (and the Moderator menu) show only for accounts with a **moderator record** (`is_moderator`). Admins without one never saw them | Check whether the admin is listed under Moderators | Add them as moderators, or flag admins as moderators for the request in memory only (never persist it) |

## Read-only diagnostic queries

Write queries that separate the causes in one round trip. Use core tables
and placeholders the admin fills in.

```sql
-- Is a background job still queued?
SELECT unique_key, execute_class, trigger_date FROM xf_job
WHERE unique_key LIKE 'vendorAddOn%';

-- Did this member get an alert for this content, and which kind?
SELECT content_type, action, event_date FROM xf_user_alert
WHERE alerted_user_id = 123 AND content_id = 456;

-- Raw online guests, as core counts them (last 15 minutes, non-robots)
SELECT COUNT(*) FROM xf_session_activity
WHERE user_id = 0 AND robot_key = '' AND view_date > UNIX_TIMESTAMP() - 900;
```

Tell the admin what each possible result means *before* they run it. Then
their reply tells you which fix to make.

## Things that look like bugs but aren't

- **Background work "not happening" on a quiet forum.** Jobs run when someone
  loads a page, or when a server cron runs `php cmd.php xf:run-jobs`. See
  [07](07-alerts-jobs-notifications.md).
- **Test passes in the Admin CP, real sign-in fails.** Provider test pages
  only show some fields. Built-in Microsoft's test has no email row, for
  example. Finish with one real sign-up in a private window.
- **"It shows 0" right after install** for anything that counts from install
  time onward (view history, verified visitors, sources of new sign-ups).
  Say so up front.
- **A page cache or CDN** serving yesterday's HTML. Purge it before you
  debug a template change.
