#!/usr/bin/env bash
#
# Install XenForo Skills for AI as Claude Code skills (macOS / Linux / WSL / Git Bash).
#
# One line, no clone needed:
#   curl -fsSL https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.sh | bash
#   curl -fsSL https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.sh | bash -s -- --project .
#
# From a clone:
#   ./install.sh                     install for your user (~/.claude/skills)
#   ./install.sh --project <dir>     install into <dir>/.claude/skills
#   ./install.sh --uninstall [--project <dir>]
#
# Run it again at any time to update.
#
set -euo pipefail

REPO="mariniguy/xenforo-ai-skills"
REF="${XF_SKILLS_REF:-master}"
MAIN_SKILL="xenforo-addon-dev"
EXTRA_SKILLS=("xenforo-debug" "xenforo-release-check")

usage() {
  cat <<'EOF'
Install XenForo Skills for AI as Claude Code skills.

  install.sh                     install for your user (~/.claude/skills)
  install.sh --project <dir>     install into <dir>/.claude/skills
  install.sh --uninstall         remove the skills (add --project <dir> for a project)
  install.sh --help

Installs xenforo-addon-dev (with the docs, playbooks, cheatsheets and
examples), xenforo-debug and xenforo-release-check. Run again to update.
EOF
}

SCOPE="user"
PROJECT_DIR="."
ACTION="install"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --user)      SCOPE="user"; shift ;;
    --project)   SCOPE="project"; PROJECT_DIR="${2:-.}"; shift; [[ $# -gt 0 ]] && shift ;;
    --uninstall) ACTION="uninstall"; shift ;;
    -h|--help)   usage; exit 0 ;;
    *) echo "Unknown argument: $1" >&2; usage >&2; exit 1 ;;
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

if [[ "$ACTION" == "uninstall" ]]; then
  for skill in "$MAIN_SKILL" "${EXTRA_SKILLS[@]}"; do
    if [[ -d "${SKILLS_ROOT}/${skill}" ]]; then
      rm -rf "${SKILLS_ROOT:?}/${skill}"
      echo "Removed ${SKILLS_ROOT}/${skill}"
    fi
  done
  echo "Done. Restart Claude Code."
  exit 0
fi

# Use the files next to this script when run from a clone; otherwise
# (curl | bash) download the repository into a temporary folder.
SRC=""
SELF="${BASH_SOURCE[0]:-}"
if [[ -n "$SELF" && -f "$SELF" ]]; then
  CANDIDATE="$(cd "$(dirname "$SELF")" && pwd)"
  [[ -f "$CANDIDATE/skills/${MAIN_SKILL}/SKILL.md" ]] && SRC="$CANDIDATE"
fi

if [[ -z "$SRC" ]]; then
  TMP="$(mktemp -d)"
  trap 'rm -rf "$TMP"' EXIT
  URL="https://codeload.github.com/${REPO}/tar.gz/${REF}"
  echo "Downloading ${REPO}@${REF}"
  if command -v curl >/dev/null 2>&1; then
    curl -fsSL "$URL" | tar -xz -C "$TMP"
  elif command -v wget >/dev/null 2>&1; then
    wget -qO- "$URL" | tar -xz -C "$TMP"
  else
    echo "Needs curl or wget to download. Or clone the repo and run ./install.sh" >&2
    exit 1
  fi
  SRC="$(find "$TMP" -mindepth 1 -maxdepth 1 -type d | head -n 1)"
  if [[ ! -f "$SRC/skills/${MAIN_SKILL}/SKILL.md" ]]; then
    echo "Download did not contain the skills. Check the ref: ${REF}" >&2
    exit 1
  fi
fi

DEST="${SKILLS_ROOT}/${MAIN_SKILL}"
echo "Installing ${MAIN_SKILL} -> $DEST"
rm -rf "$DEST"
mkdir -p "$DEST"

cp    "$SRC/skills/${MAIN_SKILL}/SKILL.md" "$DEST/SKILL.md"
cp    "$SRC/xenforo.md"                    "$DEST/xenforo.md"
cp -R "$SRC/docs"                          "$DEST/docs"
cp -R "$SRC/playbooks"                     "$DEST/playbooks"
cp -R "$SRC/cheatsheets"                   "$DEST/cheatsheets"
cp -R "$SRC/examples"                      "$DEST/examples"
mkdir -p "$DEST/scripts"
cp    "$SRC/scripts/validate_addon.php"    "$DEST/scripts/validate_addon.php"

for skill in "${EXTRA_SKILLS[@]}"; do
  echo "Installing ${skill} -> ${SKILLS_ROOT}/${skill}"
  rm -rf "${SKILLS_ROOT:?}/${skill}"
  mkdir -p "${SKILLS_ROOT}/${skill}"
  cp "$SRC/skills/${skill}/SKILL.md" "${SKILLS_ROOT}/${skill}/SKILL.md"
done

echo
echo "Done: 3 skills, $(find "$DEST/docs" -name '*.md' | wc -l | tr -d ' ') docs, $(find "$DEST/playbooks" -name '*.md' | wc -l | tr -d ' ') playbook files, $(find "$DEST/cheatsheets" -name '*.md' | wc -l | tr -d ' ') cheatsheets in ${SKILLS_ROOT}"
echo "Restart Claude Code so it picks up the new skills."
