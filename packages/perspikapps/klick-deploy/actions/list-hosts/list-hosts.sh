#!/usr/bin/env bash
# Prints the deploy.yml hosts matching a selector as a compact JSON array.
# Usage: list-hosts.sh <deploy-file> [selector] [labels]
#   selector: key1=value1&key2=value2 (AND, exact match on labels; "alias"
#             matches the host key), or "all"
#   labels:   comma-separated label names to copy into each entry; a value
#             containing commas becomes an array
# Needs yq (mikefarah v4) and jq, both preinstalled on GitHub-hosted runners.
set -euo pipefail

file=$1
selector=${2:-all}
labels=${3:-}

# Drop shell-escaping backslashes ("a=1\&b=2") some callers pass along.
selector=${selector//\\/}

case $selector in
*'|'*)
	echo "Error: selector operator '|' is not supported" >&2
	exit 1
	;;
esac

for tool in yq jq; do
	command -v "$tool" >/dev/null || {
		echo "Error: $tool is required to parse $file" >&2
		exit 1
	}
done

yq -o=json '.hosts // {}' "$file" |
	jq -c --arg selector "$selector" --arg labels "$labels" -f "$(dirname "$0")/select.jq"
