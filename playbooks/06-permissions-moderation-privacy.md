# 06 · Permissions, moderation tools and privacy

> Lessons from building moderator panels, a limited admin panel for
> sub-admins, report and approval-queue tooling, and features restricted to
> named accounts.

## Designing permissions

- **Every action checks its own permission,** not just the page. "Can open
  the panel" must not imply "can ban".
- **Granting defaults at install:** copying an existing permission ("everyone
  who can view IPs gets panel access") is convenient, but it carries over
  every odd grant on the site. If a VIP group was once given "View IP
  addresses", that group now has your staff tool. Say this in the install
  notes, or check `is_staff` / moderator status as well.
- **Dangerous permissions default to nobody.** Ban, email lookup and anything
  that exposes private data start unassigned. Admins opt in.
- **Admin permissions for sensitive admin pages.** A page listing private
  messages gets its own admin permission. Super admins have every admin
  permission automatically. Other admins need it granted, and holding
  "Manage users" must not be enough.
- **Store users as IDs.** Allow-lists in options should use
  `edit_format="username"` with an array data type, which saves user IDs
  ([01](01-shipping-versions-upgrades.md)). Resolve a default account by
  username **once at install** and store its ID, so the add-on works on the
  live site where that account has a different ID than on your dev board.
- **A hard staff lock** (moderator or admin only, whatever the permissions
  say) is a small extra check worth offering for tools that expose IPs and
  emails.

## How core decides who sees what

These are core behaviours that custom moderation tools kept running into:

- **Non-valid accounts use guest permissions.** A user in any state other
  than `valid` (awaiting email confirmation, awaiting approval, rejected)
  gets the guest permission combination. "Holding" an account by setting it
  to `moderated` therefore freezes it as a guest until it's approved.
- **The moderator menus need a moderator record.** The staff bar's Reports
  and Approval queue links, and the Moderator menu, show only when
  `is_moderator` is set. Admins who were never added as moderators don't see
  them.
- **Report visibility depends on the content type.** Reports about a *member*
  are visible only to moderators who can both warn and edit basic profiles.
  Tools that file member reports must expect some moderators not to see them.
- **Core's report email expects a member as the reporter.** Reports filed by
  the system (user ID 0) appear in the counts but don't trigger the
  moderator email. Core already skips user 0 when alerting reporters.
- **Warnings attach to posts, profile posts, profile post comments and
  users.** There's no warning handler for direct messages, so a "warn" action
  on a reported DM has to warn the member directly.
- **Direct messages can't be held for approval.** There's no moderation
  state on conversation messages. An anti-spam check on DMs can only allow
  or refuse the send.
- **Email addresses** should only be shown to staff with the bypass user
  privacy permission, and IPs only to those who can view IPs. That's what
  the core approval queue does, so match it.

## Building a moderator panel

What we learned rebuilding one panel through about a dozen releases:

- **List the actual items, not just a count.** A dashboard that shows "3 open
  reports" and links away is the first thing moderators complain about.
- **Use core's own actions** for approve, reject, resolve, warn and spam
  clean, so the outcome is identical to the core queue. Read how the core
  queue calls them in your XF version, because they need inputs (reasons,
  notify flags) the core UI supplies.
- **Keep moderators in one place.** Open warn, spam clean, IP lists and full
  report content in overlays inside the panel, rather than bouncing out to
  core pages.
- **Give the panel its own permissions** for handling reports and the
  approval queue, if you want it to work independently of core's moderator
  permissions. Then core pages keep working exactly as stock, and taking
  core permissions away doesn't break the panel. Core only sends its
  "new report" alerts to staff with core report permissions, so tell people.
- **Fewer, clearer decisions.** For possible duplicate accounts, the version
  moderators actually used shows the accounts side by side, with one plain
  sentence ("A logged in on the same browser as B, and B is banned") and
  three buttons: same person (ban), not a problem (close), not sure (claim).
- **Route detections into core reports** rather than a separate queue. One
  queue, one count, the claim/resolve flow moderators already know. Report
  each pair once, and file it on the account that isn't banned.
- **Performance:** batch permission checks. Per-forum permission lookups in a
  loop made a reports page unusably slow.
- **No "nuke" buttons by default.** Owners asked for bulk spam-clean and
  "resolve all" buttons to be removed again. Destructive bulk actions stay in
  core, for administrators.
- **Remove emoji from buttons.** Owners consistently asked for plain labels.

## Limited admin panels (sub-admins)

- Dangerous changes go to an **approval queue** that only the owner can
  accept. Owner-only tools should look up the owner by stored user ID.
- **Protected accounts** (owner, super admins, admins, moderators, other
  sub-admins) can't be edited by sub-admins, and neither can their content.
  Their emails and change values are hidden.
- Some areas (options, permissions, forum structure, user groups) are simply
  **never available**, not queued. Say so on a rules page.
- Handle double clicks and stale requests (the item changed since the request
  was made), refuse self-approval, and withdraw pending requests when a
  sub-admin is removed.
- Ban-list additions must refuse entries that would hit staff, including any
  IP staff used recently and the requester's own current IP.

## Privacy by default

- **Protected members:** an option listing members who are hidden from
  moderator tooling. Their pages return not found, they never appear as
  linked accounts, and nothing about their devices or logins is recorded.
  Administrators still see reports about them, so nothing is lost.
- **Limit the look-back window** on IPs, devices and logins (30 days was
  enough for moderators), and delete older rows in a cron job.
- **Log decisions, not content.** A log entry for a blocked leak says "SQL
  dump, 5 lines", plus the trigger, content type and user. It never stores
  the leaked text.
- **Rate-limit bulk exposure.** A staff account opening dozens of different
  IP pages in a few minutes looks like scraping. Count distinct pages across
  every controller, lock the account at the limit, and let only a named
  approver unlock it. The approver must be exempt, or nobody can approve.
- **Country data** depends on infrastructure. A CDN country header only
  exists behind that CDN, so leave the column empty when it's absent instead
  of failing.

## Features restricted to named accounts

1. Check access on **every** route: pages, AJAX, purchase routes, assets that
   reveal data.
2. Return **not found** to everyone else, identical to a route that doesn't
   exist.
3. Hide the nav entry, store items and anything in public pages that names
   the feature.
4. Probe it as a guest, a member, a moderator and an admin, sending a valid
   CSRF token too. One leak was found only because an image path contained
   the feature's name.
