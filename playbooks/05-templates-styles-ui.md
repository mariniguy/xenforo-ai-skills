# 05 · Templates, styles and UI on real themes

> The default style is not what your users run. Every lesson here comes from
> something that worked locally and was invisible, broken or ugly on a
> customised live theme.

## Template modifications are fragile. Plan for it

A template modification is a search-and-replace on template text. It fails
silently when:

- the live style has its **own customised copy** of the template, with
  different text;
- the anchor text changed between XenForo versions;
- the target template doesn't exist in this version (an add-on once targeted
  a `footer` template that 2.3 doesn't have, and the release checker caught
  it).

What works:

- **Small, stable anchors.** Match a distinctive tag or attribute, not three
  lines of markup.
- **Check that it matches exactly once** in the release gate, against the
  real template of your target version ([02](02-verification-testing.md)).
- **Admin CP → Appearance → Template modifications** shows each
  modification's status and log. That's the first place to look when a
  feature "isn't there".
- **For anything that must load on every page** (a tracking script, a beacon,
  a global overlay), don't depend on template text at all. Append the output
  from PHP with a `templater_template_post_render` listener or similar. A
  human-verification script that relied on a modification never loaded on
  the live theme. The PHP-injected version did.

## Phrases

- `phrase('literal_name')` needs a literal name. When the name is computed
  (labels in a loop, a status mapped to a phrase), use
  `phrase_dynamic($name)`.
- Put user-facing text in phrases, not hardcoded English. Admins edit
  wording in Admin CP → Appearance → Phrases. Prefix them all with
  `vendor_addon_` so they're easy to find.
- If one sentence has a separately styled part (a badge, a kicker), give that
  part its own phrase instead of splitting HTML around it.

## Navigation tabs

- **"Put it after tab X":** at install, read tab X's display order on *this*
  site and slot in after it, shifting later tabs if there's no gap.
  Hardcoded numbers land in the wrong place on every forum but yours.
- **"Put it last":** use a high display order (for example 10000) so tabs that
  other add-ons add later still land before it. If something already sits
  past that, go after it.
- **Move it once.** Only reposition a tab in the install step or in one
  specific upgrade step. After that, the admin's arrangement wins.
- **Icons:** the navigation editor has no icon field and `xf_navigation` has
  no icon column. Two ways that work:
  - Core's `nav_link` macro renders `$nav.icon` when an entry has one, so a
    `navigation_setup` listener can set it:
    `$navigationFlat['yourNavId']['icon'] = 'fa-trophy';` (check `isset()`
    first). The flat list holds references into the tree, so this reaches
    the rendered tab. Reference the same icon literally in a template too,
    or it may be missing from 2.3's sprite (below).
  - Many themes draw tab icons themselves with a Less rule keyed on
    `data-nav-id`. Look at how the live theme does its other tabs and copy
    that, so yours matches their weight and colour, including in the phone
    menu.
- **Re-imports keep the admin's layout.** When your add-on's navigation is
  imported again (every upgrade), XenForo never overwrites `display_order`
  or `enabled` on an existing entry, and an entry the admin edited keeps its
  parent, type and link. Changing `navigation.xml` will not move an
  installed tab: do that in a setup step, once.

## Icons in 2.3

XenForo 2.3 renders icons from an SVG sprite built from **detected icon
usage**. An icon whose name is assembled at runtime may not be in the sprite,
and renders as an empty box. Reference icons literally in templates or style
properties, and test the page after a fresh install.

## Layouts that survive custom themes

- **Don't rely on optional containers.** One panel put its menu in core's
  side-navigation area. The live theme didn't render that area, so every
  page of the panel had no menu at all. Build the navigation into your own
  page template.
- **Use style properties** (`@xf-…`) for colours, borders and radii, so the
  feature follows the theme and its light/dark variants.
- **Cards with their own background** (popups, banners) must also set their
  own text colour. Otherwise a theme can put black text on your dark card.

## Sidebars on phones

On narrow screens XenForo moves the sidebar **below** the main content, so a
sidebar widget ends up at the very bottom of a phone page.

Options, depending on what the owner wants:

1. Accept it. It's where every other sidebar block goes, and it's often what
   the owner actually prefers once they see the alternative.
2. Ship two widget instances, one in the sidebar for wide screens and one in
   a top position for phones, each with a "show on" option, switching at the
   **same breakpoint the theme uses**.

Ask before pinning anything to the top of a phone layout.

## Widgets

- **Cache what's shared, filter what's personal.** Cache the ranked list of
  IDs globally, then apply each viewer's permissions at render time: private
  forums, deleted content, ignored members.
- **Empty settings fields** arrive as `0` or `''`. Validate them and fall back
  to the default instead of saving a zero.
- **Install the widget where the owner expects it.** Place it relative to an
  existing widget by reading that widget's position and display order. Do
  this on install only.

## Overlays, popups and notices

- **Once really means once.** For members, record "seen" on the server so it
  doesn't come back on their phone. For guests, use local storage with a
  cookie fallback. Mark it seen when it *appears*, not when it's closed.
- **Never stack.** Wait while another overlay or the mobile menu is open,
  while the user is typing, and while the tab is in the background. Don't
  show it on the login or register pages.
- **A "round" number** in options lets the admin show a changed notice to
  everyone once more.
- **Interrupting readers costs you.** A full-screen popup immediately after
  someone lands from search annoys them, and on mobile it can hurt search
  ranking. Prefer the second page view or a scroll threshold, and record
  impressions and clicks so changes can be judged on numbers.
- Respect `prefers-reduced-motion`. Keep form inputs at **16px or larger**,
  or iOS zooms the page when someone taps them.

## Right-to-left

XenForo's Less flips `left`/`right` properties automatically for RTL
languages, and accepts `-ltr-` / `-rtl-` prefixed properties for the cases it
can't guess (for example, mirroring an arrow with `-rtl-transform`). Check RTL
screenshots for arrows and icon positions.

## UI instead of fake content

When the brief is "make it look like a reply at the top of every thread",
render a reply-styled block with a template modification instead of creating
real posts. It doesn't bump threads, inflate reply counts or clutter search
and What's new. It shows on old threads too, and changing the text in one
option updates it everywhere.

## Pages for hidden features

If a feature must be invisible to everyone except named accounts:

- return **not found** (not "no permission") on every route, including AJAX
  endpoints, so its existence isn't revealed;
- hide the navigation entry and any store items;
- the Current visitors list shows "Viewing unknown page" for controllers
  without activity details, which is what you want here;
- keep the feature's name out of public asset paths.
