#!/usr/bin/sh

set -eu

PATTERN="${PATTERN:-deploy/*-pr*}"
STATUS="${STATUS:-closed}"
REPO="${REPO:?repo is required}"

if [ -z "${GH_TOKEN:-}" ]; then
    echo "::error::github-token is required" >&2
    exit 1
fi

matches='[]'

# Each matching tag is expected to end in -pr<N> for a numeric N; everything
# before that becomes "prefix" (the caller decides what that means - e.g. a
# host alias). Requires the caller's checkout step to use fetch-depth: 0 so
# tags are present.
for tag in $(git tag -l "${PATTERN}"); do
    pr="${tag##*-pr}"
    prefix="${tag%-pr"${pr}"}"

    case "${pr}" in
        '' | *[!0-9]*) continue ;; # doesn't end in -pr<N> - skip
    esac

    state=$(gh api "repos/${REPO}/pulls/${pr}" --jq '.state' 2>/dev/null || echo 'gone')

    if [ "${state}" = "${STATUS}" ]; then
        branch=$(gh api "repos/${REPO}/pulls/${pr}" --jq '.head.ref' 2>/dev/null || echo '')

        if [ -n "${branch}" ]; then
            echo "Match: prefix=${prefix} pr=${pr} branch=${branch} tag=${tag} (PR state: ${state})" >&2
            matches=$(printf '%s' "${matches}" | jq -c --arg prefix "${prefix}" --arg branch "${branch}" --arg pr "${pr}" --arg tag "${tag}" \
                '. + [{prefix: $prefix, branch: $branch, pr: ($pr | tonumber), tag: $tag}]')
        fi
    fi
done

printf 'matches=%s\n' "${matches}"
