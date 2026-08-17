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

# The static part of PATTERN before its first '*' (e.g. "deploy/*-pr*" ->
# "deploy/") is a fixed namespace, not caller-meaningful data - strip it from
# "prefix" below so callers get back only what the wildcard actually matched
# (e.g. a host alias), not the pattern's own literal tag namespace.
static_prefix=$(printf '%s' "${PATTERN}" | sed 's/\*.*//')

# Each matching tag is expected to end in -pr<N> for a numeric N; everything
# between the pattern's static prefix and that suffix becomes "prefix" (the
# caller decides what that means - e.g. a host alias). Requires the caller's
# checkout step to use fetch-depth: 0 so tags are present.
for tag in $(git tag -l "${PATTERN}"); do
    pr="${tag##*-pr}"
    prefix="${tag%-pr"${pr}"}"
    prefix="${prefix#"${static_prefix}"}"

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
