#!/usr/bin/env bash

set -euo pipefail

{ composer validate --strict 2>&1 || true; } | \
  reviewdog \
    -efm="%m" \
    -name="composer-validate" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none
