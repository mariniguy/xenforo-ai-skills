# Demo/Portal: a complete example add-on

A small XenForo 2.3 add-on that touches most of the pieces a real one needs. It
adds a **Portal** page listing featured threads. Staff feature a thread from the
thread tools menu, and a forum can be set to feature its new threads
automatically.

> XenForo 2.3 already has its own featured content and an "Automatically feature
> threads" forum setting. This add-on keeps its own list so the example stays
> self-contained; use core featuring in a real add-on when it does what you need.

## How it was built and checked

The files were written to match XenForo's own export format and then checked
with [`scripts/validate_addon.php`](../../scripts/validate_addon.php) against
the XenForo 2.3.8 source:

- every `_data/*.xml` element and attribute is one XenForo's importers read;
- every phrase the templates, template modifications, PHP and data items need exists;
- both templates compile with XenForo's template compiler;
- each template modification matches exactly once in the 2.3.8 template, and
  the modified template still compiles;
- every class loads on top of the real core classes, so PHP itself checks the
  override signatures;
- the listener's event and callback, the route's controller, the view
  templates and the stable `version_id` all check out.

It has **not** been installed on a live board. Install it on a test forum
before you rely on any of it, and re-run the validator after you change it:

```sh
php scripts/validate_addon.php /path/to/xenforo examples/demo-portal Demo/Portal
```

## Try it

Copy this folder to `src/addons/Demo/Portal/` on a **test** forum, then:

```sh
php cmd.php xf:addon-install Demo/Portal
```

The Portal tab appears for anyone with the new "View the portal" permission
(granted at install to groups that can view nodes). Moderators who can manage
any thread get "Feature on portal" in the thread tools menu. The forum edit
form gets a "Feature new threads on the portal" checkbox.

## What each file shows

| File | Pattern |
|---|---|
| `addon.json` | `version_id` 1000070 = 1.0.0 stable; `require` for XF 2.3 and PHP 7.2 |
| `Setup.php` | Idempotent install steps (`tableExists`, `columnExists`), granting a new permission with `applyGlobalPermission()`, a clean uninstall |
| `Entity/FeaturedThread.php` | An entity with relations and a `canView()` that defers to the thread |
| `Finder/FeaturedThread.php` | A custom finder method that eager-loads the visitor's node permissions |
| `Repository/FeaturedThread.php` | Idempotent feature / unfeature |
| `Pub/Controller/Portal.php` | `preDispatchController()` with the core signature, pagination, `filterViewable()` |
| `XF/Entity/Thread.php` | Extending a core entity: a prefixed relation, `_postSave()` / `_postDelete()` so every code path keeps the list in sync |
| `XF/Pub/Controller/ThreadController.php` | A new action on a core controller: confirmation overlay on GET, change on POST |
| `XF/Admin/Controller/ForumController.php` | Saving an extra field on the forum edit form via `saveTypeData()` |
| `Listener.php` | `entity_structure` adding a column to a core entity |
| `_data/template_modifications.xml` | Anchoring on XenForo's `<!--[XF:thread_tools_menu:top]-->` marker and on a stable form row |
| `_data/navigation.xml` | A tab with a permission-based display condition |
| `_data/phrases.xml` | Where option, permission, navigation and widget titles live |

In a real project these XML files come from `php cmd.php xf-addon:export Demo/Portal`
after you create the items in the Admin CP with development mode on.
