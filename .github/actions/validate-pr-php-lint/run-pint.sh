#!/usr/bin/env bash

set -e

# shellcheck source=reviewdog-env.sh
. "$(dirname "$0")/reviewdog-env.sh"

{ vendor/bin/pint --test --format=checkstyle 2>&1 || true; } | \
  grep -v Xdebug | \
  reviewdog \
    -f=checkstyle \
    -name="pint" \
    -reporter=github-pr-review \
    -filter-mode=diff_context \
    -fail-level=none
