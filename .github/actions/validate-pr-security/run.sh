#!/usr/bin/env bash

set -euo pipefail

{ composer audit 2>&1 || true; } | \
  reviewdog \
    -efm="%m" \
    -name="composer-audit" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none

{ npm audit --audit-level moderate --package-lock-only 2>&1 || true; } | \
  reviewdog \
    -efm="%m" \
    -name="npm-audit" \
    -reporter=github-check \
    -filter-mode=nofilter \
    -fail-level=none
