# 04 · Class extensions and hooks that coexist

> Your add-on is never alone. On a real forum, five other add-ons extend the
> same core classes, and some of them were written by you.

## XFCP stacking: your parent may be another add-on

XenForo chains every extension of a class: core ← add-on A ← add-on B ← add-on C.
The order depends on what's installed and on execution order, so you don't
control it.

Two consequences bit us in production:

- **Added helper methods share one namespace.** Two of our own add-ons
  extended the same BB code renderer and each added a helper with the same
  name. One pair had different signatures, which is a fatal error when the
  class loads. The admin got an error the moment they enabled the second
  add-on. Five other pairs had matching signatures, which is worse: no error,
  and whichever class stacked last silently replaced the other's logic. One
  feature never worked, and nobody could tell.
- **The fix is a naming rule:** every method or property that you *add* (not
  override) gets a vendor-and-add-on prefix: `vendorAddOnRenderPill()`, not
  `vendorRenderPill()` or `renderPill()`. Treat it like option IDs, which
  already carry the prefix.

Overrides of core methods are fine to share. Each one calls `parent::` and
the chain runs through all of them.

## Overriding: match the parent exactly

- **Same visibility, parameters, defaults and return type.** PHP refuses to
  load the class otherwise. The error appears only when the class is first
  used, so one route 500s and everything else looks fine.
- **Always call `parent::`** unless you're deliberately replacing behaviour,
  and then say so in a comment.
- **Prefer the hook XenForo gives you over the entry point.** Controllers:
  `preDispatch()` is public and does framework work, so override the
  protected `preDispatchController()` instead. Entities: `_preSave`,
  `_postSave`, `_postDelete`. Services: their `setup…` / `_validate` /
  `_save` style methods.
- **Never narrow a parameter type.** Handlers and many core methods take a
  generic `Entity $entity` or an untyped `$id`; writing
  `canViewContent(Item $item)` or `getContent(int $id)` is a fatal
  "must be compatible" error. Keep the parent's type and add a
  `/** @var Item $entity */` hint inside the method.
- **Don't add return types the parent doesn't have.** PHP allows it, but the
  next add-on that extends the same class without one now fails to load.
- **Verify the signature in the real 2.3 source** before you write the
  override ([02](02-verification-testing.md)).

## Class names in strings: single quotes or `::class`

In a double-quoted PHP string, a backslash can start an escape:
`"\XF\Entity\User"` turns `\XF` into byte 0x0F, and `\n`, `\t`, `\r`, `\v`,
`\f`, `\e` and `\0` do the same to namespaces that start with those letters
(`"\Vendor\news"` contains a newline). The result is a "class not found" with
a garbled name, or a generated file full of odd bytes. Write class names as
`'XF\Entity\User'`, `\XF\Entity\User::class`, or the short form `'XF:User'`.
The same trap applies when a script or shell heredoc *writes* PHP for you:
check the output file, not the script.

## Never let side work break core flows

If your code runs inside login, registration, two-step verification, posting,
the report centre or user deletion, it must not throw.

What happened: an add-on cleaned up its own rows when a user was deleted. On
one site an upgrade had been skipped, so one of its tables didn't exist. The
cleanup threw, and **no admin could delete any user** until it was fixed.

Rules that came out of it:

- Wrap add-on work inside core flows in `try` / `catch`, log it with
  `\XF::logException()`, and let the core flow continue.
- Where a check could fail (permissions, protected-member rules), **fall back
  to core's own answer** on error. A broken add-on then behaves like no
  add-on, not like a locked door.
- Move non-urgent cleanup out of the hot path. A daily cron sweep that
  removes rows for deleted users is safer than a delete hook, and each failed
  step can be logged and skipped.

## Entity lifecycle patterns

- **Run on create and on meaningful edits.** Checks that only run on insert
  are bypassed by posting something clean and editing the bad part in later.
  Use `isInsert()` together with `isChanged('message')` (or whichever field
  matters).
- **Fire once when content becomes visible.** Content held for approval
  becomes visible later, so trigger on the state change (moderated → visible),
  and store a marker so approving it again (unapprove, re-approve) doesn't
  run your action twice.
- **Never block the user's save on a side effect.** If posting an automatic
  reply or sending an alert fails, the member's own post must still save.
  Log the failure, and make sure a failure can't permanently mark the thread
  as "done".

## Work after the request

- `\XF::runOnce($key, $closure)` runs after the controller finishes and after
  jobs, **outside** entity transactions. Use it for work that should happen
  once per request and must not join the current transaction.
- Anything big (thousands of rows, many alerts, HTTP calls) belongs in a job
  ([07](07-alerts-jobs-notifications.md)).
- PHP closures capture variables **by value**. Changing a captured variable
  later has no effect unless you capture it by reference (`use (&$x)`).

## Cross-cutting checks with listeners

- `controller_pre_dispatch` / `controller_post_dispatch` see **every**
  controller, including other add-ons'. That's the right place for limits
  that must hold everywhere, such as counting how many IP-address pages a
  staff member opens in ten minutes.
- `visitor_setup` can adjust the visitor **in memory** for one request. For
  example, flag an administrator as a moderator so core shows them the
  moderator menus. Never persist that change.
- `templater_template_post_render` can append output to a rendered template
  without matching template text. Use it when output must survive any theme
  ([05](05-templates-styles-ui.md)). XenForo 2 has no template hooks
  (`<xf:hook>` / `template_hook` were XenForo 1).
- `templater_global_data` (`$app, array &$data, $reply`) runs once per page,
  after the visitor's style has been chosen. Use it for a value every
  template needs, or to adjust something per style, instead of a template
  modification on `PAGE_CONTAINER`.
- **Template event hints are `type:template`** (`public:thread_view`, or
  `public:template:macro` for macros). A bare `thread_view` never matches, so
  the listener silently never runs.

## Shared storage: namespace your keys

Simple cache and data registry keys are global. A widget that cached its
results under a generic key **overwrote another add-on's saved data** on the
same forum. Prefix every key with your add-on ID, and give each feature its
own key.

## Identity and trust

- **Check roles from the user record** (`is_admin`, `is_moderator`,
  `is_staff`, `is_super_admin`), never from anything a member typed. "I'm
  staff" in a post body must change nothing.
- **Keep ID lists clean.** When a member on one of your user lists is deleted
  or merged, remove their ID in a delete/merge hook. Stale IDs make lists
  confusing at best, and at worst hand rights to the wrong account.
- **Use core helpers for anything security-shaped.** Core's redirect helpers
  already reject foreign hosts, newlines and `user@host` tricks, so pass
  return URLs through them instead of writing your own check.
