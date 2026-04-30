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

if command -v composer >/dev/null 2>&1; then
    composer_packages=$(composer show --direct --path --format=json \
        | jq -c --arg pwd "$(pwd)" \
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
fi

if command -v node >/dev/null 2>&1 && command -v npm >/dev/null 2>&1; then
    node_packages=$(npm query .workspace --json \
        | jq -r '.[] | select(.name != null and .path != null and .private != true) | [.name, .path, .location] | @tsv' \
        | while IFS="$(printf '\t')" read -r package_name package_path package_location; do
            repository=''

            if [ -f "$package_path/package.json" ]; then
                repository=$(jq -r '
                    .repository // empty
                    | if type == "string" then
                        .
                      elif type == "object" then
                        (.url // "")
                      else
                        ""
                      end
                ' "$package_path/package.json")
            fi

            if [ -z "$repository" ]; then
                continue
            fi

            normalized_name=${package_name#@}
            org=${normalized_name%%/*}
            

            if [ "$org" = "$normalized_name" ]; then
                name=$org
            else
                name=${normalized_name#*/}
            fi

            jq -cn \
                --arg org "$org" \
                --arg name "$name" \
                --arg path "$package_path" \
                --arg location "$package_location" \
                --arg repository_url "$repository" \
                '{org: $org, name: $name, path: $path, location: $location, repository_url: $repository_url}'
        done \
        | jq -cs '.')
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
