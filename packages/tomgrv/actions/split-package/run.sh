#!/bin/sh
# Split a monorepo package subtree and prepare a PR workspace.
# Environment variables (all required):
#   PACKAGE_DIR    - relative path to the package from the repo root
#   REPO_ORG       - GitHub organization / user owning the origin repo
#   REPO_NAME      - name of the origin repository
#   GITHUB_TOKEN   - GitHub token (contents + pull_requests write)
#   SYNC_BRANCH    - branch to target in the PR (e.g. "main")

set -eu

log_notice() {
  printf '%s\n' "::notice::$*" >&2
}

log_warning() {
  printf '%s\n' "::warning::$*" >&2
}

log_error() {
  printf '%s\n' "::error::$*" >&2
}

set_output() {
  key="$1"
  value="$2"

  if [ -n "${GITHUB_OUTPUT:-}" ]; then
    printf '%s=%s\n' "${key}" "${value}" >>"${GITHUB_OUTPUT}"
  fi
}

set_output_multiline() {
  key="$1"
  value="$2"

  if [ -n "${GITHUB_OUTPUT:-}" ]; then
    {
      printf '%s<<__SPLIT_PACKAGE__\n' "${key}"
      printf '%s\n' "${value}"
      printf '__SPLIT_PACKAGE__\n'
    } >>"${GITHUB_OUTPUT}"
  fi
}

# Init variables with defaults
REPO_ROOT=$(git rev-parse --show-toplevel)

# Retrieve the package directory from the environment variable or input
PACKAGE_DIR="${PACKAGE_DIR:-${3:-}}"
case "${PACKAGE_DIR}" in
  /*) REL_DIR="${PACKAGE_DIR#${REPO_ROOT}/}" ;;
  *)  REL_DIR="${PACKAGE_DIR}" ;;
esac

# Run splitsh-lite; it outputs the SHA of the tip of the extracted subtree.
log_notice "Splitting '${REL_DIR}/' from monorepo at ${REPO_ROOT}..."
SPLIT_BIN=/usr/local/bin/splitsh-lite
SPLIT_SHA=$("${SPLIT_BIN}" --prefix="${REL_DIR}/" || true)

if [ -z "${SPLIT_SHA}" ]; then
  log_notice "No commits found for '${REL_DIR}', skipping."
  exit 0
else
  log_notice "Split SHA: ${SPLIT_SHA}"
  SPLIT_BRANCH="split-${SPLIT_SHA}"
fi

# Clone the fork repository to a temporary directory for preparing the PR.
FORK_URL="https://github.com/${GITHUB_ACTOR}/${REPO_NAME}"
REPO_URL="https://github.com/${REPO_ORG}/${REPO_NAME}"
CURRENT_ORG=$(git config --get remote.origin.url | sed -E 's#.*[:/]([^/]+)/[^/]+\.git#\1#')
CURRENT_REPO=$(git config --get remote.origin.url | sed -E 's#.*[:/][^/]+/([^/]+)\.git#\1#')
CURRENT_URL="https://github.com/${CURRENT_ORG}/${CURRENT_REPO}"
WORKDIR=$(mktemp -d)

# Mark the working directory as safe for Git operations to avoid "detected dubious ownership" errors.
git config --global --name-only --get-regexp safe.directory ${WORKDIR} || git config --global --add safe.directory ${WORKDIR}

# Set authentication for Git operations using an HTTP extraheader, similar to create-pull-request.
BASIC_CREDENTIAL=$(printf 'x-access-token:%s' "${GITHUB_TOKEN}" | base64 | tr -d '\n')
AUTH_HEADER="AUTHORIZATION: basic ${BASIC_CREDENTIAL}"
git config --global "http.https://github.com/.extraheader" "${AUTH_HEADER}"
git config --global user.email 341898282+github-actions[bot]@users.noreply.github.com
git config --global user.name github-actions[bot]

# Clone the fork repository. If it fails, log an error and exit.
if ! git clone "${FORK_URL}" "${WORKDIR}" >/dev/null 2>&1; then
  log_error "Failed to clone ${FORK_URL}. Check if the repository exists and the token has access."
  exit 1
else
  log_notice "Successfully cloned ${FORK_URL}."
  cd "${WORKDIR}"
fi

# Try to check out the split branch from origin if it exists, otherwise create a new branch.
if git checkout -b "${SPLIT_BRANCH}" >/dev/null 2>&1; then
  log_notice "Checked out branch ${SPLIT_BRANCH} from origin."
fi

# Fetch the split commit from the local monorepo into this clone so the tree
# object is reachable, then replace the working tree with the split content.
if ! git fetch "${REPO_ROOT}" "${SPLIT_SHA}" >/dev/null 2>&1; then
  log_error "Failed to fetch split commit ${SPLIT_SHA} from local repository. Check if the splitsh-lite output is correct and the commit exists."
  exit 1
else
  log_notice "Successfully fetched split commit ${SPLIT_SHA}."
  git read-tree --reset -u "${SPLIT_SHA}"
fi

# Skip PR if the split content is empty or identical to the current state of the target branch.
if [ -z "$(git ls-files -z)" ]; then
  log_notice "Split content is empty, skipping PR."
  exit 0
fi

log_notice "Prepared split workspace in ${WORKDIR}."
if [ -n "${GITHUB_OUTPUT:-}" ]; then
  echo "split_branch=${SPLIT_BRANCH}" >>"${GITHUB_OUTPUT}"
  echo "split_sha=${SPLIT_SHA}" >>"${GITHUB_OUTPUT}"
fi  

PR_TITLE=${PR_TITLE:-"sync: Split from monorepo ${CURRENT_ORG}/${CURRENT_REPO}@${SPLIT_SHA}"}
PR_BODY=${PR_BODY:-"### Automated split from monorepo [${CURRENT_ORG}/${CURRENT_REPO}](${CURRENT_URL})"}

# Add the split commit as a new commit on the split branch, then push to the fork.
git add -A && git commit -m "$PR_TITLE" --author="${GITHUB_ACTOR}"

# Push the split commit to the fork repository. This will be the head branch of the PR.
if ! git push "${FORK_URL}" "HEAD:refs/heads/${SPLIT_BRANCH}" --force; then
  log_error "Could not push to ${FORK_URL}. The fork may not exist yet, skipping PR creation."
  exit 1
else
  log_notice "Pushed to ${FORK_URL}/${SPLIT_BRANCH} successfully."
fi

# Update the PR title/body if one already exists for the sync branch; otherwise create it.
# The PR is opened on the *upstream* repo (REPO_ORG/REPO_NAME).
# The head references the fork branch as "MONOREPO_ORG:SYNC_BRANCH".
EXISTING_PR=$(gh pr list \
  --repo "${REPO_ORG}/${REPO_NAME}" \
  --state open \
  --json number,headRefName,headRepository \
  --jq "map(select(.headRefName == \"split-${SPLIT_SHA}\" and .headRepository.nameWithOwner == \"${GITHUB_ACTOR}/${REPO_NAME}\"))[0].number // empty" 2>/dev/null || true)

if [ -n "${EXISTING_PR}" ]; then
  log_notice "Updating existing PR #${EXISTING_PR} in ${REPO_ORG}/${REPO_NAME}"
  gh pr edit "${EXISTING_PR}" \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}"
else
  log_notice "Creating PR: ${GITHUB_ACTOR}:split-${SPLIT_SHA} -> ${REPO_ORG}/${REPO_NAME}:${SYNCH_BRANCH}"
  # Try with an explicit base branch first; fall back without --base so that gh
  # picks the repository default branch when the target branch name differs
  # (e.g. "master" vs "main").
  gh pr create \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --head "${GITHUB_ACTOR}:split-${SPLIT_SHA}" \
    --base "${SYNCH_BRANCH}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}" || \
  gh pr create \
    --repo "${REPO_ORG}/${REPO_NAME}" \
    --head "${GITHUB_ACTOR}:${SYNCH_BRANCH}" \
    --title "${PR_TITLE}" \
    --body "${PR_BODY}"
fi




