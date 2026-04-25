#!/usr/bin/sh

set -e

if [ -n "${GITHUB_WORKSPACE:-}" ]; then
  cd "${GITHUB_WORKSPACE}" || exit 1
  git config --global --add safe.directory "${GITHUB_WORKSPACE}" || exit 1
fi

if [ -z "${REVIEWDOG_GITHUB_API_TOKEN:-}" ]; then
  export REVIEWDOG_GITHUB_API_TOKEN="${GITHUB_TOKEN}"
fi

bin="vendor/bin/phpmd"
command -v phpmd >/dev/null 2>&1 && bin="phpmd"

{ "$bin" app xml cleancode,codesize,controversial,design,naming,unusedcode 2>&1 || true; } | \
  grep -v Xdebug | \
  reviewdog \
    -f=phpmd \
    -name="phpmd" \
    -reporter=github-pr-review \
    -filter-mode=diff_context \
    -fail-level=none
