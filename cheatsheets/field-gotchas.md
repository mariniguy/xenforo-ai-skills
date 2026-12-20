# Field gotchas: one page

The rules from the [playbooks](../playbooks/), one line each. Each line is a
bug that reached a live forum at least once.

## Shipping

- Upgrade steps run only when `version_id` increases. Bump it on **every** zip. → [01](../playbooks/01-shipping-versions-upgrades.md)
- `version_id` is `abbccde`: 1.2.3 stable = `1020370`.
- Files uploaded ≠ upgraded. The admin must click **Upgrade**.
- Install and upgrade steps must be idempotent. Ship a repair step that creates missing tables.
- Never say "uninstall, then install". Uninstall drops the data.
- `data_type="array"` options need `sub_options` (or `*`), or the install stops halfway.
- `edit_format="username"` + array or integer type stores user IDs. Use it for allow-lists.
- Secrets as option defaults end up in every zip.
- There's no `postUninstall()` hook. Clean up in uninstall steps.
- Add-on IDs can't be renamed in place. Use a takeover install, and don't uninstall the old one first.
- Regenerate `hashes.json` whenever the zip's files change.

## Verifying

- Grep the real 2.3 source before calling a core method. Signatures changed in 2.3. → [02](../playbooks/02-verification-testing.md)
- Lint on PHP 7.2 if you claim 7.2 support.
- Compile every template. Check that every template modification matches **exactly once**.
- SQLite integration tests don't exercise MySQL DDL. Install on real MySQL once.
- Test the upgrade from the oldest version still in the wild, with orphan rows.
- Never trigger live payment providers in tests.

## Hooks and extensions

- Prefix every method you *add* to an extended class with your add-on name. → [04](../playbooks/04-class-extensions-hooks.md)
- `preDispatch()` is public. Override the protected `preDispatchController()`.
- Add-on code inside core flows (login, register, delete user) must never throw.
- Run checks on edits too, not only on insert.
- Namespace simple-cache and registry keys per add-on.
- Check roles from the user record, never from text a user wrote.

## Templates and UI

- Live themes customise templates, so modifications silently miss. Inject must-load output from PHP. → [05](../playbooks/05-templates-styles-ui.md)
- Computed phrase names need `phrase_dynamic()`.
- 2.3 icons come from a sprite built from detected usage. Dynamic icon names render empty.
- Don't depend on the side navigation container. Many themes don't render it.
- Sidebars drop below content on phones.
- Place nav tabs relative to the site's actual display orders, and move them only once.
- Form inputs under 16px make iOS zoom.

## Permissions and moderation

- Accounts not in the `valid` state use **guest** permissions. → [06](../playbooks/06-permissions-moderation-privacy.md)
- The staff-bar Reports and Approval links need a moderator record (`is_moderator`).
- Member reports are visible only to moderators who can warn *and* edit basic profiles.
- DMs can't be held for approval, and warnings can't attach to DMs.
- Dangerous permissions default to nobody. Sensitive admin pages get their own admin permission.
- Hidden features return **not found** on every route, including AJAX.

## Alerts and jobs

- Jobs run on page views unless a cron runs `cmd.php xf:run-jobs` every minute. → [07](../playbooks/07-alerts-jobs-notifications.md)
- Alerts for content the recipient can't view are hidden.
- Deduplicating against core's watch alerts makes active members "miss" your alert.
- Send mass alerts in idempotent batches. Delete them in background chunks.
- Rebuild-caches jobs need `canTriggerByChoice()` to return true.

## Spam and bots

- Score untrusted members. Don't rate-limit everyone. Hold, don't ban. → [08](../playbooks/08-anti-spam-abuse-bots.md)
- Normalise confusables, fancy letters, spacing and zero-width characters before matching.
- Ad blockers block `sendBeacon` and URLs containing "beacon".
- Tie verification tokens to the IP core recorded for the page view.

## Money

- Apply discounts when the order is created. Providers check the paid amount against it. → [09](../playbooks/09-payments-credits-commerce.md)
- Wallets: row lock, conditional debit, a unique ledger reference for idempotency, checks inside the lock.

## Social login

- Core skips email confirmation for any email a provider returns. Pass only verified emails. → [10](../playbooks/10-connected-accounts-social-login.md)
- Built-in Microsoft uses retired Live endpoints, hence "Unable to retrieve provider key".
- The redirect URI is `<board URL>/connected_account.php`. A domain change breaks every provider.
- Google: the consent screen must be "In production", and in-app browsers block Google sign-in.

## Content

- Server-side oEmbed fetches fail under rate limits. Prefer client-side players. → [11](../playbooks/11-embeds-bbcode-content.md)
- Internal links embed only when they start with the exact Board URL.
- Untrusted structured output is data, never code. Cap every cache it can fill.
