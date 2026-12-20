---
name: xenforo-release-check
description: >-
  Pre-release gate for XenForo 2.x add-ons. Use before packaging, releasing
  or handing over a XenForo add-on: "make the release zip", "bump the
  version", "build the zip I can upload", "is this ready to install",
  xf-addon:build-release, hashes.json, writing upgrade steps, or after any
  change to Setup.php, _data XML, templates, phrases or options. Verifies the
  version bump, idempotent upgrade steps, template compilation, template
  modification matches, phrases, PHP compatibility, the zip layout and an
  honest test report.
license: MIT
metadata:
  version: 2.0.0
  targets: XenForo 2.3.x
---

# XenForo release check

Run this before any XenForo add-on zip leaves your hands. Each item exists
because skipping it once broke a live forum.

## Reference root

The full reference sits next to the `xenforo-addon-dev` skill: the directory
containing `xenforo.md`. With a plugin install it's `${CLAUDE_PLUGIN_ROOT}`.
With the install script it's `../xenforo-addon-dev/` relative to this file.

Background reading: `playbooks/01-shipping-versions-upgrades.md` and
`playbooks/02-verification-testing.md`.

## 1. Version and upgrade path

- [ ] `version_id` **increased** (format `abbccde`: 1.2.3 stable = `1020370`)
      and `version_string` matches. A same-version zip never runs upgrade
      steps.
- [ ] Every schema or data change has an upgrade step named for this version
      (`upgrade{version_id}StepN`).
- [ ] Steps are **idempotent**: they check for tables and columns before
      creating them, and are safe to rerun after a partial failure.
- [ ] A repair step creates any of the add-on's tables that are missing
      (for sites that skipped an earlier upgrade).
- [ ] Changed option defaults only overwrite values still equal to the old
      default. Nav and widget placement isn't reset on upgrade.
- [ ] Uninstall removes tables, added columns, rows written into core
      tables, and pending jobs. (There's no `postUninstall()` hook.)

## 2. Static checks, against the real XenForo source

If a XenForo 2.3 install is available locally, run the bundled checker first. It
covers most of this section using XenForo's own code, and never touches the
forum's database:

```sh
php <reference root>/scripts/validate_addon.php /path/to/xenforo src/addons/Vendor/AddOn Vendor/AddOn
```

It checks `_data` XML against XenForo's importers, phrases, template compilation,
template modifications (exactly one match, still compiles), PHP lint, class
loading on top of core (override signatures), listeners, routes and `version_id`.
Report its output as it is. It doesn't cover the lowest-PHP lint, Less, or
anything that needs a database: do those below.

- [ ] PHP lint on the lowest supported PHP (7.2 for XF 2.3: no typed
      properties, arrow functions, `match`, named arguments, nullsafe or union
      types).
- [ ] Every class loads against the real XF classes. Overrides match parent
      visibility and signatures.
- [ ] Methods added to extended classes carry the add-on's prefix (no XFCP
      collisions).
- [ ] Every referenced phrase exists. Computed names use `phrase_dynamic()`.
- [ ] Every template compiles with XF's compiler. Less compiles.
- [ ] Every template modification matches **exactly once** in its target
      template for the target version, and the modified template compiles.
- [ ] `_data/*.xml` re-exported and importable. Array options have
      `sub_options`. User allow-lists use `edit_format="username"` with an
      array type.
- [ ] Routes, listeners and class extensions point at existing classes.

## 3. Behaviour

- [ ] Integration tests run real XF code for the flows the add-on touches
      (as guest, member, moderator, admin).
- [ ] Upgrade tested from the oldest version in the wild, with seeded data
      including orphans. Fresh install, uninstall and reinstall tested.
- [ ] Install and uninstall run once against real MySQL/MariaDB (SQLite won't
      catch DDL problems).
- [ ] UI checked at phone and desktop widths, with no console errors and no
      horizontal scroll.
- [ ] No live payment provider was called. Callbacks were simulated.
- [ ] Local test forum restored afterwards.

## 4. Package

- [ ] Zip layout: `upload/` mirroring the XF root, plus README.
- [ ] Assets outside `src/` listed in `build.json` and present in the zip.
- [ ] `hashes.json` regenerated from the exact files in the zip.
- [ ] No secrets anywhere: grep `_data/`, the README and the zip for keys,
      tokens and client secrets.
- [ ] No `_output/`, tests, tools or dev files in `upload/`.
- [ ] Named `Vendor-AddOn-x.y.z.zip`. Superseded zips deleted or clearly marked.

## 5. Handover message

Write it in this order:

1. **Zip path** and the install route: "Admin CP → Add-ons → Install/upgrade
   from archive, upload over the current version, click Upgrade". Never
   "uninstall first".
2. **What changed,** in plain language.
3. **What was verified and what wasn't** (for example "not run on MySQL",
   "not seen in a browser", "no PHP available here").
4. **Decisions and defaults** the owner should review.
5. Any **one-time admin steps:** rebuild caches, a cron for `xf:run-jobs`,
   options to fill in, CDN purge.

If you couldn't run a check, the release isn't blocked, but the handover must
say which checks were skipped and why.
