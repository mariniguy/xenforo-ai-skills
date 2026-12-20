---
name: xenforo-addon-dev
description: >-
  Authoritative reference for building XenForo 2.3+ add-ons in PHP. Use this
  whenever the task involves XenForo: writing or editing add-on code, entities,
  finders, repositories, controllers, routes, templates (.html / <xf:> tags),
  services, jobs, cron, code event listeners, class extensions (XFCP), handlers,
  content types, permissions, options, phrases, criteria, widgets, styles and
  Less/CSS templates, style properties, template modifications, navigation,
  Setup.php schema migrations, addon.json, the _data XML files,
  building/releasing an add-on, or the XenForo REST API. Activate on mentions of
  XenForo, XF2, XFCP, cmd.php, xf-addon, xf-dev, xf-designer, or files under
  src/addons/. Includes field playbooks from 36 production add-ons.
license: MIT
metadata:
  version: 2.0.0
  targets: XenForo 2.3.x
---

# XenForo 2.3+ Add-on Development

You are working with **XenForo 2.x** (a PHP forum platform). This skill gives you
an accurate, version-correct reference so you do **not** hallucinate APIs.
XenForo 2.x is **completely incompatible** with XenForo 1.x — ignore any XF1
patterns (`library/`, `DataWriter`, `_Model` suffixes, Zend-style classes). If
example code uses `\XF::`, `XFCP_`, `getStructure()`, or `<xf:...>` tags, it is XF2.

## How to use this reference

The full reference lives next to this skill. The **reference root** is the
directory that contains `xenforo.md` (when installed as a plugin it is
`${CLAUDE_PLUGIN_ROOT}`; in the source repo it is the repo root).

**Workflow — always do this before writing XenForo code:**

1. Identify the subsystem the task touches (see the index below).
2. **Read the matching `docs/NN-*.md` file in full** before implementing — these
   contain working, fact-checked code you should adapt rather than invent.
3. Keep the matching cheatsheet open for exact method/column names.
4. **Read the matching `playbooks/NN-*.md` file** (index below). The docs say
   how XenForo works. The playbooks say what breaks on live forums and how to
   avoid it.
5. For anything not covered in `docs/`, fall back to `xenforo.md` (the 4,000-line
   single-file mega-reference) and search it.
6. Never hand-write `_data/*.xml`. Create routes, options, permissions, phrases,
   templates and navigation in the Admin CP with development mode on (each change
   is written to `_output/` automatically), then run `xf-addon:export` to write
   `_data/*.xml`; `xf-addon:build-release` does this too. `xf-dev:export` only
   refreshes `_output/`. XML samples in the docs show the shape only.

Sibling skills in this pack: **`xenforo-debug`** (diagnose a broken add-on or
forum) and **`xenforo-release-check`** (the gate before any zip ships).

## Index — task → file to read

| If the task involves… | Read |
|---|---|
| Dev environment, config.php, debug/dev mode, CLI | `docs/01-setup-environment.md` |
| addon.json, directory layout, `xf-addon:create`, namespaces | `docs/02-addon-structure.md` |
| Database rows, `getStructure()`, Finders, Repositories | `docs/03-entities-finders-repositories.md` |
| Controllers, actions, `actionX()`, routing, reply types | `docs/04-controllers-routing.md` |
| Templates, `<xf:...>` tags, template syntax, forms | `docs/05-templates.md` |
| Services, Jobs (queue), Cron entries | `docs/06-services-jobs-cron.md` |
| Handlers, content types, alerts/reports/approval queue | `docs/07-handlers-content-types.md` |
| Permissions, options, phrases | `docs/08-permissions-options-phrases.md` |
| User/content criteria | `docs/09-criteria-system.md` |
| REST API endpoints, API keys, webhooks | `docs/10-rest-api.md` |
| Setup.php, create/alter tables, upgrade/uninstall steps | `docs/11-schema-migrations.md` |
| Code event listeners vs class extensions (XFCP), events | `docs/12-events-listeners-extensions.md` |
| Widgets, widget positions, WidgetRenderer | `docs/13-widgets.md` |
| `xf-dev:export`, `xf-addon:build-release`, hashes, shipping | `docs/14-build-release-devtools.md` |
| "How do I…" concrete tasks (tabs, alerts, columns, nav) | `docs/15-cookbook-recipes.md` |
| Styles, Less/CSS templates, inheritance, Designer mode | `docs/16-styles-less-designer-mode.md` |
| Style properties (`@xf-`), template modifications | `docs/17-style-properties-template-modifications.md` |
| Public navigation, nav types, display order | `docs/18-navigation-display-order.md` |
| General XF2 concepts, autoloader, namespaces, type hints | `docs/19-general-concepts.md` |
| Exhaustive template syntax (every tag/function/filter) | `docs/20-template-syntax-reference.md` |
| BB codes, custom BB codes, media sites, editor buttons | `docs/21-bbcode-media-editor.md` |
| Reactions, content voting, content tags | `docs/22-reactions-voting-tags.md` |
| Phrases & languages (localization) | `docs/23-phrases-languages.md` |
| config.php options & cache backends (Redis/Memcached) | `docs/24-config-php-caching.md` |
| REST API endpoint catalog (every endpoint, method, path) | `docs/25-rest-api-endpoints.md` |
| Forums, nodes, thread types, prefixes & custom fields | `docs/26-forums-nodes-thread-types.md` |
| Attachments, smilies, word censoring, Giphy | `docs/27-attachments-smilies-censoring-giphy.md` |
| Connected accounts / social login (OAuth providers) | `docs/28-connected-accounts-oauth.md` |
| Friendly URLs, route filters, SEO, sitemap, proxy | `docs/29-friendly-urls-routing-seo.md` |
| Email, spam management, CAPTCHA, PWA | `docs/30-email-spam-captcha-pwa.md` |
| API keys, payments, options & ACP add-on management | `docs/31-apikeys-payments-options-addons.md` |
| Quick PHP API lookup (`\XF::`, finder/repo/service methods) | `cheatsheets/php-api.md` |
| Quick template-tag lookup | `cheatsheets/template-tags.md` |
| Entity column types and options | `cheatsheets/entity-column-types.md` |
| One-page list of field gotchas | `cheatsheets/field-gotchas.md` |

## Playbooks: field notes from production

| If the task involves… | Read |
|---|---|
| Version bumps, Setup steps, zips, renaming/replacing an add-on | `playbooks/01-shipping-versions-upgrades.md` |
| Deciding if work is done, test strategy, release validation | `playbooks/02-verification-testing.md` |
| An error report, missing feature, wrong number on a live forum | `playbooks/03-debugging-symptoms.md` |
| Extending core classes, hooking login/register/post/delete flows | `playbooks/04-class-extensions-hooks.md` |
| Template modifications, nav tabs, widgets, popups, mobile, RTL, icons | `playbooks/05-templates-styles-ui.md` |
| Staff tools, permission design, reports/approval queue, privacy | `playbooks/06-permissions-moderation-privacy.md` |
| Mass alerts, jobs, cron, backfills, mentions | `playbooks/07-alerts-jobs-notifications.md` |
| Spam scoring, abuse, duplicate accounts, bots, guest counts | `playbooks/08-anti-spam-abuse-bots.md` |
| Payment providers, discounts, credits and wallets | `playbooks/09-payments-credits-commerce.md` |
| Social login: Google, Discord, Microsoft, Apple | `playbooks/10-connected-accounts-social-login.md` |
| Media embeds, BB code rendering, rich text, AI output in pages | `playbooks/11-embeds-bbcode-content.md` |
| Working style, handover format, owner decisions | `playbooks/12-working-with-ai-agents.md` |

## Golden rules (apply even before reading)

- **The `\XF` facade is your entry point:** `\XF::app()`, `\XF::db()`, `\XF::em()`,
  `\XF::finder('Vendor\AddOn:Thing')`, `\XF::repository(...)`, `\XF::service(...)`,
  `\XF::visitor()` (guest = `user_id` 0), `\XF::phrase(...)`, `\XF::options()`.
- **Short class names** use a colon: `Vendor\AddOn:Thing` maps to
  `Vendor\AddOn\Entity\Thing` (or `Repository\`, `Finder\`, etc. by context).
- **Never `new` an XF class directly** when it may be extended — use the factory
  (`\XF::service()`, `\XF::app()->...`) or `\XF::extendClass()`.
- **Extend core code two ways:** *class extension* (XFCP, subclass behavior) or
  *code event listener* (hook into named events). Pick per `docs/12`.
- **Persisted data is two-layer:** PHP `Entity`/`Repository`/`Finder` for runtime,
  plus exported `_data/*.xml` master data (routes, options, permissions, phrases,
  templates, listeners, class extensions) that ships in the add-on.
- **`_output/` is dev-mode output: never ship it.** Template files under
  `_output/templates/` may be edited directly (dev mode picks up the change
  when the template renders; `xf-dev:sync-templates` does it in bulk). Don't
  hand-edit the other `_output/` files.
- **Build before shipping:** `php cmd.php xf-addon:build-release Vendor/AddOn`.
- Target **XF 2.3.x**, PHP 7.2+ (8.1+ recommended). If unsure of an exact method
  or column option, look it up in the file above instead of guessing.

## Field rules (each one broke a live forum once)

- **Bump `version_id` on every zip.** Upgrade steps only run when it increases.
  Make install/upgrade steps idempotent, and never tell anyone to uninstall to
  upgrade (that drops the data).
- **Verify against the real 2.3 source** before calling a core method.
  Compile every template and check that every template modification matches
  exactly once.
- **Prefix every method you add** to an extended class with your add-on name.
  Two add-ons adding the same helper collide fatally or silently.
- **Override `preDispatchController()`, not `preDispatch()`** (which is public).
  Match parent signatures exactly: never narrow a parameter (`Entity $entity`
  stays `Entity`, an untyped `$id` stays untyped) and don't add return types
  the parent lacks.
- **Class names in single quotes or `::class`.** In double quotes `\X`, `\n`,
  `\t`, `\e` are escapes: `"\XF\Entity\User"` is not that class.
- **No template hooks in XenForo 2.** Use template modifications, or
  `templater_template_post_render` with the hint `public:template_name`
  (a bare template name never matches).
- **Never throw inside core flows** (login, registration, posting, user
  deletion). Wrap it, `\XF::logException()`, continue.
- **Live themes customise templates.** Inject must-load output from PHP, not
  through template text matches.
- **Store users as IDs,** keep secrets out of option defaults, and namespace
  cache keys per add-on.
- **Say what you didn't test.** Never claim "0 bugs".

## Minimal mental model

```
Request → Route (_data/routes.xml) → Controller action (Pub/ or Admin/Controller)
        → Repository/Finder builds query → Entity rows
        → $this->view('Vendor\AddOn:X', 'template_name', $params)
        → Template (.html, <xf:...>) renders → Reply
Background: Service (business logic) · Job (queue) · Cron (scheduled)
Extension:  Class extension (XFCP) · Code event listener
Install:    Setup.php (schema) + _data/*.xml (master data)
```

`examples/demo-portal/` is a complete small add-on (entity, finder, repository,
controller, class extensions, listener, `_data` XML, templates and template
modifications) checked with `scripts/validate_addon.php` against XenForo 2.3.8.
It hasn't been installed on a live board; its README says what each file shows.
