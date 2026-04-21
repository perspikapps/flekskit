#!/bin/sh
# Scan packages/perspikapps/*/composer.json and emit a JSON array suitable
# for use as a GitHub Actions matrix value.
#
# Output format:
#   [{"org":"…","name":"…","path":"…","source":"…"}, …]
#
# Writes to $GITHUB_OUTPUT when that variable is set; always prints to stdout.

set -eu

packages='[]'

ls packages/perspikapps/*/composer.json 2>/dev/null | sort | while IFS= read -r f; do
    pkg_name=$(jq -r '.name // ""' "$f")
    source=$(jq -r '(.support.source // .homepage // "")' "$f")

    if [ -n "$pkg_name" ] && [ -n "$source" ] && printf '%s' "$pkg_name" | grep -q '/'; then
        org=$(printf '%s' "$pkg_name" | cut -d/ -f1)
        name=$(printf '%s' "$pkg_name" | cut -d/ -f2-)
        path=$(dirname "$f")
        packages=$(printf '%s' "$packages" | jq -c \
            --arg org "$org" --arg name "$name" \
            --arg path "$path" --arg source "$source" \
            '. + [{org: $org, name: $name, path: $path, source: $source}]')
    fi

    printf '%s\n' "$packages" > /tmp/packages.json
done

# If the while loop ran at least once the result is in /tmp/packages.json;
# otherwise keep the empty array that was set above.
if [ -f /tmp/packages.json ]; then
    packages=$(cat /tmp/packages.json)
    rm -f /tmp/packages.json
fi

printf 'Selected packages: %s\n' "$packages"

if [ -n "${GITHUB_OUTPUT:-}" ]; then
    printf 'packages=%s\n' "$packages" >> "$GITHUB_OUTPUT"
fi
