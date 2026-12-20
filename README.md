<div align="center">

# XenForo Skills for AI

**Teach Claude (or any coding agent) to build XenForo 2.3 add-ons that install cleanly, upgrade safely and survive real forums.**

[![XenForo 2.3](https://img.shields.io/badge/XenForo-2.3.x-1d4f91)](https://xenforo.com/docs/dev/)
[![PHP 7.2+](https://img.shields.io/badge/PHP-7.2%2B-777bb4)](#version-targeting)
[![Claude Code plugin](https://img.shields.io/badge/Claude_Code-plugin-d97757)](#quick-start)
[![Skills](https://img.shields.io/badge/skills-3-2ea44f)](#the-three-skills)
[![License: MIT](https://img.shields.io/badge/license-MIT-lightgrey)](LICENSE)

[Quick start](#quick-start) · [Skills](#the-three-skills) · [Playbooks](#playbooks-what-breaks-in-production) · [Reference](#reference-docs) · [Other agents](#other-install-options)

</div>

---

AI models write XenForo code badly in two ways. They invent APIs, often
mixing in XenForo 1.x patterns (`DataWriter`, `library/`, `_Model`). And
even when the code is right, they don't know what breaks once it reaches a
live forum: an upgrade step that never runs, a template modification that
misses on a custom theme, two add-ons whose helpers collide, a social login
that lets anyone register with someone else's email.

This repository fixes both. It packages a **version-correct XenForo 2.3
reference** and **field playbooks from 36 production add-ons** as three
skills that Claude loads only when a task needs them.

## What's inside

| | |
|---|---|
| **3 skills** | `xenforo-addon-dev` (build), `xenforo-debug` (diagnose), `xenforo-release-check` (ship) |
| **12 playbooks** | What goes wrong in production and what to do instead, from 36 live add-ons and well over a hundred releases |
| **31 reference docs** | Topic-by-topic deep dives based on the official developer documentation, about 13,000 lines |
| **`xenforo.md`** | The whole reference in one 4,000-line file, for agents that prefer a single context file |
| **4 cheatsheets** | PHP API, template tags, entity column types, and a one-page list of field gotchas |
| **Example add-on** | The complete Demo/Portal tutorial add-on: entity → repository → controller → template → `_data` |
| **`CLAUDE.md` template** | Drop-in standing context for any XenForo add-on project |

## Quick start

In Claude Code:

```text
/plugin marketplace add mariniguy/xenforo-ai-skills
/plugin install xenforo-skills@xenforo-ai-skills
```

Then just ask:

```text
Build a XenForo 2.3 add-on that adds a "Hot today" sidebar widget listing the
five most active threads of the last 24 hours. Make a release zip I can
upload.
```

```text
After installing my add-on, deleting a user fails with "Table
'xf_vendor_log' doesn't exist". Find out why.
```

```text
Bump the version and build the release zip.
```

Claude picks the right skill, reads the matching docs and playbooks, and
works from facts instead of guesses.

> **Upgrading from `xenforo-addon-ai-reference`?** The repo was renamed
> (GitHub redirects the old URL), and the marketplace and plugin names
> changed. Remove the old one and add the new one:
>
> ```text
> /plugin uninstall xenforo-addon-dev@xenforo-addon-ai-reference
> /plugin marketplace remove xenforo-addon-ai-reference
> /plugin marketplace add mariniguy/xenforo-ai-skills
> /plugin install xenforo-skills@xenforo-ai-skills
> ```

## The three skills

| Skill | Use it for | Triggers on |
|---|---|---|
| [`xenforo-addon-dev`](skills/xenforo-addon-dev/SKILL.md) | Writing and changing add-on code | XenForo, XF2, XFCP, `cmd.php`, `addon.json`, `_data/`, `src/addons/`, entities, templates, Setup.php… |
| [`xenforo-debug`](skills/xenforo-debug/SKILL.md) | Finding the cause of a problem before touching code | "Oops! We ran into some problems", HTTP 500, error 1146, stuck installs, missing features, alerts not arriving, provider key errors |
| [`xenforo-release-check`](skills/xenforo-release-check/SKILL.md) | The gate before any zip ships | "make the release zip", "bump the version", Setup.php or `_data` changes |

Each skill indexes **task → file**, so Claude reads one or two focused
documents instead of loading 20,000 lines up front.

## Playbooks: what breaks in production

The `docs/` explain how XenForo works. The [playbooks](playbooks/) explain
what goes wrong when you ship. Every rule traces back to a real bug,
support thread or owner request, and core behaviours were checked against
the XenForo 2.3.8 source.

| # | Playbook | Examples of what you'll learn |
|---|---|---|
| 01 | [Shipping, versions and upgrades](playbooks/01-shipping-versions-upgrades.md) | Why a same-version zip leaves tables missing; idempotent and repair steps; renaming an add-on ID without losing data |
| 02 | [Verification and testing](playbooks/02-verification-testing.md) | A static release gate; integration tests on real XF code; what SQLite can't tell you |
| 03 | [Debugging by symptom](playbooks/03-debugging-symptoms.md) | Symptom → cause → confirm → fix for the errors admins actually report |
| 04 | [Class extensions and hooks](playbooks/04-class-extensions-hooks.md) | How two add-ons' helpers collide through XFCP; keeping core flows safe from your bugs |
| 05 | [Templates, styles and UI](playbooks/05-templates-styles-ui.md) | Why template modifications miss on live themes; nav placement; 2.3 icon sprites; popups that really show once |
| 06 | [Permissions, moderation and privacy](playbooks/06-permissions-moderation-privacy.md) | Core visibility rules that custom staff tools trip over; hidden features; privacy defaults |
| 07 | [Alerts, jobs and notifications](playbooks/07-alerts-jobs-notifications.md) | Alerting a whole forum safely; "why didn't X get the alert?"; jobs that wait for a page view |
| 08 | [Anti-spam, abuse and bots](playbooks/08-anti-spam-abuse-bots.md) | Scoring instead of rate limits; Unicode tricks; counting real guests despite scrapers |
| 09 | [Payments, credits and commerce](playbooks/09-payments-credits-commerce.md) | The payment callback pipeline; discounts; a wallet ledger that can't double-spend |
| 10 | [Connected accounts and social login](playbooks/10-connected-accounts-social-login.md) | The verified-email rule; a Discord provider; why built-in Microsoft login fails |
| 11 | [Embeds, BB codes and content](playbooks/11-embeds-bbcode-content.md) | Embeds that don't depend on server fetches; rendering AI output safely |
| 12 | [Working with AI agents](playbooks/12-working-with-ai-agents.md) | How to brief an agent, and what a good handover looks like |

Short on time? Read the [one-page field gotchas](cheatsheets/field-gotchas.md).

## Reference docs

<details>
<summary><strong>All 31 reference docs</strong> (click to expand)</summary>

| Topic | Doc |
|---|---|
| Dev environment, config.php, debug/dev mode, CLI | [01-setup-environment](docs/01-setup-environment.md) |
| addon.json, directory layout, namespaces | [02-addon-structure](docs/02-addon-structure.md) |
| Entities, finders, repositories | [03-entities-finders-repositories](docs/03-entities-finders-repositories.md) |
| Controllers, routing, reply types | [04-controllers-routing](docs/04-controllers-routing.md) |
| Templates, `<xf:>` tags, forms | [05-templates](docs/05-templates.md) |
| Services, jobs, cron | [06-services-jobs-cron](docs/06-services-jobs-cron.md) |
| Handlers, content types, alerts/reports/approval | [07-handlers-content-types](docs/07-handlers-content-types.md) |
| Permissions, options, phrases | [08-permissions-options-phrases](docs/08-permissions-options-phrases.md) |
| User and content criteria | [09-criteria-system](docs/09-criteria-system.md) |
| REST API and webhooks | [10-rest-api](docs/10-rest-api.md) |
| Setup.php schema and migrations | [11-schema-migrations](docs/11-schema-migrations.md) |
| Code event listeners and class extensions | [12-events-listeners-extensions](docs/12-events-listeners-extensions.md) |
| Widgets and widget positions | [13-widgets](docs/13-widgets.md) |
| Dev tools, build and release | [14-build-release-devtools](docs/14-build-release-devtools.md) |
| Cookbook: common recipes | [15-cookbook-recipes](docs/15-cookbook-recipes.md) |
| Styles, Less, Designer mode | [16-styles-less-designer-mode](docs/16-styles-less-designer-mode.md) |
| Style properties and template modifications | [17-style-properties-template-modifications](docs/17-style-properties-template-modifications.md) |
| Navigation and display order | [18-navigation-display-order](docs/18-navigation-display-order.md) |
| General concepts and conventions | [19-general-concepts](docs/19-general-concepts.md) |
| Template syntax, exhaustive | [20-template-syntax-reference](docs/20-template-syntax-reference.md) |
| BB codes, media sites, editor | [21-bbcode-media-editor](docs/21-bbcode-media-editor.md) |
| Reactions, content voting, tags | [22-reactions-voting-tags](docs/22-reactions-voting-tags.md) |
| Phrases and languages | [23-phrases-languages](docs/23-phrases-languages.md) |
| config.php options and caching | [24-config-php-caching](docs/24-config-php-caching.md) |
| REST API endpoint catalog | [25-rest-api-endpoints](docs/25-rest-api-endpoints.md) |
| Forums, nodes, thread types | [26-forums-nodes-thread-types](docs/26-forums-nodes-thread-types.md) |
| Attachments, smilies, censoring, Giphy | [27-attachments-smilies-censoring-giphy](docs/27-attachments-smilies-censoring-giphy.md) |
| Connected accounts and OAuth | [28-connected-accounts-oauth](docs/28-connected-accounts-oauth.md) |
| Friendly URLs, routing, SEO | [29-friendly-urls-routing-seo](docs/29-friendly-urls-routing-seo.md) |
| Email, spam, CAPTCHA, PWA | [30-email-spam-captcha-pwa](docs/30-email-spam-captcha-pwa.md) |
| API keys, payments, options, add-on management | [31-apikeys-payments-options-addons](docs/31-apikeys-payments-options-addons.md) |

</details>

Quick lookups: [PHP API](cheatsheets/php-api.md) ·
[template tags](cheatsheets/template-tags.md) ·
[entity column types](cheatsheets/entity-column-types.md) ·
[field gotchas](cheatsheets/field-gotchas.md) ·
[Demo/Portal add-on](examples/demo-portal/) ·
[XF1 → XF2 patterns](examples/real-addon-patterns.md)

## Other install options

### Install script (copies the skills locally)

```bash
# macOS / Linux: for your user (~/.claude/skills)
./install.sh
# or into one project
./install.sh --project /path/to/your-xenforo-addon
```

```powershell
# Windows PowerShell
.\install.ps1
.\install.ps1 -Scope Project -ProjectDir C:\dev\my-xenforo-addon
```

### Drop-in project context

Copy [`templates/CLAUDE.md`](templates/CLAUDE.md) to the root of your add-on
project. Claude Code reads it automatically. It carries the mental model,
the field rules and the handover format. Combine it with the plugin for the
full reference.

### Other agents (Cursor, Codex, Copilot, Gemini, …)

Everything is plain Markdown. Point your agent at:

- [`skills/xenforo-addon-dev/SKILL.md`](skills/xenforo-addon-dev/SKILL.md) as the index (task → file);
- [`cheatsheets/field-gotchas.md`](cheatsheets/field-gotchas.md) as always-on rules;
- [`xenforo.md`](xenforo.md) if you want one file with everything.

For tools with a rules file (`AGENTS.md`, `.cursor/rules`,
`.github/copilot-instructions.md`), paste the contents of
`templates/CLAUDE.md` there.

## Repository layout

```
xenforo-ai-skills/
├── skills/
│   ├── xenforo-addon-dev/SKILL.md      build: index of docs + playbooks, golden rules
│   ├── xenforo-debug/SKILL.md          diagnose: symptom → cause procedure
│   └── xenforo-release-check/SKILL.md  ship: pre-release checklist
├── playbooks/      12 field playbooks from 36 production add-ons
├── docs/           31 reference docs (official docs, organised by topic)
├── cheatsheets/    PHP API, template tags, column types, field gotchas
├── examples/       Demo/Portal add-on, XF1 → XF2 pattern notes
├── templates/      CLAUDE.md for your own add-on projects
├── xenforo.md      the whole reference in one file
├── .claude-plugin/ plugin + marketplace manifests
└── install.sh / install.ps1
```

## XenForo 2.3 at a glance

<details>
<summary><strong>The mental model and the smallest useful snippets</strong></summary>

```
Request → Route (_data/routes.xml) → Controller action (Pub/ or Admin/Controller)
        → Repository/Finder builds query → Entity rows
        → $this->view('Vendor\AddOn:X', 'template_name', $params)
        → Template (.html, <xf:...>) renders → Reply
Background: Service (business logic) · Job (queue) · Cron (scheduled)
Extension:  Class extension (XFCP) · Code event listener
Install:    Setup.php (schema) + _data/*.xml (master data)
```

```php
\XF::app()   \XF::db()   \XF::em()
\XF::finder('Vendor\AddOn:Thing')       // query builder
\XF::repository('Vendor\AddOn:Thing')   // shared query logic
\XF::service('Vendor\AddOn:Thing\Creator', $arg)
\XF::visitor()                          // current user; user_id 0 = guest
\XF::options()   \XF::phrase('key')   \XF::$time
```

```
src/addons/Vendor/AddOn/
├── addon.json        title, version_id, version_string
├── Setup.php         install / upgrade / uninstall steps
├── Entity/  Repository/  Finder/  Service/  Job/  Cron/
├── Pub/Controller/   Admin/Controller/
├── XF/               class extensions of core classes
├── _data/            exported master data: ship this
└── _output/          dev-mode export: never ship this
```

```sh
php cmd.php xf-addon:create
php cmd.php xf-dev:export --addon Vendor/AddOn
php cmd.php xf-addon:build-release Vendor/AddOn   # → _releases/Vendor-AddOn-x.y.z.zip
php cmd.php xf:run-jobs                           # run queued jobs (cron this every minute)
```

</details>

## Version targeting

- **XenForo 2.3.x.** Core behaviours in the playbooks were checked against 2.3.8.
- **PHP 7.2+** (8.1+ recommended). Code that claims 7.2 support must lint on 7.2.
- **MySQL 5.7+ / MariaDB 10.3+.**
- Nothing here applies to XenForo 1.x.

## How this was made

- **Reference docs:** organised from the [official developer docs](https://xenforo.com/docs/dev/),
  the [docs source](https://github.com/xenforo-ltd/docs) and the
  [Let's build an add-on](https://xenforo.com/docs/dev/lets-build-an-add-on/) tutorial.
- **Playbooks:** distilled from the build and support history of 36 XenForo
  2.3 add-ons running on live communities. They describe patterns and causes
  only. No code from those add-ons, no site names, no credentials and no
  member data are included.
- **Verification:** statements about core behaviour were checked against
  the XenForo 2.3.8 source before publishing.

## Contributing

Corrections are the most valuable contribution. If something here is
wrong for your XenForo version, open an issue with the version and the
core file that shows it. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE). XenForo is a trademark of XenForo Ltd. This project is
unofficial and not affiliated with XenForo Ltd.
