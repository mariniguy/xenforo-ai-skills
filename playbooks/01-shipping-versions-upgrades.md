# 01 · Shipping, versions and upgrades

> Field notes from building and maintaining 36 production XenForo 2.3 add-ons.
> Most "it broke after I installed it" reports traced back to something on
> this page.

## The version number drives everything

XenForo decides what to run by comparing `version_id` in `addon.json` with
the version recorded in the database. Nothing else counts.

- **Upgrade steps only run when `version_id` goes up.** If you rebuild a zip
  with a new table but keep the same version, a site that already installed
  that version skips the step. The new code then queries a table that was
  never created, and the admin sees `MySQL statement prepare error [1146]:
  Table 'xf_vendor_thing' doesn't exist`.
- **Bump the version on every zip that leaves your machine,** even for a
  one-line fix. A zip at the same version is not offered as an upgrade, so
  the admin has no clean way to apply it.
- **The format is `abbccde`:** `a.b.c` is the version, `d` is the stability
  (1 alpha, 3 beta, 5 RC, 7 stable, 9 patch level) and `e` is a build number.
  For example, 1.2.3 stable is `1020370`. Keep `version_string` in step with it.
- **Name upgrade steps after the version that introduces them**
  (`upgrade1020370Step1`) so they run once, in order, on every site whatever
  version it starts from.

## "Files uploaded" is not "add-on upgraded"

Admins often upload new files over FTP and never click **Upgrade** in the
Admin CP. The new PHP then runs against the old schema and options.

- Write upgrade steps so that the new code is safe before they run. That
  matters most in code that hooks into core flows such as login,
  registration, user deletion and posting (see [04](04-class-extensions-hooks.md)).
- When a support report says a table is missing, the first question is: "Did
  the Add-ons page show an Upgrade button, and did you click it?"

## Make every install and upgrade step idempotent

Installs fail partway: timeouts, a bad option definition, a missing PHP
extension. The admin then sees the add-on stuck (for example "10%" or a
"pending action" warning) and retries.

- Check before you create: test for the table or column first, so running a
  step twice is harmless.
- Ship a **repair step** in later versions that creates any of the add-on's
  tables that are missing. Sites that skipped an earlier upgrade heal on the
  next one.
- A failed install leaves the add-on half-registered. The Add-ons page then
  offers to continue, retry or uninstall it. Tell admins to continue or retry
  first. Uninstall runs your uninstall steps and drops your data.

## Never tell anyone to uninstall in order to upgrade

Uninstall steps drop the add-on's tables. "Uninstall the old one, then
install the new one" deletes every user's data. Always ship upgrades as
"upload the new zip over the old one and click Upgrade".

## Option definitions that break installs

- **Array options need `sub_options`.** An option with `data_type="array"`
  checks every key of its value against its sub-options list. With no list
  (or no `*` wildcard), import fails and the install stops halfway. List-type
  options such as forum pickers or multi-selects are the usual culprits.
- **Store users by ID, not by name.** An option with
  `edit_format="username"` and an integer or array data type converts the
  typed names to user IDs on save, so renamed members stay on the list. With
  a string data type it stores the raw name, which breaks on rename.
- **Never ship secrets as option defaults.** A default value is written into
  `_data/options.xml` and so into every release zip. API keys, client secrets
  and payment credentials belong in options the admin fills in, in payment
  profiles, or in `config.php`.

## Respect what the admin changed

Upgrades should not undo an admin's choices.

- **Option defaults:** when you change a default in a new version, update a
  site's stored value only if it still equals the old default. If they
  customised it, keep theirs.
- **Placement** (a nav tab after another tab, a widget under another widget):
  compute it at install time from the display orders already on the site,
  instead of hardcoding a number. If you must move something in an upgrade,
  do it once, in that version's step. Later upgrades must leave it where the
  admin put it.
- **Making room:** if you have to shift neighbouring entries to slot in,
  keep their relative order. Uninstall doesn't need to move them back.

## Setup class hooks you actually have

`XF\AddOn\AbstractSetup` provides `install`, `upgrade`, `uninstall`,
`checkRequirements`, `postInstall`, `postUpgrade`, `postRebuild` and
`onActiveChange`. **There is no `postUninstall`.** Put cleanup in an uninstall
step.

When the add-on is uninstalled, XenForo removes its master data itself:
phrases, templates, options, routes, navigation, permissions, cron entries,
listeners and class extensions. Your uninstall steps handle the rest: your
tables, columns you added to core tables, rows you wrote into core tables
(alerts, user field values, widget instances you created) and files outside
the add-on folder.

## Renaming an add-on ID

XenForo cannot rename an add-on in place. The ID is the folder path and the
key of all its master data.

The pattern that worked:

1. Ship the new ID as a new add-on with a **takeover** path in its install
   step. It detects the old add-on, moves its tables, options and data across,
   then removes the old add-on's record so XenForo doesn't list both.
2. Tell admins to install the new zip **without uninstalling the old one
   first**. Uninstalling first destroys the data you wanted to migrate.
3. Delete the old add-on's folders from disk, or the Add-ons page shows it as
   installable again, and installing it would clash.
4. Two add-ons cannot claim the same route prefix, so you can't run old and
   new side by side to compare them.
5. Customised copies of the old templates and phrases don't carry over,
   because they live under the old names.

## Replacing an old add-on that used the same ID

If a rebuilt add-on reuses an older add-on's ID, XenForo treats the install
as an upgrade from that old version.

- Write real upgrade steps for that jump. Don't refuse the upgrade.
- Undo the old add-on's side effects through core services (for example,
  remove timed user group changes with the user group change service), not
  with raw deletes.
- Recount anything derived from rows you delete, such as unread alert counts.
- **Rename old tables instead of dropping them** (`xf_vendor_old_*`), and
  document the one SQL line to drop them later.
- Expect orphans: rows that point at deleted users or content. One orphaned
  row that throws an exception stops the whole upgrade, so look up related
  rows defensively.

## The release zip

- **Layout:** an `upload/` folder that mirrors the XenForo root
  (`upload/src/addons/Vendor/AddOn/…`, `upload/js/vendor/addon/…`,
  `upload/styles/…`), plus an optional README. This is what
  `xf-addon:build-release` produces and what "Install/upgrade from archive"
  expects.
- **`hashes.json`** inside the add-on folder lists every shipped file's hash.
  XenForo's file health check compares files against it. If you build zips
  any other way, regenerate it, or every changed file shows up as "unexpected
  contents".
- **Assets outside `src/`** (JS, images, fonts) must be listed in `build.json`
  so the build copies them. A missing folder only shows up as a 404 on the
  live site.
- **Asset paths are public.** Folder names under `js/` and `styles/` appear
  in page source. Don't name them after a feature you are keeping hidden.
- **`_data/` is generated.** Re-export after changing anything in the Admin
  CP in development mode. A hand-edited `templates.xml` drifts from the real
  templates. Never ship `_output/`.
- **Keep one zip per version** named `Vendor-AddOn-x.y.z.zip`, and delete
  superseded zips. Someone will upload the wrong one otherwise.

## Release checklist

- [ ] `version_id` and `version_string` bumped
- [ ] An upgrade step exists for every schema or data change, and is idempotent
- [ ] A repair step re-creates any missing tables
- [ ] `_data/` re-exported, `hashes.json` regenerated, zip built from the same files you tested
- [ ] Tested: fresh install, upgrade from every version in the wild, uninstall leaves nothing, reinstall
- [ ] No secrets in `_data/` or the zip
- [ ] README says "upload over the old version and click Upgrade", never "uninstall first"

See also [02 · Verification and testing](02-verification-testing.md) and the
`xenforo-release-check` skill.
