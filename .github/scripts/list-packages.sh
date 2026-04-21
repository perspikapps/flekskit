#!/bin/sh
# Discover packages via `composer show` and emit a JSON array suitable
# for use as a GitHub Actions matrix value.
#
# Requires: composer (installed), jq
#
# Output format:
#   [{"org":"…","name":"…","path":"…","source":"…"}, …]
#
# Writes to $GITHUB_OUTPUT when that variable is set; always prints to stdout.

set -eu

packages=$(composer show --direct --path --format=json \
    | jq -c --arg pwd "$(pwd)/packages" \
        '[.installed[]
          | select((.path | startswith($pwd)) and (.source != null))
          | {
              org:    (.name | split("/") | .[0]),
              name:   (.name | split("/") | .[1]),
              path:   .path,
              source: .source
            }
        ]')

printf 'Selected packages: %s\n' "$packages"

if [ -n "${GITHUB_OUTPUT:-}" ]; then
    printf 'packages=%s\n' "$packages" >> "$GITHUB_OUTPUT"
fi
