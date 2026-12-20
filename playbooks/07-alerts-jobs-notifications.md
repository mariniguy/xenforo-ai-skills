# 07 · Alerts, jobs and notifications at forum scale

> From building forum-wide pings, follower tagging, automatic replies with
> alerts, and background conversions of old content.

## Jobs don't run on their own

XenForo's job queue runs when visitors load pages: the page triggers the job
runner. On a quiet forum, or at night, queued work waits.

- For anything time-sensitive, the forum needs a server cron that runs the
  queue every minute:

  ```
  * * * * * php /path/to/xenforo/cmd.php xf:run-jobs --max-execution-time=55
  ```

- Tell the admin this in the README. "Alerts arrive late" is almost always a
  missing cron, not a bug.

## Sending to everyone

Alerting every account on a big forum is a job, never a loop in the
request:

- **Batch it** (500 recipients per job run worked well), keep a cursor, and
  store progress (state, sent count, completed date) so you can answer "is it
  still sending?".
- **Make each batch idempotent.** Skip recipients who already have *this*
  alert for *this* content, so a retried batch never double-sends.
- **Decide how you dedupe against core's alerts, and say so.** Members who
  watch the thread or forum, or who were quoted or mentioned, already get a
  core alert for the same post. If your send skips them to avoid two alerts,
  your most active members never see your alert, and the owner reports that
  "it doesn't reach everyone". Our final rule: send to everyone except the
  author, and have core's own notifier skip people who already have ours.
- **Don't wait on other jobs forever.** If you wait for core's notification
  job before sending, cap the wait (30 minutes, say). A stuck job elsewhere
  must not block yours indefinitely.

## Why didn't X get the alert?

Work through these in order. Each was the real answer at least once.

1. **They got core's alert instead** (watch, quote, mention) and your send
   deduplicated against it. Check `xf_user_alert` for their user ID and the
   content ID, and look at `action`.
2. **They can't view the content.** Alerts for content the recipient can't
   see are hidden. Accounts awaiting email confirmation or approval have
   guest permissions ([06](06-permissions-moderation-privacy.md)). To reach
   everyone, the content must be in a forum guests can view.
3. **The job hasn't run yet.** Check `xf_job`. See the cron above.
4. **Push vs alert:** push only reaches members who enabled it in that
   browser. Banned members get no push. Members ignoring the sender may not
   get push. The on-site alert can still be there.
5. **Your own filters:** an inactivity cut-off, an allow-list, a cooldown.

Give the admin these checks as read-only queries with the meaning of each
result spelled out ([03](03-debugging-symptoms.md)).

## Deleting things that sent many alerts

- **Delete their alerts in the background.** A moderator deleting one forum-wide
  ping should not trigger a 100,000-row delete inside their request. Queue a
  cleanup job that removes alerts in chunks (1,000 at a time).
- **Content deleted mid-send:** stop sending immediately and clean up what was
  already sent.
- **Add-on uninstalled mid-send:** uninstall steps must cancel pending jobs
  and remove sent alerts, so nothing is left pointing at a handler that no
  longer exists.
- **Thread moved mid-send** can still produce a duplicate for watchers of the
  new forum. Document small gaps like this rather than hiding them.

## Automatic replies and system alerts

- **Post as a configurable account.** Default to an obvious one, but make it
  an option, and give the admin time to change it before anything is sent in
  bulk. One add-on delayed its first backfill job by 15 minutes after install
  for exactly this reason.
- **One per thread, ever.** Store a marker. Approval, unapproval and
  re-approval must not produce a second reply or alert.
- **Replace, don't duplicate.** If your alert supersedes core's "replied to
  your thread" alert, suppress core's for that case, so the member gets one
  alert.
- **Push payloads need text and a link.** One version would have sent blank
  pushes. Test the push payload, not only the on-site alert.
- **Backfills are gentler:** alert existing content without push, so phones
  don't light up with 200 notifications at once.

## Re-runnable maintenance jobs

Any job that converts or backfills data should be:

- **Safe to run again:** it only touches rows that still need it.
- **Started automatically on install or upgrade,** and also
- **Available under Admin CP → Tools → Rebuild caches,** so the admin can rerun
  it after moving content, adding a forum, or a failed run. That page posts a
  job class to the job manager, which runs it only if the job's
  `canTriggerByChoice()` returns true. Add your entry to the page with a
  template modification.

Remember that a zip at the **same version** doesn't count as an upgrade, so
an install-time job won't run again. Bump the version, or start the job from
Rebuild caches.

## Content conversions (backfills)

When converting old posts (for example, turning bare links into embeds):

- Convert posts, conversation messages, profile posts and comments. Leave
  alone anything inside code and plain blocks, and links that have their own
  text.
- **Don't touch the edit date** and don't write a moderator log entry. It's
  maintenance, not an edit.
- **Make uninstall reversible:** convert your custom tags back to stock
  markup, so no post is left showing a broken tag.

## Mentions and pseudo-users

Features like `@everyone` or `@followers`:

- **Reserve the names** so nobody can register as "everyone" or "followers",
  and filter them out of member search and mention suggestions.
- **Ignore them inside quotes, code and links.** Quoting someone's ping must
  not ping again.
- **Edits never ping.** Otherwise one edit spams the whole forum.
- **Restrict who can use them** with an allow-list of user IDs, plus cooldowns
  and daily limits for anyone who isn't staff. Respect the flood-check
  bypass permission.
- If a user on the allow-list is removed, their pending (unapproved) tagged
  posts must not send when they're later approved.
