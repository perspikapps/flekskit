#!/bin/sh
# Split a monorepo package subtree and open a PR on its origin repository.
# Environment variables (all required):
#   PACKAGE_DIR    - relative path to the package from the repo root
#   REPO_ORG       - GitHub organization / user owning the origin repo
#   REPO_NAME      - name of the origin repository
#   TOKEN          - GitHub token (contents + pull_requests write)
#   TARGET_BRANCH  - branch to target in the PR (e.g. "main")
#   SYNC_BRANCH    - branch to push on the origin repo (e.g. "sync/from-monorepo")
#   SPLITSH_BIN    - absolute path to the splitsh-lite binary

set -eu

SPLITSH_BIN="${SPLITSH_BIN:-/tmp/splitsh-lite}"

REPO_ROOT=$(git rev-parse --show-toplevel)

# Normalise to a path relative to the repo root so splitsh-lite is happy.
case "${PACKAGE_DIR}" in
  /*) REL_DIR="${PACKAGE_DIR#${REPO_ROOT}/}" ;;
  *)  REL_DIR="${PACKAGE_DIR}" ;;
esac

echo "Splitting '${REL_DIR}' → ${REPO_ORG}/${REPO_NAME}"

# Run splitsh-lite; it outputs the SHA of the tip of the extracted subtree.
SPLIT_SHA=$("${SPLITSH_BIN}" --prefix="${REL_DIR}" || true)

if [ -z "${SPLIT_SHA}" ]; then
  echo "No commits found for '${REL_DIR}', skipping."
  exit 0
fi

echo "Split SHA: ${SPLIT_SHA}"

MONOREPO_SHA=$(git rev-parse HEAD)
MONOREPO_SHORT=$(git rev-parse --short HEAD)
MONOREPO_REPO="${GITHUB_REPOSITORY:-perspikapps/flekskit}"

# Configure a credential helper so the token never appears in logged remote URLs.
git config --global credential.helper store
printf 'https://x-access-token:%s@github.com\n' "${TOKEN}" >> ~/.git-credentials

REMOTE_URL="https://github.com/${REPO_ORG}/${REPO_NAME}.git"

# Push the split branch to the origin repository (force so repeated runs update it).
if ! git push "${REMOTE_URL}" "${SPLIT_SHA}:refs/heads/${SYNC_BRANCH}" --force; then
  echo "::warning::Could not push to ${REPO_ORG}/${REPO_NAME}. The repository may not exist yet, skipping PR creation."
  exit 0
fi

echo "Pushed to ${REPO_ORG}/${REPO_NAME}:${SYNC_BRANCH}"

PR_TITLE="chore(sync): sync from monorepo @ ${MONOREPO_SHORT}"
PR_BODY="Automated sync from monorepo commit [\`${MONOREPO_SHORT}\`](https://github.com/${MONOREPO_REPO}/commit/${MONOREPO_SHA}).

This pull request was created automatically by the monorepo split workflow."

# Update the PR title/body if one already exists for the sync branch; otherwise create it.
EXISTING_PR=$(gh pr list \
  --repo "${REPO_ORG}/${REPO_NAME}" \
  --head "${SYNC_BRANCH}" \
  --state open \
  --json number \
  --jq '.[0].number' 2>/dev/null || true)

if [ -n "${EXISTING_PR}" ]; then
  echo "Updating existing PR #${EXISTING_PR} in ${REPO_ORG}/${REPO_NAME}"
  gh pr edit "${EXISTING_PR}" \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}"
else
  echo "Creating PR: ${SYNC_BRANCH} → ${TARGET_BRANCH} in ${REPO_ORG}/${REPO_NAME}"
  # Try with an explicit base branch first; fall back without --base so that gh
  # picks the repository default branch when the target branch name differs
  # (e.g. "master" vs "main").
  gh pr create \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --head "${SYNC_BRANCH}" \
    --base "${TARGET_BRANCH}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}" || \
  gh pr create \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --head "${SYNC_BRANCH}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}"
fi

echo "Done: PR created/updated for ${REPO_ORG}/${REPO_NAME}"
