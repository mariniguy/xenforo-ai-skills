# Changelog

## 2.2.0 (2026-12-20)

Everything below was checked against the XenForo 2.3.8 source.

### Added
- `scripts/validate_addon.php`: static checks for an add-on using a local
  XenForo install's own code (XML shape against the importers, phrases,
  template compilation, template modifications, class loading on top of core,
  listeners, routes, `version_id`). `xenforo-release-check` runs it when it can,
  and the install scripts ship it.
- Playbook lessons from real add-on work: navigation tab icons (core has no
  icon field; set `icon` in `navigation_setup` or follow the theme), navigation
  re-imports never move an installed tab, class names in double-quoted strings
  become escapes, listeners with a missing callback are skipped silently,
  template-event hints are `type:template`, never narrow parameter types.

### Changed
- `examples/demo-portal/` rebuilt as a complete add-on that passes the
  validator, with a README explaining each file. `KNOWN-ISSUES.md` is gone.
- `_data` XML reference (`xenforo.md` §42) rewritten from XenForo's exporters.

### Fixed
- `_data/` is written by `xf-addon:export` (and `build-release`);
  `xf-dev:export` only refreshes `_output/`. The skills said otherwise.
- The events table: real event names and arguments (`app_pub_start_begin`/`_end`,
  `navigation_setup`, `criteria_page`, `templater_setup` and more). The
  XenForo 1 `<xf:hook>` / `template_hook` section is replaced.
- Handler samples (attachment, alert, report, approval queue, news feed,
  search, sitemap, reaction) used invented methods and signatures PHP rejects.
- 18 class names updated to 2.3 (`MemberController`, `UserAlertRepository`,
  `CreatorService` ...), including four that never existed.
- `xf-make:*` argument format, `xf:addon-uninstall`, and there is no command to
  run one cron entry.
- Removed template tags and functions that don't exist (`actionbar`,
  `datetimerow`, `colorinputrow`, `radiorrow`, `array_first`, `bb_code_clean`,
  `prop()`), and fixed the custom filter callback signature.
- Editing `_output/templates/` in development mode is fine; only shipping
  `_output/` is wrong.

## 2.1.0 (2026-12-20)

### Added
- **Docs site** at https://mariniguy.github.io/xenforo-ai-skills/ with
  search, a sidebar and copy buttons, built from this repository by
  `scripts/build_site.py` and a GitHub Actions workflow.
- `docs/README.md`: the 31 reference docs, grouped by topic.
- Issue forms for wrong facts and skill problems; Discussions for questions.
- README demo: a real Claude Code session replayed as an animated terminal,
  with the full answer, and an excerpt of a real release check.
- Section and skill icons; the banner animates the version bump (it stays
  still for people who turn off motion).

### Changed
- README rebuilt around one install command, "just ask Claude", three
  skill cards, five plain-language lessons, a before/after diff, a flow
  diagram and an FAQ. Everything else is one click away.
- `xenforo-addon-dev` and `templates/CLAUDE.md` no longer say to copy
  `examples/demo-portal/`. They now say never to hand-write `_data/*.xml`:
  create items in the Admin CP with development mode on and export them.

### Fixed
- `examples/demo-portal/KNOWN-ISSUES.md` lists seven problems in the example
  that `xenforo-release-check` found and that were confirmed against the
  XenForo 2.3.8 source. Read its PHP for structure; don't copy its `_data`
  XML or template.

## 2.0.0: XenForo Skills for AI (2026-12-20)

Renamed from `xenforo-addon-ai-reference` to **`xenforo-ai-skills`**.

### Added
- **Playbooks** (`playbooks/`): 12 field playbooks from 36 production
  XenForo 2.3 add-ons, covering shipping and upgrades, verification,
  debugging by symptom, class extensions, templates and UI, permissions and
  moderation, alerts and jobs, anti-spam and bots, payments, social login,
  embeds and content, and working with AI agents.
- **`xenforo-debug` skill:** diagnose broken add-ons and forums, cause first.
- **`xenforo-release-check` skill:** the checklist before a zip ships.
- `cheatsheets/field-gotchas.md`: every playbook rule on one page.
- Field rules and the handover format in `templates/CLAUDE.md`.
- `LICENSE`, `CONTRIBUTING.md`, this changelog.
- **One-line installers:** `curl … | bash` and `irm … | iex` work without a
  clone (they download the repo); both scripts gained `--uninstall` /
  `-Uninstall` and `XF_SKILLS_REF` to pin a release.
- A `.claude/settings.json` snippet in the README, so a team gets the
  plugin offered when they open an add-on project.
- Artwork: README banner with a dark-mode variant, plugin icon
  (`.claude-plugin/icon.png`) and a social preview image.

### Changed
- Plugin renamed to `xenforo-skills`; marketplace renamed to
  `xenforo-ai-skills`. See the README for upgrade commands.
- `xenforo-addon-dev` indexes the playbooks and opens with field rules.
- Install scripts install all three skills and include `playbooks/`.
- README rewritten.

### Removed
- Third-party add-on archives, their extracted source and a saved
  xenforo.com page were removed from the repository. `addons/` is now
  git-ignored.

## 1.4.0
- Docs 26–31: forums and nodes, content tools, OAuth, URLs and SEO,
  email and spam, ACP configuration.

## 1.3.0
- Docs 19–25: concepts, template syntax, BB codes, reactions, phrases,
  config, REST endpoints.

## 1.2.0
- Docs 16–18: styles and Less, style properties and template
  modifications, navigation.

## 1.1.0
- Packaged as a Claude Code plugin and skill, with install scripts.
- Docs 11–15 (schema, events and listeners, widgets, build and release,
  cookbook) followed on this version.

## Before 1.1.0
- Initial reference: `xenforo.md`, docs 01–10, cheatsheets, the
  Demo/Portal example.
