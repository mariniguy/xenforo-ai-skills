# Known issues in this example

This example was hand-written, not exported from a running XenForo install.
Running the `xenforo-release-check` skill on it found problems, and the ones
below were confirmed against the XenForo 2.3.8 source. **Read the PHP classes
for structure, but don't copy the `_data/` XML or the template.**

| File | Problem | What's correct |
|---|---|---|
| `_data/*.xml` | Hand-written in the wrong shape (for example, `routes.xml` uses child elements), so they won't import | Create routes, options, permissions, phrases and templates in the Admin CP with development mode on, then run `php cmd.php xf-dev:export --addon Demo/Portal` |
| `templates/public/demo_portal_view.html` | XenForo doesn't read templates from this folder | Templates ship in `_data/templates.xml`, written by the export |
| `templates/public/demo_portal_view.html` | Uses `<xf:navigation>` and `<xf:token />`, which aren't tags, `<xf:widget-pos>` instead of `<xf:widgetpos>`, and `per-page` instead of `perpage` | `<xf:form>` adds the CSRF token itself; use `<xf:widgetpos>` and `perpage` |
| `Pub/Controller/Portal.php` | `preDispatchController(string $action, …)` adds a parameter type the core method doesn't have, which is a fatal error on PHP 8 | Match core: `preDispatchController($action, ParameterBag $params)` |
| `XF/Entity/Thread.php`, `XF/Service/Thread/*.php` | Overrides add return types (`getStructure(): Structure`) that the core methods don't declare. If another add-on extends the same class after this one without the return type, PHP refuses to load it and every thread page fails | Keep the core signature exactly: `getStructure(Structure $structure)` |
| `Repository/FeaturedThread.php` | Only filters on `discussion_state`, so threads from forums the visitor can't see are listed | Filter the results with `canView()` before showing them |
| `_data/code_event_listeners.xml` | Points at `Listener::serviceSetup` and a `service_setup` event; neither exists | Register only events and methods that exist |
| `addon.json` | `version_id` `1000010` is 1.0.0 Alpha, but `version_string` says 1.0.0 | `1000070` for 1.0.0 stable |

A rebuilt example, exported from a real XenForo 2.3 install, will replace this one.
