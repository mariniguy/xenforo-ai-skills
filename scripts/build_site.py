"""Assemble the docs site source (site_src/) from the repository and write
mkdocs.gen.yml with the navigation. Run from anywhere:

    python scripts/build_site.py && mkdocs build -f mkdocs.gen.yml
"""
import os
import pathlib
import re
import shutil

ROOT = pathlib.Path(__file__).resolve().parent.parent
SRC = ROOT / "site_src"
REPO = "https://github.com/mariniguy/xenforo-ai-skills"
BRANCH = "master"
DIRS = ["assets", "docs", "playbooks", "cheatsheets", "skills", "examples"]
# MkDocs skips a top-level templates/ folder, so the CLAUDE.md template is
# published under template/ instead.
RENAMED = {"templates/CLAUDE.md": "template/CLAUDE.md"}
FILES = ["xenforo.md", "CHANGELOG.md", "CONTRIBUTING.md"]
KEEP_SUFFIXES = {".md", ".svg", ".png", ".css"}


def fix_target(target, file_dir):
    """Point links the site can't serve (folders without a README, non-Markdown
    files) at GitHub instead; leave everything else alone."""
    if re.match(r"^(?:[a-z][a-z0-9+.-]*:|#|/)", target):
        return target
    path, sep, anchor = target.partition("#")
    if not path:
        return target
    full = (file_dir / path).resolve()
    try:
        rel = full.relative_to(ROOT).as_posix()
    except ValueError:
        return target
    if not full.exists():
        return target
    if rel == "README.md":
        return target.replace("README.md", "index.md")
    if rel in RENAMED:
        site_file = SRC / RENAMED[rel]
        site_dir = SRC / file_dir.relative_to(ROOT)
        return pathlib.Path(os.path.relpath(site_file, site_dir)).as_posix() + (sep + anchor if anchor else "")
    if full.is_dir():
        if (full / "README.md").exists():
            return target
        return f"{REPO}/tree/{BRANCH}/{rel}"
    if full.suffix in KEEP_SUFFIXES:
        return target
    return f"{REPO}/blob/{BRANCH}/{rel}" + (sep + anchor if anchor else "")


def transform(text, file_dir):
    text = re.sub(r"\]\(([^)\s]+)\)", lambda m: "](" + fix_target(m.group(1), file_dir) + ")", text)
    text = re.sub(r'href="([^"]+)"', lambda m: 'href="' + fix_target(m.group(1), file_dir) + '"', text)
    # let Markdown inside <details> render on the site, as it does on GitHub
    text = re.sub(r"<details>", '<details markdown="1">', text)
    # GitHub prefixes "-" to anchors of headings that start with an icon;
    # the site's anchors don't have it.
    text = re.sub(r'(href="|\]\()#-', r"\1#", text)
    return text


def title_of(path):
    text = path.read_text(encoding="utf-8")
    text = re.sub(r"\A---\n.*?\n---\n", "", text, flags=re.S)
    m = re.search(r"^# (.+)$", text, re.M)
    title = m.group(1) if m else path.stem
    return re.sub(r"[`*]", "", title).strip()


def main():
    if SRC.exists():
        shutil.rmtree(SRC)
    SRC.mkdir()
    for d in DIRS:
        shutil.copytree(ROOT / d, SRC / d)
    for f in FILES:
        shutil.copy2(ROOT / f, SRC / f)
    for src, dest in RENAMED.items():
        (SRC / dest).parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(ROOT / src, SRC / dest)
    # The README has no H1 (the banner carries the title). Give the home page a
    # visually hidden one so Material doesn't print "Home" above the banner.
    home = "# XenForo Skills for AI { .home-title }\n\n" + (ROOT / "README.md").read_text(encoding="utf-8")
    (SRC / "index.md").write_text(home, encoding="utf-8")
    shutil.copy2(ROOT / ".claude-plugin" / "icon.png", SRC / "assets" / "icon.png")

    for md in SRC.rglob("*.md"):
        original_dir = ROOT / md.parent.relative_to(SRC)
        md.write_text(transform(md.read_text(encoding="utf-8"), original_dir), encoding="utf-8")

    def section(folder, overview="README.md"):
        items = []
        if (ROOT / folder / overview).exists():
            items.append(("Overview", f"{folder}/{overview}"))
        for p in sorted((ROOT / folder).glob("*.md")):
            if p.name != overview:
                items.append((title_of(p), f"{folder}/{p.name}"))
        return items

    nav = [
        ("Home", "index.md"),
        ("Skills", [
            ("Build: xenforo-addon-dev", "skills/xenforo-addon-dev/SKILL.md"),
            ("Debug: xenforo-debug", "skills/xenforo-debug/SKILL.md"),
            ("Ship: xenforo-release-check", "skills/xenforo-release-check/SKILL.md"),
        ]),
        ("Lessons (playbooks)", section("playbooks")),
        ("Reference docs", section("docs")),
        ("Cheatsheets", section("cheatsheets")),
        ("Examples", section("examples") + [("Demo/Portal known issues", "examples/demo-portal/KNOWN-ISSUES.md")]),
        ("Everything in one file", "xenforo.md"),
        ("Project", [
            ("CLAUDE.md template", "template/CLAUDE.md"),
            ("Changelog", "CHANGELOG.md"),
            ("Contributing", "CONTRIBUTING.md"),
        ]),
    ]

    def emit(items, indent):
        lines = []
        for title, target in items:
            label = '"' + title.replace('"', "'") + '"'
            if isinstance(target, list):
                lines.append(f"{indent}- {label}:")
                lines += emit(target, indent + "    ")
            else:
                lines.append(f"{indent}- {label}: {target}")
        return lines

    gen = ["# Generated by scripts/build_site.py. Do not edit.", "INHERIT: mkdocs.yml", "nav:"] + emit(nav, "  ")
    (ROOT / "mkdocs.gen.yml").write_text("\n".join(gen) + "\n", encoding="utf-8")
    pages = sum(1 for _ in SRC.rglob("*.md"))
    print(f"site_src: {pages} Markdown pages; nav written to mkdocs.gen.yml")


if __name__ == "__main__":
    main()
