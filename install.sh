#!/usr/bin/env bash
#
# Install XenForo Skills for AI as Claude Code skills.
#
# Installs three skills into .claude/skills/:
#   xenforo-addon-dev      full reference (SKILL.md, xenforo.md, docs/,
#                          playbooks/, cheatsheets/, examples/)
#   xenforo-debug          diagnose broken add-ons and forums
#   xenforo-release-check  the gate before a zip ships
# The last two read the reference inside xenforo-addon-dev.
#
# Usage:
#   ./install.sh                 # install for the current user (~/.claude)
#   ./install.sh --user          # same as above (explicit)
#   ./install.sh --project .     # install into ./.claude of a project
#   ./install.sh --project /path/to/your-xenforo-addon
#
# After installing, start Claude Code and ask it to build a XenForo add-on.
# It discovers the skills automatically.
#
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MAIN_SKILL="xenforo-addon-dev"
EXTRA_SKILLS=("xenforo-debug" "xenforo-release-check")

SCOPE="user"
PROJECT_DIR="."

usage() {
  grep '^#' "$0" | sed 's/^# \{0,1\}//'
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --user)    SCOPE="user"; shift ;;
    --project) SCOPE="project"; PROJECT_DIR="${2:-.}"; shift 2 ;;
    -h|--help) usage; exit 0 ;;
    *) echo "Unknown argument: $1" >&2; usage; exit 1 ;;
  esac
done

if [[ "$SCOPE" == "user" ]]; then
  SKILLS_ROOT="${HOME}/.claude/skills"
else
  if [[ ! -d "$PROJECT_DIR" ]]; then
    echo "Project directory does not exist: $PROJECT_DIR" >&2
    exit 1
  fi
  SKILLS_ROOT="$(cd "$PROJECT_DIR" && pwd)/.claude/skills"
fi

DEST="${SKILLS_ROOT}/${MAIN_SKILL}"
echo "Installing ${MAIN_SKILL} -> $DEST"
rm -rf "$DEST"
mkdir -p "$DEST"

cp    "$SCRIPT_DIR/skills/${MAIN_SKILL}/SKILL.md" "$DEST/SKILL.md"
cp    "$SCRIPT_DIR/xenforo.md"                    "$DEST/xenforo.md"
cp -R "$SCRIPT_DIR/docs"                          "$DEST/docs"
cp -R "$SCRIPT_DIR/playbooks"                     "$DEST/playbooks"
cp -R "$SCRIPT_DIR/cheatsheets"                   "$DEST/cheatsheets"
cp -R "$SCRIPT_DIR/examples"                      "$DEST/examples"

for skill in "${EXTRA_SKILLS[@]}"; do
  echo "Installing ${skill} -> ${SKILLS_ROOT}/${skill}"
  rm -rf "${SKILLS_ROOT:?}/${skill}"
  mkdir -p "${SKILLS_ROOT}/${skill}"
  cp "$SCRIPT_DIR/skills/${skill}/SKILL.md" "${SKILLS_ROOT}/${skill}/SKILL.md"
done

echo
echo "Done."
echo "  $DEST/docs/        ($(find "$DEST/docs" -name '*.md' | wc -l | tr -d ' ') files)"
echo "  $DEST/playbooks/   ($(find "$DEST/playbooks" -name '*.md' | wc -l | tr -d ' ') files)"
echo "  $DEST/cheatsheets/ ($(find "$DEST/cheatsheets" -name '*.md' | wc -l | tr -d ' ') files)"
echo "  ${SKILLS_ROOT}/xenforo-debug/SKILL.md"
echo "  ${SKILLS_ROOT}/xenforo-release-check/SKILL.md"
echo
echo "Restart Claude Code so it picks up the new skills."
