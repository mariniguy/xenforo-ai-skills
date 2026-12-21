#!/usr/bin/env python3
"""Repository checks: local Markdown links, plugin manifests and skill headers.

    python scripts/check_repo.py
"""
import json
import os
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SKIP = {".git", "site", "site_src"}
problems = []


def markdown_files():
    for path in ROOT.rglob("*.md"):
        if not SKIP.intersection(path.relative_to(ROOT).parts):
            yield path


def check_links():
    count = 0
    pattern = re.compile(r'\]\(([^)\s]+)\)|(?:href|src)="([^"]+)"')
    for path in markdown_files():
        text = re.sub(r"```.*?```", "", path.read_text(encoding="utf-8"), flags=re.S)
        for match in pattern.finditer(text):
            url = match.group(1) or match.group(2)
            if re.match(r"(https?:|mailto:|#|\{\{)", url):
                continue
            target = url.split("#")[0]
            if not target or set(target) == {"."} and len(target) > 2:
                continue  # "..." is a placeholder in samples (and "exists" on Windows)
            count += 1
            if not os.path.exists(os.path.normpath(path.parent / target)):
                problems.append(f"broken link in {path.relative_to(ROOT)}: {url}")
    return count


def check_manifests():
    load = lambda name: json.loads((ROOT / ".claude-plugin" / name).read_text(encoding="utf-8"))
    plugin, market = load("plugin.json"), load("marketplace.json")
    versions = {plugin["version"], market["metadata"]["version"]}
    versions.update(entry["version"] for entry in market["plugins"])
    if len(versions) != 1:
        problems.append(f"version numbers differ between manifests: {sorted(versions)}")
    changelog = (ROOT / "CHANGELOG.md").read_text(encoding="utf-8")
    if f"## {plugin['version']}" not in changelog:
        problems.append(f"CHANGELOG.md has no entry for {plugin['version']}")


def check_skills():
    for folder in sorted((ROOT / "skills").iterdir()):
        text = (folder / "SKILL.md").read_text(encoding="utf-8")
        header = re.match(r"---\r?\n(.*?)\r?\n---", text, re.S)
        if not header:
            problems.append(f"{folder.name}: SKILL.md has no frontmatter")
            continue
        if not re.search(rf"^name:\s*{re.escape(folder.name)}\s*$", header.group(1), re.M):
            problems.append(f"{folder.name}: frontmatter name does not match the folder")
        if not re.search(r"^description:", header.group(1), re.M):
            problems.append(f"{folder.name}: frontmatter has no description")


links = check_links()
check_manifests()
check_skills()
for problem in problems:
    print("FAIL ", problem)
print(f"{links} local links checked, {len(problems)} problems")
sys.exit(1 if problems else 0)
