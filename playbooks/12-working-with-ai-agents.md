# 12 · Working with an AI agent on XenForo add-ons

> How the add-ons behind these playbooks were actually built: one forum owner
> and an AI coding agent, 36 add-ons, well over a hundred releases. This page
> is for both sides of that conversation.

## For the agent

### Before writing code

1. **Load this reference first.** Read the matching `docs/` file and the
   playbook for the subsystem. Most mistakes in the transcripts were API
   guesses that the docs already answered.
2. **Look at the owner's existing add-ons.** Copy their folder layout, build
   scripts, test harness, phrase prefixes and README style. A new add-on
   should look like a sibling.
3. **Find a local XenForo install** of the target version and grep it before
   calling core methods ([02](02-verification-testing.md)). If there isn't
   one, say so at the start, not at the end.
4. **Check what's live.** Which version of this add-on does the site run? Which
   domain is the Board URL? Which theme? Several fixes went to the wrong
   assumption (an old domain in docs, a test forum five versions behind).

### Interpreting requests

- **Ambiguous words get one short question or a stated assumption.** "Make a
  like message" could mean a message or a Like. "Pop up more" could mean
  bigger or more often. Build the likely reading, and say which reading you
  picked and how to switch.
- **Owner decisions are flagged, not buried:** which account posts automated
  messages, dates that conflict ("end of 2027" vs "the 2026 winner"),
  anything legal or payment-related.
- **Don't hardcode the domain, IDs or usernames.** Read the Board URL, look
  users up by name once and store the ID, and make forum and thread targets
  options.

### Building

- **Small, verified steps beat a big bang.** Get one flow working end to end,
  then add features.
- **Keep token use proportionate.** Owners repeatedly asked for no swarms of
  agents and no busywork. Spend effort on checks that catch real bugs (the
  release gate, integration tests of core interactions, upgrade-path tests),
  not on boilerplate tests of trivial helpers.
- **Back up before destructive work.** Before rebuilding or deleting an
  existing add-on, copy its files and dump its tables.
- **Never put secrets in code, `_data`, zips or READMEs**, even if the owner
  pasted them into chat. Tell them where to enter them in the Admin CP. If a
  secret was pasted, suggest rotating it.

### Handing over a release

Every handover message had the same parts, because owners asked for them:

1. **The zip path** and the exact install route ("Admin CP → Add-ons →
   Install/upgrade from archive, upload over the current version").
2. **What changed,** in the owner's language, not class names.
3. **What was tested and what wasn't.** "Not run on MySQL", "not seen in a
   browser", "no PHP on this machine".
4. **Decisions for the owner** and defaults you picked.
5. **Old zips removed** (or listed) so the wrong one can't be uploaded.
6. **Version bumped,** so the upgrade actually runs.

### When something breaks after release

- Ask for the **exact error text** from the server error log, not the browser's
  generic 500 page ([03](03-debugging-symptoms.md)).
- Explain **why it failed last time** in a sentence when you ship the fix.
  Owners asked for this explicitly.
- If the bug is in a file shared by two add-ons (a naming collision, a shared
  cache key), fix **both** and ship both zips.

## For the owner

- **Say what "done" means:** "zip I can upload", "tested on my local board",
  "don't change the UI".
- **Paste errors whole,** from Admin CP → Logs → Server error log, including the
  file and line.
- **Upload over the old version and click Upgrade.** Never uninstall first.
  That deletes the add-on's data.
- **Keep a staging copy** of the forum. Most "it broke live" moments would
  have been ten-second fixes on staging.
- **Set up the job cron** (`xf:run-jobs` every minute) once. Many "it's slow"
  and "alerts are late" reports disappear.
- **Don't paste secrets** into chat. If you did, rotate them.

## Prompt starters that worked

- "Load the XenForo skill, look at my existing add-ons in this folder, then
  build an add-on that … Make a release zip I can upload."
- "This error appears when I …: *paste from server error log*. Find the cause
  in the code and in the XenForo source, fix it, bump the version and
  rebuild the zip."
- "Before changing anything, tell me how this add-on decides …"
- "List improvements we could make, best first. Don't build any yet."
