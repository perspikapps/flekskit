#!/usr/bin/env bash

set -euo pipefail

if [[ -f package-lock.json ]]; then
  npm ci
else
  npm install
fi

commitlint_extends="$(jq -r '.commitlint.extends // [] | if type=="array" then join(" ") else . end' package.json 2>/dev/null || true)"
if [[ -n "${commitlint_extends// }" ]]; then
  npm install -D ${commitlint_extends}
fi

echo "${PR_TITLE}" | npx commitlint

formatted_title="$(npx --yes devmoji --text "${PR_TITLE}")"

if [[ "${PR_TITLE}" != "${formatted_title}" ]]; then
  echo "PR title is not formatted with devmoji."
  echo "Current:  ${PR_TITLE}"
  echo "Expected: ${formatted_title}"

  if [[ "${HEAD_REPO_FULL_NAME}" == "${REPO}" && -n "${GH_TOKEN:-}" ]]; then
    gh pr edit "${PR_NUMBER}" --repo "${REPO}" --title "${formatted_title}"
    echo "PR title updated."
  else
    echo "PR title could not be auto-updated (fork PR or missing token)."
    exit 1
  fi
fi
