#!/usr/bin/sh

set -e

if ! command -v reviewdog >/dev/null 2>&1; then
  echo "reviewdog could not be found. Please install it to run this action."
  exit 1
fi

if ! command -v npm >/dev/null 2>&1; then
  echo "npm could not be found. Please install it to run this action."
  exit 1
fi

if [ -z "${CI_REPO_NAME:-}" ] || [ -z "${CI_REPO_OWNER:-}" ]; then
  export CI_REPO="${GITHUB_REPOSITORY:-$(git config --get remote.origin.url | sed -E 's#.*[:/]([^/]+/[^/.]+)(\.git)?$#\1#')}"
  export CI_REPO_NAME="$(basename "${CI_REPO}")"
  export CI_REPO_OWNER="$(dirname "${CI_REPO}")"
fi

if [ -z "${CI_COMMIT:-}" ]; then
  export CI_COMMIT="$(git rev-parse HEAD)"
fi

if [ -z "${REVIEWDOG_GITHUB_API_TOKEN:-}" ]; then
  export REVIEWDOG_GITHUB_API_TOKEN="${GITHUB_TOKEN}"
fi

npm audit --workspaces --audit-level moderate --package-lock-only --json 2>/dev/null \
  | jq -f "$(dirname "$0")/npm-audit-to-rdjson.jq" \
  | reviewdog -f=rdjson -name=npm-audit -reporter=github-check -filter-mode=nofilter -fail-level=none
