# CLAUDE.md — XenForo 2.3+ add-on project

> Drop this file into the root of your XenForo add-on project. Claude Code reads
> it automatically and uses it as standing context. If you also installed the
> XenForo Skills for AI pack (https://github.com/mariniguy/xenforo-ai-skills),
> Claude pulls in the deep per-topic docs and field playbooks on demand.

## What this project is

A **XenForo 2.x** add-on (PHP). XenForo 2 is **completely incompatible** with
XenForo 1.x. Never use XF1 patterns: no `library/`, no `DataWriter`, no `_Model`
classes, no Zend. XF2 code uses the `\XF::` facade, `XFCP_` class extensions,
entity `getStructure()`, and `<xf:...>` template tags.

## Project conventions

- **Add-on ID / namespace:** `Vendor\AddOn` (edit to match `addon.json`).
- Source lives under `src/addons/Vendor/AddOn/`.
- Ship `_data/*.xml` master data; never hand-edit or ship `_output/`.
- Build releases with `php cmd.php xf-addon:build-release Vendor/AddOn`.
- Target XenForo 2.3.x, PHP 7.2+ (8.1+ recommended).

## The mental model

```
Request → Route (_data/routes.xml) → Controller action → Repository/Finder → Entity
        → $this->view('Vendor\AddOn:X', 'template', $params) → Template (<xf:...>)
Background: Service · Job (queue) · Cron
Extend core: Class extension (XFCP) OR Code event listener
Install/upgrade/uninstall: Setup.php (schema) + _data/*.xml (master data)
```

## The `\XF` facade (use everywhere)

```php
\XF::app() \XF::db() \XF::em()
\XF::finder('Vendor\AddOn:Thing')      // build a query
\XF::repository('Vendor\AddOn:Thing')  // shared read/query logic
\XF::service('Vendor\AddOn:Thing\Creator', ...args)  // business logic with side effects
\XF::visitor()      // current user entity; user_id 0 = guest
\XF::options()      // board options
\XF::phrase('key')  // translatable phrase
```

## Rules for Claude

1. Before writing code for a subsystem, **read the matching reference doc** (the
   `xenforo-addon-dev` skill indexes them). Don't guess method or column names.
2. Never hand-write `_data/*.xml`: create items in the Admin CP with development
   mode on, then run `xf-addon:export` (or `xf-addon:build-release`) to write
   `_data/`. `xf-dev:export` only refreshes `_output/`.
3. Keep entities, repositories, finders, controllers, and templates in their
   correct directories (`Entity/`, `Repository/`, `Finder/`, `Pub/Controller/`,
   `Admin/Controller/`, `templates/`).
4. When extending a core class, decide explicitly between a **class extension**
   (XFCP) and a **code event listener**, and register it in `_data/`.
5. After schema changes, update `Setup.php` with matching install **and**
   uninstall steps (and a versioned upgrade step if the add-on is already released).
6. Before shipping, follow the release check: bump `version_id`, re-export
   `_data/`, compile templates, regenerate `hashes.json`, build the zip.

## Field rules (from 36 production add-ons)

- **Every zip gets a higher `version_id`.** Upgrade steps never run for a
  same-version zip. Install/upgrade steps must be idempotent.
- **Never tell anyone to uninstall in order to upgrade.** It drops the tables.
- **Grep the real XenForo 2.3 source** before calling a core method. Don't
  work from memory.
- **Prefix methods you add to extended classes** with this add-on's name, so
  they can't collide with other add-ons extending the same class.
- **Override `preDispatchController()`, not `preDispatch()`.** Match parent
  signatures exactly, or the class fails to load.
- **Code inside core flows** (login, registration, posting, user deletion)
  must catch its own errors and let core continue.
- **Template modifications miss on customised themes.** Inject must-load
  output from PHP.
- **No secrets** in option defaults, `_data/`, the zip or the README.
- **Store users as IDs** (`edit_format="username"` with an array type).
- **Jobs need a cron** (`php cmd.php xf:run-jobs` every minute) on quiet
  forums.
- **Report what wasn't tested.**

## Handover format

Zip path, then install route ("upload over the current version, click
Upgrade"), what changed, what was and wasn't verified, decisions for the
owner, and any one-time admin steps.
