#!/usr/bin/sh

set -e

if [ -n "${GITHUB_WORKSPACE:-}" ]; then
  cd "${GITHUB_WORKSPACE}" || exit 1
  git config --global --add safe.directory "${GITHUB_WORKSPACE}" || exit 1
fi

if [ -z "${REVIEWDOG_GITHUB_API_TOKEN:-}" ]; then
  export REVIEWDOG_GITHUB_API_TOKEN="${GITHUB_TOKEN}"
fi

FIX="${FIX:-false}"
TARGET_PATHS="${1:-app}"

echo "::notice::Running PHP Insights analysis on: ${TARGET_PATHS}" >&2

if [ "${FIX}" = "true" ]; then
  vendor/bin/phpinsights analyse --no-interaction --fix --summary --format=github-action -- $(echo "${TARGET_PATHS}" | tr ',' ' ') >&2 || true

  if [ -n "$(git status --porcelain)" ]; then
    printf 'has-changes=true\n'
  else
    printf 'has-changes=false\n'
  fi
else
    { vendor/bin/phpinsights analyse --no-interaction --format=checkstyle -- $(echo "${TARGET_PATHS}" | tr ',' ' ') 2>/dev/null || true; } | \
    reviewdog \
        -f=checkstyle \
        -name="phpinsights" \
        -reporter=${REVIEWDOG_REPORTER:-github-pr-review} \
        -filter-mode=diff_context \
        -fail-level=none
        
    printf 'has-changes=false\n'
fi
