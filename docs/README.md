# Reference docs

How XenForo 2.3 works, topic by topic. These are organised from the
[official developer docs](https://xenforo.com/docs/dev/). For what goes
wrong in production, see the [playbooks](../playbooks/README.md).

New to XenForo add-ons? Read 01, 02 and 03 in order, then the
[cookbook](15-cookbook-recipes.md).

## Start here

| # | Topic |
|---|---|
| 01 | [Dev environment, config.php, debug/dev mode, CLI](01-setup-environment.md) |
| 02 | [addon.json, directory layout, namespaces](02-addon-structure.md) |

## Core building blocks

| # | Topic |
|---|---|
| 03 | [Entities, finders, repositories](03-entities-finders-repositories.md) |
| 04 | [Controllers, routing, reply types](04-controllers-routing.md) |
| 05 | [Templates, `<xf:>` tags, forms](05-templates.md) |
| 06 | [Services, jobs, cron](06-services-jobs-cron.md) |
| 07 | [Handlers, content types, alerts/reports/approval](07-handlers-content-types.md) |
| 08 | [Permissions, options, phrases](08-permissions-options-phrases.md) |

## Extending XenForo

| # | Topic |
|---|---|
| 09 | [User and content criteria](09-criteria-system.md) |
| 12 | [Code event listeners and class extensions](12-events-listeners-extensions.md) |
| 13 | [Widgets and widget positions](13-widgets.md) |
| 17 | [Style properties and template modifications](17-style-properties-template-modifications.md) |
| 18 | [Navigation and display order](18-navigation-display-order.md) |

## Data, setup and shipping

| # | Topic |
|---|---|
| 11 | [Setup.php schema and migrations](11-schema-migrations.md) |
| 14 | [Dev tools, build and release](14-build-release-devtools.md) |
| 15 | [Cookbook: common recipes](15-cookbook-recipes.md) |
| 24 | [config.php options and caching](24-config-php-caching.md) |

## Templates and styles

| # | Topic |
|---|---|
| 05 | [Templates, `<xf:>` tags, forms](05-templates.md) |
| 16 | [Styles, Less, Designer mode](16-styles-less-designer-mode.md) |
| 19 | [General concepts and conventions](19-general-concepts.md) |
| 20 | [Template syntax, exhaustive](20-template-syntax-reference.md) |

## Content features

| # | Topic |
|---|---|
| 21 | [BB codes, media sites, editor](21-bbcode-media-editor.md) |
| 22 | [Reactions, content voting, tags](22-reactions-voting-tags.md) |
| 23 | [Phrases and languages](23-phrases-languages.md) |
| 26 | [Forums, nodes, thread types](26-forums-nodes-thread-types.md) |
| 27 | [Attachments, smilies, censoring, Giphy](27-attachments-smilies-censoring-giphy.md) |

## Accounts, API and admin

| # | Topic |
|---|---|
| 10 | [REST API and webhooks](10-rest-api.md) |
| 25 | [REST API endpoint catalog](25-rest-api-endpoints.md) |
| 28 | [Connected accounts and OAuth](28-connected-accounts-oauth.md) |
| 29 | [Friendly URLs, routing, SEO](29-friendly-urls-routing-seo.md) |
| 30 | [Email, spam, CAPTCHA, PWA](30-email-spam-captcha-pwa.md) |
| 31 | [API keys, payments, options, add-on management](31-apikeys-payments-options-addons.md) |

## Also useful

- [`../xenforo.md`](../xenforo.md): all of this in one file.
- [Cheatsheets](../cheatsheets/): PHP API, template tags, entity column types, field gotchas.
- [Demo/Portal example add-on](../examples/demo-portal/): the PHP side of an add-on. Read its
  [known issues](../examples/demo-portal/KNOWN-ISSUES.md) before copying anything else.
