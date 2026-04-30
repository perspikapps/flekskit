#!/bin/sh
# Discover packages via Composer and npm workspaces, then emit a JSON array
# suitable for use as a GitHub Actions matrix value.
#
# Requires: jq
#
# Output format (stdout):
#   packages=[{"org":"…","name":"…","path":"…","repository":"…"}, …]

set -eu

composer_packages='[]'
node_packages='[]'

WORKDIR="${WORKDIR:-$(pwd)}"

if command -v composer >/dev/null 2>&1; then

    echo "Discovering Composer packages..." >&2

    composer_packages=$(composer show --direct --path --format=json --working-dir="$WORKDIR" \
        | jq -c --arg pwd "$WORKDIR" \
            '[.installed[]
            | select((.path | startswith($pwd + "/vendor") | not) and (.source != null) and (.abandoned != true))
              | . as $package
              | ($package.source) as $source
              | {
                  org:        ($package.name | split("/") | .[0]),
                  name:       ($package.name | split("/") | .[1]),
                  path:       $package.path,
                  location:   ($package.path | ltrimstr($pwd + "/")),
                  repository_url: (
                      if ($source | type) == "object" then
                          ($source.url // $source.reference // "")
                      elif ($source | type) == "string" then
                          $source
                      else
                          ""
                      end )
                }
              | select(.repository_url != "" and (.repository_url | test("github\\.com")))
            ]')

else
    echo "::warning::Composer not found, skipping Composer package discovery." >&2
fi

if command -v node >/dev/null 2>&1 && command -v npm >/dev/null 2>&1; then

    echo "Discovering npm workspace packages..." >&2

    npm query --workspaces .workspace >&2

    node_packages=$(npm query .workspace -C "$WORKDIR" \
        | jq -c '
            map(
              select(.name != null and .path != null and .private != true and .repository.url != null)
              | .name as $package_name
              | ($package_name | ltrimstr("@") | split("/")) as $parts
              | {
                  org: $parts[0],
                  name: ($parts[1] // $parts[0]),
                  path: .path,
                  location: .location,
                  repository_url: .repository.url
                }
            )
        ')
else
    echo "::warning::Node.js or npm not found, skipping npm workspace package discovery." >&2
fi

packages=$(jq -cn \
    --argjson composer "$composer_packages" \
    --argjson node "$node_packages" '
        def normalize_repository:
            .
            | sub("^git@github\\.com:"; "https://github.com/")
            | sub("^ssh://git@github\\.com/"; "https://github.com/")
            | sub("\\.git$"; "")
            | sub("/$"; "");

        ($composer + $node)
        | map(.repository_url |= normalize_repository)
        | unique_by(.repository_url)
    ')

printf 'packages=%s\n' "$packages"
