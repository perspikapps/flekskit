#!/usr/bin/sh

set -e

if [ -n "${GITHUB_WORKSPACE:-}" ]; then
  cd "${GITHUB_WORKSPACE}" || exit 1
  git config --global --add safe.directory "${GITHUB_WORKSPACE}" || exit 1
fi

if [ -z "${REVIEWDOG_GITHUB_API_TOKEN:-}" ]; then
  export REVIEWDOG_GITHUB_API_TOKEN="${GITHUB_TOKEN}"
fi

{ vendor/bin/phpstan analyse --error-format=checkstyle --memory-limit=512M --no-progress 2>&1 || true; } | \
  grep -v Xdebug | \
  reviewdog \
    -f=checkstyle \
    -name="phpstan" \
    -reporter=github-pr-review \
    -filter-mode=diff_context \
    -fail-level=none
