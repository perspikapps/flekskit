#!/usr/bin/sh

set -e

# shellcheck source=reviewdog-env.sh
. "$(dirname "$0")/reviewdog-env.sh"

{ composer validate --strict 2>&1 || true; } | \
  grep -v Xdebug | \
  grep -v '^See https://' | \
  grep -v '^# ' | \
  jq -R -s -f "$(dirname "$0")/composer-validate-to-rdjson.jq" | \
  reviewdog \
    -f=rdjson \
    -name="composer-validate" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none
