<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/banner-dark.svg">
    <img src="assets/banner.svg" width="100%" alt="XenForo Skills for AI: build, debug and ship XenForo 2.3 add-ons with Claude, using facts instead of guesses">
  </picture>
</p>

<p align="center">
  <a href="https://xenforo.com/docs/dev/"><img src="https://img.shields.io/badge/XenForo-2.3.x-185886" alt="XenForo 2.3.x"></a>
  <a href="#-faq"><img src="https://img.shields.io/badge/PHP-7.2%2B-777bb4" alt="PHP 7.2+"></a>
  <a href="#-install"><img src="https://img.shields.io/badge/Claude_Code-plugin-d97757" alt="Claude Code plugin"></a>
  <a href="https://github.com/mariniguy/xenforo-ai-skills/releases"><img src="https://img.shields.io/github/v/release/mariniguy/xenforo-ai-skills?color=3f9b4a&label=release" alt="Latest release"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-lightgrey" alt="MIT license"></a>
</p>

<p align="center"><b>Claude skills that know XenForo 2.3, including what breaks on live forums.</b></p>

<p align="center">
  <a href="#-install">Install</a> ·
  <a href="#-see-it-work">See it work</a> ·
  <a href="#-the-three-skills">Skills</a> ·
  <a href="#-reference">Reference</a> ·
  <a href="#-faq">FAQ</a> ·
  <a href="https://mariniguy.github.io/xenforo-ai-skills/">Docs site</a>
</p>

## <img src="assets/icons/install.svg" width="22" height="22" alt=""> Install

Run this in any terminal (bash, zsh or PowerShell), then restart Claude Code:

```sh
claude plugin marketplace add mariniguy/xenforo-ai-skills; claude plugin install xenforo-skills@xenforo-ai-skills
```

**Or just ask Claude Code** and approve the commands it runs:

```text
Install the Claude Code plugin "xenforo-skills" from the plugin marketplace mariniguy/xenforo-ai-skills.
```

**Check that it worked:** ask *"Which XenForo skills do you have?"* It should name
`xenforo-addon-dev`, `xenforo-debug` and `xenforo-release-check`.

<details>
<summary><b>More ways to install</b>: inside Claude Code, for a whole team, without the plugin system, updating and removing</summary>

### Inside Claude Code

Type these one at a time:

```text
/plugin marketplace add mariniguy/xenforo-ai-skills
```

```text
/plugin install xenforo-skills@xenforo-ai-skills
```

### For a whole team

Commit this as `.claude/settings.json` in your add-on's repository. When a
teammate opens the project and trusts the folder, Claude Code asks them to
install the plugin.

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

### Without the plugin system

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

Options:

| To | bash | PowerShell |
|---|---|---|
| Install into one project | `… \| bash -s -- --project .` | `& ([scriptblock]::Create((irm …))) -Scope Project` |
| Remove the skills | `… \| bash -s -- --uninstall` | `& ([scriptblock]::Create((irm …))) -Uninstall` |
| Pin a release | `… \| XF_SKILLS_REF=v2.2.0 bash` | `$env:XF_SKILLS_REF = 'v2.2.0'` first |

From a clone, run `./install.sh` or `.\install.ps1` with the same options.

### Updating and removing the plugin

```sh
claude plugin marketplace update xenforo-ai-skills; claude plugin update xenforo-skills@xenforo-ai-skills
```

```sh
claude plugin uninstall xenforo-skills@xenforo-ai-skills
```

### Coming from `xenforo-addon-ai-reference`?

The repository was renamed (GitHub redirects the old URL), and the marketplace
and plugin names changed. Remove the old one, then install as above:

```sh
claude plugin uninstall xenforo-addon-dev@xenforo-addon-ai-reference; claude plugin marketplace remove xenforo-addon-ai-reference
```

</details>

## <img src="assets/icons/demo.svg" width="22" height="22" alt=""> See it work

<p align="center">
  <img src="assets/demo.svg" width="100%" alt="Claude Code session: the user asks why a new table was never created after uploading an add-on zip with the same version. Claude loads xenforo-debug, reads two playbooks and the schema doc, and explains that XenForo only runs setup steps when version_id goes up, then lists four steps to fix it.">
</p>

<sub>A real Claude Code session with this plugin, replayed. Nothing was set up
beforehand: Claude picked the skill and the files itself. The answer is shortened
here; the full text is below.</sub>

<details>
<summary><b>The full answer from that session</b></summary>

**What happened**

XenForo only runs an add-on's setup steps when the `version_id` in `addon.json` is **higher** than the version it has recorded as installed. Your new zip had the same version, so XenForo saw nothing new to install. It may have re-imported things like templates and phrases, but the step that creates `xf_vendor_log` never ran.

The new code expects that table anyway. Your add-on clears out its own rows when a user is deleted, and that query hits the missing table and throws an error. The error stops core's user deletion entirely.

That cause is almost certain, but not yet proven. This read-only query would prove it (swap in your add-on ID):

```sql
SELECT addon_id, version_id, version_string, is_processing, last_pending_action
FROM xf_addon WHERE addon_id = 'Vendor/AddOn';
```

- If `version_id` matches your `addon.json`, it's the same-version problem described above.
- If `is_processing = 1` or `last_pending_action` has a value, an earlier install or upgrade stopped partway. In that case, use **Continue** or **Retry** on the Add-ons page.

**How to fix it**

**1. Raise the version.** For example, change 1.0.0 (`1000070`) to 1.0.1 (`1000170`), and update `version_string` to match.

**2. Create the table in an upgrade step, and on fresh installs too.** Have the step check for the table first, so running it twice does no harm:

```php
// Setup.php
public function installStepN(): void        // next free install step number
{
    $this->createVendorLogTable();
}

public function upgrade1000170Step1(): void // named after the NEW version_id
{
    $this->createVendorLogTable();
}

protected function createVendorLogTable(): void
{
    $sm = $this->schemaManager();
    if ($sm->tableExists('xf_vendor_log')) {
        return;
    }
    $sm->createTable('xf_vendor_log', function (\XF\Db\Schema\Create $table) {
        // your columns
    });
}
```

**3. Stop your user-delete code from blocking core.** Wherever you clean up `xf_vendor_log` during user deletion, catch and log errors so XenForo can carry on:

```php
try {
    \XF::db()->delete('xf_vendor_log', 'user_id = ?', $userId);
} catch (\Exception $e) {
    \XF::logException($e, false, 'Vendor/AddOn: log cleanup failed: ');
}
```

Without this, any site that skips an upgrade loses the ability to delete users, not just your add-on's features.

**4. Rebuild the zip, upload it over the old version in the Admin CP, and click Upgrade.** This time XenForo will offer a real upgrade and run the step. User deletion should then work again.

**Don't uninstall to fix this.** Uninstalling deletes the add-on's tables and all the data in them.

**Next step**

The add-on folder I was given (`my-addon`) is empty, so I couldn't look at your `Setup.php` or the user-delete code. If you copy the add-on's source into that folder, I can make these changes, raise the version and check the release before you build the zip.

</details>

<details>
<summary><b>The release check on this repo's own example add-on</b> (it found real bugs)</summary>

We pointed `xenforo-release-check` at the first version of
[`examples/demo-portal`](examples/demo-portal/). It refused to pass it, and all
seven blockers were real: we confirmed each one against the XenForo 2.3.8 source.
The example has since been rebuilt and now passes
[`scripts/validate_addon.php`](scripts/validate_addon.php). Excerpt from that
first run:

**Verdict: not ready to release.** I found seven blockers. Any one of them breaks install, breaks the portal page, or exposes private content. I didn't change any files.

**What I couldn't run:** The workspace only has `src/addons/`, with no XenForo core source. PHP needs approval here, and there's no MySQL or browser. So nothing was linted, compiled, installed or opened. Everything below comes from reading the code. The claims about XML formats, service hooks and event names are from my knowledge of XF 2.x and weren't checked against the real source.

**Blockers**

1. **The `_data` XML isn't in XenForo's export format.**
2. **The template never gets installed.**
3. **The portal controller won't load.**
4. **Private content leaks to anyone, including guests.**
5. **Return types on overridden core methods can break the whole site.**
6. **The event listener points at nothing.**
7. **Version numbers are wrong.**

*(The explanation under each blocker, a list of features that silently don't work, and minor notes are left out here.)*

**Checklist status**

| Section | Status |
|---|---|
| 1. Version and upgrade | **Fail.** `version_id` doesn't match "1.0.0". If this is the first release, no upgrade steps are needed. Install isn't safe to rerun. Uninstall covers the table and column. |
| 2. Static checks | **Not run** (no XF source, no PHP). Reading the code found the failures above. |
| 3. Behaviour | **Not run.** No XF install, MySQL or browser. |
| 4. Package | **Not started.** No zip, `build.json` or `hashes.json`. No secrets in any file. |
| 5. Handover | Doesn't apply until there's a zip. |

</details>

## <img src="assets/icons/build.svg" width="22" height="22" alt=""> What changes

Without the skills, agents often write XenForo 1.x code or make up methods. With
them, Claude writes code that runs on 2.3:

```diff
- // Without: XenForo 1.x code that doesn't run on 2.3
- $db = XenForo_Application::get('db');
- $db->query('CREATE TABLE xf_vendor_thing (...)');
+ // With the skills: a 2.3 Setup step
+ $this->schemaManager()->createTable('xf_vendor_thing', function (Create $table) {
+     $table->addColumn('thing_id', 'int')->autoIncrement();
+     $table->addColumn('title', 'varchar', 100);
+ });
```

It works the same way beyond code. It raises `version_id` so upgrade steps run,
changes core pages with template modifications instead of editing core
templates, and finds the cause of a bug before patching it.

```mermaid
flowchart LR
    ask([You ask]) --> pick{Claude picks a skill}
    pick -->|build or change| dev[xenforo-addon-dev]
    pick -->|something broke| dbg[xenforo-debug]
    pick -->|ready to ship| rel[xenforo-release-check]
    dev --> read[Reads only the docs and lessons that task needs]
    dbg --> read
    rel --> read
    read --> out([Code, a diagnosis or a release report])
```

## <img src="assets/icons/skills.svg" width="22" height="22" alt=""> The three skills

A skill is a set of instructions and reference files that Claude loads only
when a task needs it, so it costs nothing until you ask about XenForo.

<table>
  <tr>
    <td width="33%" valign="top">
      <img src="assets/icons/build.svg" width="40" height="40" alt=""><br>
      <b>Build</b><br>
      <a href="skills/xenforo-addon-dev/SKILL.md"><code>xenforo-addon-dev</code></a><br><br>
      Writes and changes add-on code: entities, controllers, templates, Setup.php, options, permissions.<br><br>
      <i>"Add a sidebar widget with the five most active threads today."</i>
    </td>
    <td width="33%" valign="top">
      <img src="assets/icons/debug.svg" width="40" height="40" alt=""><br>
      <b>Debug</b><br>
      <a href="skills/xenforo-debug/SKILL.md"><code>xenforo-debug</code></a><br><br>
      Finds the cause first: error logs, add-on state, the failing query. Then it fixes it.<br><br>
      <i>"My add-on page shows 'Oops! We ran into some problems.'"</i>
    </td>
    <td width="33%" valign="top">
      <img src="assets/icons/ship.svg" width="40" height="40" alt=""><br>
      <b>Ship</b><br>
      <a href="skills/xenforo-release-check/SKILL.md"><code>xenforo-release-check</code></a><br><br>
      Checks the version, upgrade steps, templates, phrases and zip before anything ships.<br><br>
      <i>"Bump the version and build the release zip."</i>
    </td>
  </tr>
</table>

## <img src="assets/icons/demo.svg" width="22" height="22" alt=""> Try these

- *"Build a XenForo 2.3 add-on that adds a 'Hot today' widget, and make a zip I can upload."*
- *"Deleting a user fails with 'Table xf_vendor_log doesn't exist'. Find out why."*
- *"My template modification works on the default style but not on our custom one. Why?"*
- *"Add a permission so only moderators can see the widget."*
- *"Bump the version and build the release zip."*

## <img src="assets/icons/knows.svg" width="22" height="22" alt=""> What it knows that most agents don't

Beyond the reference docs, the skills carry lessons from 36 add-ons running on
live forums (we call them [playbooks](playbooks/README.md)). Five examples:

- **Same version, no upgrade.** Upload a zip without raising `version_id` and XenForo never runs your upgrade steps. [Lesson 01](playbooks/01-shipping-versions-upgrades.md)
- **Add-ons that break each other.** Two add-ons extending the same core class can collide on helper method names. [Lesson 04](playbooks/04-class-extensions-hooks.md)
- **Template changes that vanish.** A template modification that matches the default style can silently miss on a custom one. [Lesson 05](playbooks/05-templates-styles-ui.md)
- **Jobs that wait for visitors.** Queued jobs run on page views unless a cron runs them, so quiet forums fall behind. [Lesson 07](playbooks/07-alerts-jobs-notifications.md)
- **Social login that hands out accounts.** XenForo skips email confirmation for any email a provider returns, so pass only verified ones. [Lesson 10](playbooks/10-connected-accounts-social-login.md)

[All 12 lessons](playbooks/README.md) · [every rule on one page](cheatsheets/field-gotchas.md)

## <img src="assets/icons/reference.svg" width="22" height="22" alt=""> Reference

- **[Docs site](https://mariniguy.github.io/xenforo-ai-skills/)**: everything below, with search.
- **[31 reference docs](docs/README.md)**, grouped by topic, organised from the official developer docs.
- **[Cheatsheets](cheatsheets/)**: PHP API, template tags, entity column types, field gotchas.
- **[`xenforo.md`](xenforo.md)**: the whole reference in one file.
- **[`templates/CLAUDE.md`](templates/CLAUDE.md)**: standing rules to drop into your add-on project.

<details>
<summary><b>XenForo 2.3 at a glance</b></summary>

```
Request → Route (_data/routes.xml) → Controller action (Pub/ or Admin/Controller)
        → Repository/Finder builds query → Entity rows
        → $this->view('Vendor\AddOn:X', 'template_name', $params)
        → Template (.html, <xf:...>) renders → Reply
Background: Service (business logic) · Job (queue) · Cron (scheduled)
Extension:  Class extension (XFCP) · Code event listener
Install:    Setup.php (schema) + _data/*.xml (master data, exported, never hand-written)
```

```php
\XF::app()   \XF::db()   \XF::em()
\XF::finder('Vendor\AddOn:Thing')       // query builder
\XF::repository('Vendor\AddOn:Thing')   // shared query logic
\XF::service('Vendor\AddOn:Thing\Creator', $arg)
\XF::visitor()                          // current user; user_id 0 = guest
\XF::options()   \XF::phrase('key')   \XF::$time
```

```sh
php cmd.php xf-addon:create
php cmd.php xf-addon:export Vendor/AddOn         # database → _data/*.xml
php cmd.php xf-addon:build-release Vendor/AddOn   # → _releases/Vendor-AddOn-x.y.z.zip
php cmd.php xf:run-jobs                           # run queued jobs (cron this every minute)
```

</details>

<details>
<summary><b>Repository layout</b></summary>

```
xenforo-ai-skills/
├── skills/         the three skills (SKILL.md each)
├── playbooks/      12 lessons from 36 production add-ons
├── docs/           31 reference docs, grouped in docs/README.md
├── cheatsheets/    PHP API, template tags, column types, field gotchas
├── examples/       Demo/Portal example add-on, XF1 → XF2 notes
├── templates/      CLAUDE.md for your own add-on projects
├── xenforo.md      the whole reference in one file
├── assets/         banner, icons, demo and social preview
├── scripts/        validate_addon.php (static checks against XenForo's source), docs site build
└── install.sh / install.ps1
```

</details>

## <img src="assets/icons/agents.svg" width="22" height="22" alt=""> Using it with other agents

Everything is plain Markdown, so Cursor, Codex, Copilot, Gemini and other
agents can use it too. Point your agent at
[`skills/xenforo-addon-dev/SKILL.md`](skills/xenforo-addon-dev/SKILL.md) as the
index and [`cheatsheets/field-gotchas.md`](cheatsheets/field-gotchas.md) as
always-on rules. For tools with a rules file (`AGENTS.md`, `.cursor/rules`,
`.github/copilot-instructions.md`), paste in
[`templates/CLAUDE.md`](templates/CLAUDE.md).

## <img src="assets/icons/faq.svg" width="22" height="22" alt=""> FAQ

<details>
<summary><b>Is it free?</b></summary>

Yes. It's MIT licensed. Claude Code itself needs a Claude plan or an API key.

</details>

<details>
<summary><b>Does it send my code anywhere?</b></summary>

No. The skills are Markdown files that Claude reads on your machine. They add
no servers, tracking or network calls, and Claude Code works with your code the
same way it always does. The one-line installers only download this repository
from GitHub.

</details>

<details>
<summary><b>Will it fill up Claude's context?</b></summary>

No. Claude loads a skill only when a task needs it, and then reads only the one
or two documents that task needs, not all 20,000 lines.

</details>

<details>
<summary><b>Which XenForo and PHP versions does it cover?</b></summary>

XenForo 2.3.x; the lessons were checked against the 2.3.8 source. PHP 7.2+
(8.1+ recommended), MySQL 5.7+ or MariaDB 10.3+. Much of it also holds for
2.2, but features added in 2.3 won't exist there. Nothing here applies to
XenForo 1.x.

</details>

<details>
<summary><b>Does it work with Cursor, Copilot, Codex or Gemini?</b></summary>

Yes, as plain Markdown. See [Using it with other agents](#-using-it-with-other-agents).

</details>

<details>
<summary><b>Where does the knowledge come from?</b></summary>

The reference docs are organised from the
[official developer docs](https://xenforo.com/docs/dev/) and the
[docs source](https://github.com/xenforo-ltd/docs). The lessons come from
building and supporting 36 XenForo 2.3 add-ons on live communities. They
describe patterns and causes only: no code from those add-ons, no site names,
no credentials and no member data. Statements about core behaviour were
checked against the XenForo 2.3.8 source.

</details>

<details>
<summary><b>Is this official?</b></summary>

No. It's an independent project, not affiliated with XenForo Ltd. XenForo is a
trademark of XenForo Ltd.

</details>

## <img src="assets/icons/help.svg" width="22" height="22" alt=""> Help make it better

- **Star the repo** so other XenForo developers can find it.
- **[Report a wrong fact](https://github.com/mariniguy/xenforo-ai-skills/issues/new?template=wrong-fact.yml).** Corrections are the most useful thing you can send.
- **[Ask a question](https://github.com/mariniguy/xenforo-ai-skills/discussions)** in Discussions.
- **Contribute** a lesson or a fix: see [CONTRIBUTING.md](CONTRIBUTING.md).

[MIT](LICENSE) · Not affiliated with XenForo Ltd.
