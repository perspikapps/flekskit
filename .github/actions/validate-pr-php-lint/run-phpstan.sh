#!/usr/bin/env bash

set -e

# shellcheck source=reviewdog-env.sh
. "$(dirname "$0")/reviewdog-env.sh"

{ vendor/bin/phpstan analyse --error-format=checkstyle --memory-limit=512M --no-progress 2>&1 || true; } | \
  grep -v Xdebug | \
  reviewdog \
    -f=checkstyle \
    -name="phpstan" \
    -reporter=github-pr-review \
    -filter-mode=diff_context \
    -fail-level=none
