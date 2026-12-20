# Playbooks: field notes from 36 production add-ons

The `docs/` folder explains how XenForo works, based on the official
documentation. These playbooks explain **what goes wrong** when you ship
add-ons to real forums, and what to do instead.

They come from building and maintaining 36 XenForo 2.3 add-ons for live
communities: moderation panels, anti-spam, payments and site credits, social
login, embeds, AI chat, games, document editing, onboarding tours, widgets
and more, across well over a hundred releases. Every rule here traces back
to a real bug, support thread or owner request.

The playbooks contain no code from those add-ons and nothing that
identifies the sites. Where a core behaviour is stated, it was checked
against the XenForo 2.3.8 source.

| # | Playbook | Read it when… |
|---|---|---|
| 01 | [Shipping, versions and upgrades](01-shipping-versions-upgrades.md) | Building a zip, writing Setup steps, renaming or replacing an add-on |
| 02 | [Verification and testing](02-verification-testing.md) | Deciding whether something is actually done |
| 03 | [Debugging by symptom](03-debugging-symptoms.md) | An admin reports an error, a missing feature or a wrong number |
| 04 | [Class extensions and hooks](04-class-extensions-hooks.md) | Extending core classes or hooking core flows |
| 05 | [Templates, styles and UI](05-templates-styles-ui.md) | Template modifications, nav tabs, widgets, popups, mobile, RTL |
| 06 | [Permissions, moderation and privacy](06-permissions-moderation-privacy.md) | Staff tools, permission design, restricted features, personal data |
| 07 | [Alerts, jobs and notifications](07-alerts-jobs-notifications.md) | Mass alerts, background jobs, backfills, mentions |
| 08 | [Anti-spam, abuse and bots](08-anti-spam-abuse-bots.md) | Spam scoring, leak guards, duplicate accounts, guest counts |
| 09 | [Payments, credits and commerce](09-payments-credits-commerce.md) | Payment providers, discounts, wallets and ledgers |
| 10 | [Connected accounts and social login](10-connected-accounts-social-login.md) | Google, Discord, Microsoft, Apple sign-in |
| 11 | [Embeds, BB codes and content](11-embeds-bbcode-content.md) | Media sites, custom rendering, rich text, untrusted output |
| 12 | [Working with AI agents](12-working-with-ai-agents.md) | Building add-ons with an AI agent (for the agent and the owner) |

For a one-page summary, see
[`cheatsheets/field-gotchas.md`](../cheatsheets/field-gotchas.md).
