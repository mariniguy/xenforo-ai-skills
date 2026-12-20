# Changelog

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
