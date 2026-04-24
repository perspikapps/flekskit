#!/usr/bin/sh

set -e

if ! command -v reviewdog >/dev/null 2>&1; then
  echo "reviewdog could not be found. Please install it to run this action."
  exit 1
fi

if ! command -v composer >/dev/null 2>&1; then
  echo "composer could not be found. Please install it to run this action."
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

{ composer audit --locked --quiet 2>/dev/null || true; } | \
  grep -v Xdebug | \
  reviewdog \
    -efm="%m" \
    -name="composer-audit" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none
