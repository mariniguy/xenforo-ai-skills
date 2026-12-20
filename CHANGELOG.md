# Changelog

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
