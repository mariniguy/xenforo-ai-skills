# 08 · Anti-spam, abuse and bots

> From an anti-attack add-on that went through nine releases after a mass
> sign-up attack, a database-leak guard, scam-DM warnings, duplicate-account
> detection, and a guest counter that ignores scrapers.

## Scores beat rate limits

The first version locked down sign-ups and held anyone posting fast. Real
members got caught within a day, and the owner asked for it to be loosened
twice. What finally worked:

- **Score each post, DM and sign-up from members who aren't trusted yet.**
  Being busy is never enough on its own to hold someone.
- **Trust is earned by time *and* activity** (for example 7 days and 20 posts).
  Staff are never scored.
- **Two thresholds:** at the lower one the post waits for approval and the
  account stays active. At the higher one the account goes to the approval
  queue too, along with that day's posts and any other new accounts that
  posted the same text.
- **Hold, don't ban.** Everything goes into core's approval queue, where a
  human decides. Approving an account releases everything held with it, and
  doesn't resend the welcome message.
- **Explain every score.** Log each hold with its reasons and points
  ("same text as 3 other new accounts (+135)").

## The signals that actually caught spam

In order of usefulness, after tuning on a real forum:

1. **Repeated text:** the same message posted again, or the same message from
   several new accounts (bot farms). Normalise before comparing: case,
   numbers, punctuation and links don't make a copy new, and quoted text
   doesn't count.
2. **The same website pushed again and again.**
3. **Link shorteners, crypto wallet addresses** and an admin-editable list of
   phrases that never appear in normal conversation.
4. **Sign-up patterns:** several sign-ups from one IP or network in a short
   window, disposable email domains, numbered usernames or emails
   (`name1`, `name2`, …).

Signals that caused false positives on a trading-heavy community, and ended
up scoring zero or nearly zero: prices, sales talk, all-caps and `!!!`,
decorative Unicode, emoji, link-in-bio pages, and a handful of links.
Communities differ, so make every weight an option.

## Normalise text the way a human reads it

Spammers dodge filters with formatting. Decode before you check anything:

- Fancy letters (mathematical bold and script, full-width, circled, small
  caps, enclosed letters) become plain letters.
- Cyrillic or Greek **look-alikes inside Latin words** become Latin. Leave
  real Russian or Greek sentences alone.
- Spaced or dotted letters get joined (`t e l e g r a m`, `w.h.a.t.s.a.p.p`).
- Written-out addresses get rebuilt (`shop dot com`, `shop(.)com`,
  `me (at) mail`).
- Zero-width characters and combining marks (zalgo) are dropped, and
  leetspeak is decoded for keyword checks.

Then **compare the decoded text with the original.** A link, contact handle
or banned phrase that only appears after decoding is a strong signal, because
nobody writes their own contact details that way unless they're dodging a
filter. Decorative writing on its own should cost nothing.

Also worth scoring: hidden text (transparent colour, tiny size) and **links
whose visible text shows a different domain** from their target.

## Where checks must run

- **Edits, not just new posts.** Posting something clean and editing the
  link in later is the most common bypass ([04](04-class-extensions-hooks.md)).
- **Signatures and profile fields** (about, website, location) for new members.
- **Attachments by file name,** and inside zip archives. Archives you can't
  open (rar, 7z) are "suspicious", not "clean".
- **Direct messages** can't be held for approval. You can only allow or
  refuse the send. A DM refused for spam should say little ("This can't be
  sent").

## Tools that make tuning possible

- **A "test a message" page** in the Admin CP: paste text, see the score and
  every reason, save nothing. Owners used it constantly.
- **Practice mode:** log what *would* have been held without holding anything,
  for a week, before switching on.
- **Allowed forums** (marketplace, classifieds) where listing-style content is
  fine, while repeats and disguises still count there.
- **Learn from decisions:** links and handles from rejected accounts go on a
  burned list, and approving content trusts its domains.

## Scam warnings instead of blocks

For DMs from new members that ask to move off the forum (messaging handles,
phone numbers), include wallet addresses, or use risky payment words
("friends and family", gift cards, pay first), show **the recipient** a
warning banner above the message. The sender never sees it, trusted members'
DMs never get one, and quoting a scam to warn someone doesn't trigger it.
Admins get a list page behind its own admin permission, because it shows
private messages.

## Data-leak guard

When a community is targeted by leaks of its own database:

- **"Sure" verdicts** (database files, SQL dumps of three or more statements,
  email:password lists, field dumps with password, hash or token keys)
  refuse the content and ban the poster. **"Suspicious" verdicts** refuse it
  and log it, with no ban.
- **A single spreadsheet is only suspicious** unless its name says leak, db or
  users. Otherwise every CSV upload bans someone.
- **Exempt staff by their real role only,** and give new accounts lower
  thresholds on list-based checks.
- **Log a summary, never the content.**

## Duplicate accounts

- A long-lived device identifier (a cookie, mirrored to local storage so
  clearing cookies alone doesn't reset it) links accounts used in the same
  browser. If one of them is banned, it's possible ban evasion.
- **Exclude staff by default,** or your own test accounts flood the queue.
- **File these as core reports,** one per pair, rather than running a
  separate risk-score queue. Owners found per-member risk scores confusing,
  and removed them in favour of plain reports.

## Counting real guests

Core counts every IP that loaded a page in the last 15 minutes and isn't a
known robot. Scrapers that pretend to be a browser, especially ones rotating
IPs, inflate "guests online" into the thousands. A verified-guest counter that
held up:

- **A small script for guests** pings the server once to say "a real browser
  showed this page". Make it fail-safe: on any error, show the core number.
- **Sign the ping.** Each guest page carries a short-lived token signed with
  the forum's secret and **carrying the IP core recorded for that page
  view.** Blind requests count for nothing, and a ping that arrives from a
  different IP still marks the right visitor. The IP mismatch (IPv4 vs IPv6,
  proxy and CDN routing, Wi-Fi to mobile data) was why live counts first
  showed almost zero.
- **Ad blockers block `navigator.sendBeacon` and URLs containing "beacon".**
  Use a plain same-origin `fetch` to a neutral path.
- **Reject automation:** `navigator.webdriver`, headless browsers, common HTTP
  tool user agents and empty user agents. A `<noscript>` image request counts
  visitors with JavaScript turned off.
- **Offer strictness levels:** lenient (counted when the page loads), standard
  (visible for about a second) and strict (needs real input). Lenient was the
  right default. Strict undercounted real readers who never touch the screen.
- **Output the script for every guest** so a page cache can't hide it, and
  make sure the CDN's real-IP setting in `config.php` is right, or every
  visitor looks like the CDN.
- Be upfront about the limits: several people on one IP count once, very
  quick exits are missed, and a bot built specifically to fake a real browser
  can get through. No guest counter is exact.
