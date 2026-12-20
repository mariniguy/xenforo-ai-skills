<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/banner-dark.svg">
    <img src="assets/banner.svg" width="100%" alt="XenForo Skills for AI: build, debug and ship XenForo 2.3 add-ons with Claude, using facts instead of guesses">
  </picture>
</p>

<p align="center">
  <a href="https://xenforo.com/docs/dev/"><img src="https://img.shields.io/badge/XenForo-2.3.x-185886" alt="XenForo 2.3.x"></a>
  <a href="#version-targeting"><img src="https://img.shields.io/badge/PHP-7.2%2B-777bb4" alt="PHP 7.2+"></a>
  <a href="#install"><img src="https://img.shields.io/badge/Claude_Code-plugin-d97757" alt="Claude Code plugin"></a>
  <a href="https://github.com/mariniguy/xenforo-ai-skills/releases"><img src="https://img.shields.io/github/v/release/mariniguy/xenforo-ai-skills?color=3f9b4a&label=release" alt="Latest release"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-lightgrey" alt="MIT license"></a>
</p>

<p align="center">
  <a href="#install">Install</a> ·
  <a href="#the-three-skills">Skills</a> ·
  <a href="#playbooks-what-breaks-in-production">Playbooks</a> ·
  <a href="#reference-docs">Reference</a> ·
  <a href="#using-it-without-claude-code">Other agents</a>
</p>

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

| You ask for | Agents without the skills often | With the skills, Claude |
|---|---|---|
| A table for your add-on | Write XF1 code or invent methods | Writes `Setup.php` steps with the 2.3 schema manager, plus the matching upgrade step |
| A new release | Rebuild the zip with the same version, so upgrade steps never run | Bumps `version_id`, makes the upgrade step safe to re-run, and runs the release check |
| A change to a core page | Edit the core template, which the next XenForo upgrade overwrites | Uses a template modification and checks that it matches on the styles you run |
| A fix for a bug report | Guess and patch | Finds the cause first (error log, add-on state, the failing query), then fixes it |

## Install

Pick one. Each installs the same three skills.

### Claude Code plugin (recommended)

Inside Claude Code:

```text
/plugin marketplace add mariniguy/xenforo-ai-skills
/plugin install xenforo-skills@xenforo-ai-skills
```

Or from your terminal:

```sh
claude plugin marketplace add mariniguy/xenforo-ai-skills
claude plugin install xenforo-skills@xenforo-ai-skills
```

To update later: `claude plugin marketplace update xenforo-ai-skills`, then
`claude plugin update xenforo-skills@xenforo-ai-skills`.

### For a whole team

Commit this as `.claude/settings.json` in your add-on's repository. When a
teammate opens the project and trusts the folder, Claude Code asks them to
install the plugin. Nobody has to remember the commands.

```json
{
  "extraKnownMarketplaces": {
    "xenforo-ai-skills": {
      "source": { "source": "github", "repo": "mariniguy/xenforo-ai-skills" }
    }
  },
  "enabledPlugins": {
    "xenforo-skills@xenforo-ai-skills": true
  }
}
```

### One line, without the plugin system

Copies the skills into `~/.claude/skills`. You don't need to clone anything, and
running it again updates them.

macOS, Linux, WSL or Git Bash:

```sh
curl -fsSL https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.sh | bash
```

Windows PowerShell:

```powershell
irm https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.ps1 | iex
```

<details>
<summary>Project-only install, uninstall, pinning a version, running from a clone</summary>

Install into one project (`<project>/.claude/skills`) instead of your user folder:

```sh
curl -fsSL https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.sh | bash -s -- --project .
```

```powershell
& ([scriptblock]::Create((irm https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.ps1))) -Scope Project
```

Remove the skills:

```sh
curl -fsSL https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.sh | bash -s -- --uninstall
```

```powershell
& ([scriptblock]::Create((irm https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.ps1))) -Uninstall
```

Pin a release instead of the latest `master`: set `XF_SKILLS_REF=v2.0.0`
(bash: `curl … | XF_SKILLS_REF=v2.0.0 bash`; PowerShell:
`$env:XF_SKILLS_REF = 'v2.0.0'` first).

From a clone, the scripts use the files next to them:
`./install.sh [--project <dir>] [--uninstall]` or
`.\install.ps1 [-Scope Project] [-ProjectDir <dir>] [-Uninstall]`.

</details>

### Check that it worked

Restart Claude Code and ask *"Which XenForo skills do you have?"* It should
name `xenforo-addon-dev`, `xenforo-debug` and `xenforo-release-check`.

> **Coming from `xenforo-addon-ai-reference`?** The repository was renamed
> (GitHub redirects the old URL), and the marketplace and plugin names
> changed. Swap the old install for the new one:
>
> ```text
> /plugin uninstall xenforo-addon-dev@xenforo-addon-ai-reference
> /plugin marketplace remove xenforo-addon-ai-reference
> /plugin marketplace add mariniguy/xenforo-ai-skills
> /plugin install xenforo-skills@xenforo-ai-skills
> ```

## Use it

Just ask. Claude picks the right skill and reads the matching docs and
playbooks before it writes anything.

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

## The three skills

| Skill | Use it for | Triggers on |
|---|---|---|
| [`xenforo-addon-dev`](skills/xenforo-addon-dev/SKILL.md) | Writing and changing add-on code | XenForo, XF2, XFCP, `cmd.php`, `addon.json`, `_data/`, `src/addons/`, entities, templates, Setup.php… |
| [`xenforo-debug`](skills/xenforo-debug/SKILL.md) | Finding the cause of a problem before touching code | "Oops! We ran into some problems", HTTP 500, error 1146, stuck installs, missing features, alerts not arriving, provider key errors |
| [`xenforo-release-check`](skills/xenforo-release-check/SKILL.md) | The gate before any zip ships | "make the release zip", "bump the version", Setup.php or `_data` changes |

Each skill maps tasks to files, so Claude reads one or two focused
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

## Using it without Claude Code

Everything is plain Markdown, so any coding agent (Cursor, Codex, Copilot,
Gemini and others) can use it. Point your agent at:

- [`skills/xenforo-addon-dev/SKILL.md`](skills/xenforo-addon-dev/SKILL.md) as the index (task → file);
- [`cheatsheets/field-gotchas.md`](cheatsheets/field-gotchas.md) as always-on rules;
- [`xenforo.md`](xenforo.md) if you want one file with everything.

For tools with a rules file (`AGENTS.md`, `.cursor/rules`,
`.github/copilot-instructions.md`), paste in the contents of
[`templates/CLAUDE.md`](templates/CLAUDE.md). That file also works as
standing context for Claude Code: copy it to the root of your add-on
project.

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
├── assets/         banner, icon and social preview artwork
├── .claude-plugin/ plugin + marketplace manifests, plugin icon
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
