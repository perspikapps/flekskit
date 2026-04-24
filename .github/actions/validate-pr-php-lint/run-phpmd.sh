#!/usr/bin/sh

set -e

# shellcheck source=reviewdog-env.sh
. "$(dirname "$0")/reviewdog-env.sh"

if ! command -v phpmd >/dev/null 2>&1 && [ ! -f vendor/bin/phpmd ]; then
  echo "phpmd could not be found. Skipping."
  exit 0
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
