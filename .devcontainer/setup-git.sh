#!/usr/bin/env bash
set -euo pipefail

# Host ~/.gitconfig and ~/.config/gh are bind-mounted (see devcontainer.json).
# safe.directory comes from containerEnv — do not rewrite the mounted gitconfig.

if ! command -v gh >/dev/null 2>&1; then
  echo "GitHub CLI is not installed in this container."
  exit 0
fi

if ! gh auth status >/dev/null 2>&1; then
  echo "GitHub CLI: host credentials missing. On the host run: gh auth login"
  exit 0
fi

LOGIN="$(gh api user --jq .login 2>/dev/null || echo unknown)"
NAME="$(git config --get user.name || echo unset)"
EMAIL="$(git config --get user.email || echo unset)"
echo "GitHub: ${LOGIN} | git: ${NAME} <${EMAIL}>"
