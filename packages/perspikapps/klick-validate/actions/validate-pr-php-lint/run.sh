#!/usr/bin/env bash

set -euo pipefail

composer validate --strict 2>&1 | \
  reviewdog \
    -efm="%m" \
    -name="composer-validate" \
    -reporter=github-pr-review \
    -filter-mode=nofilter \
    -fail-level=none
