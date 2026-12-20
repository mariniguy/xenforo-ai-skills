# Contributing

Accuracy is the whole point of this repository. An agent that trusts a
wrong statement here will write wrong code with confidence.

## Reporting a mistake

Open an issue with:

1. **Your XenForo version** (for example 2.3.8).
2. **What the docs or playbook say**, with a link to the line.
3. **What XenForo actually does**, ideally naming the core file and method
   that shows it (`src/XF/...`).

## Adding to the playbooks

Playbook entries are lessons from real add-ons on real forums. A good entry:

- describes a **symptom** someone could recognise ("upgrade ran but the
  table is missing"), its **cause**, and the **fix**;
- states core behaviour only after checking it in the XenForo source;
- is written as a general pattern, using `Vendor/AddOn` placeholders;
- contains **no code from private add-ons, no site names, no credentials and
  no member data**.

## Changing a skill

The `SKILL.md` descriptions decide when an agent loads each skill. Keep them
specific (the words people actually type when they hit the problem), and keep
the task → file index in `skills/xenforo-addon-dev/SKILL.md` in step with any
new or renamed file.

## Style

Plain, direct English. Short paragraphs, tables for lookups, one idea per
bullet. Say what something does, and why it matters, in that order.
