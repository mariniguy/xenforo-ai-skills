# 11 · Embeds, BB codes and user-generated content

> From a custom video-embed media site, mention-style "pills" rendered in
> posts, a rich document editor with revision history, AI output rendered
> safely inside forum pages, and automated "reply" blocks.
> Read with [docs/21](../docs/21-bbcode-media-editor.md).

## Media sites: let the browser do the fetching

Some built-in media sites fetch embed data (oEmbed) **from the forum server**
when a post renders. When the remote service rate-limits or blocks the
server, posts fall back to a bare link, and members see "embeds randomly
stopped working".

The approach that held up:

- **Embed the provider's own player directly in the page,** so nothing is
  fetched server-side when someone views a thread.
- **Recognise every link shape:** canonical, mobile, embed and short-link
  forms. Photo posts often use a different path from videos.
- **Short links hide the ID.** Resolve them once, when the post is saved, by
  following redirects **only to the provider's own hosts**, with a fallback
  lookup. If resolution fails, leave it as a normal link.
- **Size the frame to the player** you embed, and check for white space in
  light and dark styles. A guessed height either crops the player or leaves
  a gap.
- Core's **"Auto-embed media links"** option must be on for new posts to
  convert automatically. Say so in the README.

## Converting old content

When a new embed or tag should apply to existing posts, see the backfill
rules in [07](07-alerts-jobs-notifications.md#content-conversions-backfills).
In short: a re-runnable job that leaves the edit date alone, skips code
blocks and links that have their own text, and can be reversed on uninstall.

## Rendering custom inline elements

To render something like `@everyone` as a styled pill:

- **Extend the HTML BB code renderer,** and prefix every helper you add with
  your add-on's name ([04](04-class-extensions-hooks.md)). Two add-ons that
  both added an unprefixed "render pill" helper broke each other.
- **Don't render inside quotes, code or links.** Nesting rules matter as much
  as the pattern.
- **Mirror it in the editor:** offer the pseudo-name in mention suggestions
  to users who are allowed to use it, and only to them.
- **Keep the plain text meaningful.** Emails, search and the API see the raw
  text, so `@everyone` should still read correctly there.

## Internal links: embed vs unfurl

A link to your own forum embeds as a post preview only when it starts with
the exact **Board URL**. After a domain move, links using the old domain show
up as generic link cards. Update the Board URL and any links stored in
options.

## Rich text from users

For a document editor that accepts pasted rich text:

- **Sanitise on the server with an allow-list,** not in the browser. Store
  sanitised HTML only.
- **Browsers write legacy markup.** `execCommand` colours produce `<font>` tags.
  A strict sanitiser strips them, and members lose their colours on reload.
  Convert them to equivalent inline styles instead.
- **Paste from office suites** carries fonts, paragraph spacing, indents
  (including negative first-line indents), RTL direction and table cell
  colours. Decide what you keep, and test with synthetic paste HTML.
- **Images by URL** are requests to third-party hosts from every viewer. Store
  them when you can fetch them, with a timeout.
- **Revision history** ("who added, who removed") is a diff between saved
  versions. Store versions with the author and compute the diff server-side.
- **Concurrent editing:** without real-time merging, the last save wins. Say
  so, or lock the document while someone is editing.

## Rendering AI or other untrusted structured output

When a page renders text produced by a model (or any untrusted source) with
rich formatting:

- **Data, never code.** Let the model emit data blocks (for example JSON in a
  fenced `chart` block) that your renderer turns into SVG. Never evaluate
  anything it writes.
- **Compute numbers yourself where accuracy matters.** For curves that follow
  a formula, have the model name the inputs and calculate the values in your
  code. A chart drawn from invented numbers looks authoritative.
- **Test the renderer against injection** through every field: titles,
  labels, JSON values, maths.
- **Fetch third-party resources server-side** (for example structure images
  or metadata), so visitors' browsers don't contact those hosts. **Cap the
  cache**, by file count and with a cron purge, so an endpoint that accepts
  arbitrary names can't fill the disk.
- **Degrade gracefully:** bad JSON or an unknown name shows a readable
  message plus the source, never a broken page.
- **Keep the tag set small.** Every formatting tag you teach the model costs
  prompt tokens on every message, and mid-sized models use a few simple tags
  reliably but get sloppy with many.

## Automatic messages under a thread

When the brief is "every new thread in forum X gets a message under the first
post":

- Decide whether it should be a **real post** (it bumps the thread, counts as
  a reply, appears in search) or a **reply-styled block** rendered by a
  template modification (no side effects, applies to old threads too, and
  one option updates it everywhere). Owners usually want the second, so
  ask.
- If it links to a featured thread, paste a plain internal link and let core
  unfurl it, instead of hand-building an embed.
- **Ask before adding reactions** from a staff account automatically. A staff
  "like" on every new thread reads as an endorsement.
