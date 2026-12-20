# 02 · Verification and testing

> An add-on that "passes a syntax check" is not an add-on that works. Each
> rule below was added after a release that looked fine on paper failed on a
> live forum.

## Check against the real source, never memory

Keep a local copy of the exact XenForo version you target (2.3.x), and grep
it before you call any core method.

Bugs this caught that reading alone would have missed:

- A core service whose method signature changed in 2.3. Every button that
  used it would have thrown an exception.
- Approval queue actions that need extra input (a reason, a notify flag)
  which the core queue always supplies and a custom panel didn't.
- A statistics chart that read a stat type name that doesn't exist, so it
  was always empty.
- A template modification aimed at a template name that doesn't exist in
  2.3. It never applied, so the feature never loaded.

If no local copy is available, say so plainly and mark the unverified calls
as risks in your report.

## The static gate: run it before every zip

Automate these checks (a `tools/release.php` that bootstraps XenForo works
well) and refuse to build on any failure:

| Check | Why |
|---|---|
| PHP lint on the **lowest** PHP you support | XF 2.3 runs on PHP 7.2+. Typed properties (7.4), arrow functions (7.4), `match` (8.0), named arguments, nullsafe `?->`, union types and `str_contains()` all break 7.2 sites |
| Load every class against the real XF classes | Catches signature and visibility mismatches with parents, which are fatal when the class loads ([04](04-class-extensions-hooks.md)) |
| Every phrase you reference exists | A missing phrase renders its raw key to users |
| Every template compiles with XF's own compiler | Template syntax errors only show up when the page is rendered |
| Every template modification matches **exactly once** in its target, and the result compiles | Zero matches means the feature silently doesn't exist. Two matches means duplicated output |
| Less compiles | A Less error can 500 every page that includes the stylesheet |
| `_data/*.xml` is well formed and importable | For example, array options need `sub_options` ([01](01-shipping-versions-upgrades.md)) |
| Routes, listeners and class extensions point at classes that exist | A typo here fails at runtime only |
| Zip layout and `hashes.json` match the files | Stale hashes trigger file health warnings |

Release validators built this way grew to 1,000–2,500 checks per add-on and
caught real bugs in almost every release.

## Integration tests that run real XenForo code

Unit tests of your own helpers are not enough. The bugs live where your code
meets core.

- **Bootstrap the real XF app** against a throwaway database. An in-memory
  SQLite database covers most of the entity, service and controller stack
  quickly. MySQL inside a transaction that you roll back also works.
- **Run the real flows end to end:** a member posts and the listener fires;
  a member reports, a moderator warns and resolves, the reporter gets the
  alert; a guest registers, gets held, an admin approves.
- **Test every role that matters:** guest, member, moderator, admin, and the
  specific allowed user if a feature is restricted to named accounts.
- **Know what SQLite can't tell you.** Table creation and dropping in
  `Setup.php` use MySQL DDL. Run install and uninstall against real
  MySQL/MariaDB at least once per release.
- **Watch for per-process caching.** Some core services are cached for the
  life of the process (the registration user checker, for example), so their
  decisions leak between tests. A live forum handles one request per process,
  so reset these between tests rather than "fixing" production code.
- **Prove the tests can fail.** Break the code on purpose (invert a
  condition, skip a call) and confirm a test goes red. Suites that couldn't
  fail turned up more than once.

## Upgrade-path tests

The upgrade path is where releases break, so test it deliberately:

1. Install the **oldest version still in the wild**, then seed it with
   realistic data, including orphans (rows for deleted users or content).
2. Swap in the new files the way admins actually do it, then run the
   upgrade.
3. Also test a fresh install, uninstall (nothing should be left behind) and
   reinstall.

One upgrade test turned up a crash caused by a single leftover row that
belonged to a deleted member. A fresh-install test would never have hit it.

## Browser tests

For anything with UI or JavaScript:

- Headless Chrome at **phone width (about 390px) and desktop**, plus light and
  dark styles, and RTL if the forum uses it.
- Assert there are **no console errors and no horizontal scroll**, then look
  at the screenshots.
- Where behaviour depends on real interaction (human verification,
  once-only popups), test real input against synthetic events, and test that
  automation is rejected.
- Expect timing flakes when content re-renders under the pointer. Rerun
  before you "fix" the code.

## Hygiene on the test forum

- **Check what's actually installed.** One test forum was running an add-on
  version five releases behind the code being tested.
- **Leave it as you found it:** test users, chats, credits, caches. Note
  side effects you couldn't avoid. Installing an add-on on 2.3, for example,
  rebuilds the icon sprite files.
- **Never trigger live payments.** If a payment profile on the test board has
  live credentials, simulate the provider callback instead of calling the
  provider ([09](09-payments-credits-commerce.md)).
- **No PHP on the machine?** Install a local stack (XAMPP or similar) so the
  real checks can run. Load extensions for a single run with `php -d
  extension=zip …` instead of editing `php.ini`. A zip built by a
  non-PHP script skips every check above, so say so when you hand it over.

## An independent review pass finds real bugs

After the tests pass, have someone (or a separate agent) review the diff with
fresh eyes, specifically for race conditions, deletes and uninstalls that
happen mid-operation, and things that are "only lost silently". Reviews like
this regularly found five to nine real defects in add-ons whose tests were
already green.

## Report honestly

Say exactly what was run and what wasn't: "PHP linted, templates compiled,
integration tests passed on SQLite; install not run on MySQL; not seen in a
browser". Never promise "0 bugs". The admin uses this report to decide
whether to try it on staging first.
