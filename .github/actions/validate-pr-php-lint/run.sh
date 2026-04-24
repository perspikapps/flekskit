#!/usr/bin/env bash

set -euo pipefail

{ composer validate --strict 2>&1 || true; } | \
  grep -v Xdebug | \
  jq -R -s -f "$(dirname "$0")/composer-validate-to-rdjson.jq" | \
  reviewdog \
    -f=rdjson \
    -name="composer-validate" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none
