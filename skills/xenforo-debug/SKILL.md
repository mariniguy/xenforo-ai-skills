---
name: xenforo-debug
description: >-
  Diagnose a broken XenForo 2.x add-on or forum. Use when someone reports a
  XenForo problem: "Oops! We ran into some problems", HTTP 500 on an add-on
  page, "Table 'xf_…' doesn't exist" (MySQL error 1146), an install stuck
  partway or showing "pending action", an upgrade that didn't run, a
  template modification or script that never shows up, alerts or
  notifications not arriving, background jobs that seem stuck, wrong counts
  or badges, slow pages, a connected account test failing ("Unable to
  retrieve provider key"), empty icons, or missing moderator menus. Finds
  the cause before changing code.
license: MIT
metadata:
  version: 2.0.0
  targets: XenForo 2.3.x
---

# XenForo debugging

You're diagnosing a problem on a XenForo 2.x forum. **Prove the cause before
you change code.** Most failed fixes in practice came from guessing.

## Reference root

The full reference sits next to the `xenforo-addon-dev` skill: the directory
containing `xenforo.md`. With a plugin install it's `${CLAUDE_PLUGIN_ROOT}`.
With the install script it's `../xenforo-addon-dev/` relative to this file.
In the source repo it's the repo root.

**Read `playbooks/03-debugging-symptoms.md` first.** It holds the symptom →
cause → confirm → fix table this skill is built on.

## Procedure

1. **Get the real error text.** Ask for the entry in Admin CP → Logs → Server
   error log, with file and line. A browser "HTTP ERROR 500" page or the
   generic "Oops!" page has no detail. If the Admin CP is unreachable, suggest
   setting `$config['debug'] = true;` in `src/config.php` briefly, and
   reverting it afterwards.
2. **Establish what's installed and how:**
   - XenForo version, add-on version in the Admin CP vs `addon.json` in the files;
   - whether the install reached 100%;
   - zip through the Admin CP or files over FTP, and whether **Upgrade** was clicked;
   - the live style, and whether its templates are customised.
3. **Match the symptom** in the playbook table. List two or three candidate
   causes.
4. **Confirm with evidence:**
   - reproduce against a local install of the **same** XenForo version;
   - grep the real core source for the methods, templates and fields involved;
   - if you can't see the server, write **one read-only SQL query** whose
     result separates the candidates, and tell the admin what each result
     means before they run it.
5. **Fix the cause, not the symptom.** Then follow the
   `xenforo-release-check` skill: bump the version, re-verify, rebuild the zip.
6. **Explain in one or two sentences why it broke**, and what the admin must
   do (upload over the old version, click Upgrade, rebuild caches, purge the
   CDN).

## Fast pattern matches

| They say | Check first |
|---|---|
| "Only `/my-page/` gives a 500" | Class load fatal: parent method visibility or signature (`preDispatch` is public, so use `preDispatchController`), or tables missing after a partial install |
| "Table doesn't exist" | Same-version reinstall or skipped upgrade → bump the version and add a create-if-missing repair step |
| "Can't delete users / log in" after installing an add-on | The add-on's hook in a core flow throws. Wrap it, log it, let core continue |
| "Feature isn't there" | Template modification status in Admin CP → Appearance → Template modifications. Customised theme template. Page source while logged out. CDN cache |
| "Script never runs" | JS file missing from the zip (`build.json`). Ad blocker matching "beacon". Console errors |
| "Some people didn't get the alert" | Dedupe against core watch/quote/mention alerts. Recipient can't view the content (non-valid accounts have guest permissions). No `xf:run-jobs` cron. Push not enabled |
| "Count says 1, list is empty" | Stale cached counter, or orphans of deleted content |
| "Page is slow" | Error log flooded by templates reading fields or relations that don't exist in 2.3. Per-row permission lookups |
| "Unable to retrieve provider key" | Provider profile call failing and hidden. Built-in Microsoft uses retired Live endpoints → see `playbooks/10` |
| "My listener never fires" | Event name doesn't exist (`template_hook`, `service_setup`), hint in the wrong form (`public:thread_view`, not `thread_view`), or the callback class/method is missing: XenForo skips it silently |
| "Class not found" with a garbled name | Class name in a double-quoted string (`"\XF\..."` makes `\X` an escape). Use single quotes or `::class` |
| "Icons are blank boxes" | Icon not in the 2.3 sprite (dynamic name). Reference it literally |
| "Admins lost Reports / Approval queue links" | Those need a moderator record (`is_moderator`) |

## Rules

- Never suggest uninstalling to "fix" an add-on. Uninstall drops its tables.
- Never ask for passwords, API secrets or database dumps. Read-only queries
  and log excerpts are enough.
- Don't hide uncertainty. Say "most likely cause, not confirmed" when that's
  what it is, and give the query that would confirm it.
- If the same bug exists in a sibling add-on (shared helper names, shared
  cache keys), say so and fix both.
