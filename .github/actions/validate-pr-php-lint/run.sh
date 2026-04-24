#!/usr/bin/env bash

set -e

MODE="${1:-composer-validate}"

if [ -z "${CI_REPO_NAME:-}" ] || [ -z "${CI_REPO_OWNER:-}" ]; then
  export CI_REPO="${GITHUB_REPOSITORY:-$(git config --get remote.origin.url | sed -E 's#.*[:/]([^/]+/[^/.]+)(\.git)?$#\1#')}"
  export CI_REPO_NAME="$(basename "${CI_REPO}")"
  export CI_REPO_OWNER="$(dirname "${CI_REPO}")"
fi

if [ -z "${CI_COMMIT:-}" ]; then
  export CI_COMMIT="$(git rev-parse HEAD)"
fi

if [ -z "${REVIEWDOG_GITHUB_API_TOKEN:-}" ]; then
  export REVIEWDOG_GITHUB_API_TOKEN="${GITHUB_TOKEN}"
fi

run_composer_validate() {
  { composer validate --strict 2>&1 || true; } | \
    grep -v Xdebug | \
    jq -R -s -f "$(dirname "$0")/composer-validate-to-rdjson.jq" | \
    reviewdog \
      -f=rdjson \
      -name="composer-validate" \
      -reporter=github-check \
      -filter-mode=nofilter \
      -fail-level=none
}

run_pint() {
  { vendor/bin/pint --test --format=checkstyle 2>&1 || true; } | \
    grep -v Xdebug | \
    reviewdog \
      -f=checkstyle \
      -name="pint" \
      -reporter=github-pr-review \
      -filter-mode=diff_context \
      -fail-level=none
}

run_phpstan() {
  { vendor/bin/phpstan analyse --error-format=checkstyle --memory-limit=512M --no-progress 2>&1 || true; } | \
    grep -v Xdebug | \
    reviewdog \
      -f=checkstyle \
      -name="phpstan" \
      -reporter=github-pr-review \
      -filter-mode=diff_context \
      -fail-level=none
}

run_phpmd() {
  if ! command -v phpmd >/dev/null 2>&1 && [ ! -f vendor/bin/phpmd ]; then
    echo "phpmd could not be found. Skipping."
    return 0
  fi
  local bin="phpmd"
  [ -f vendor/bin/phpmd ] && bin="vendor/bin/phpmd"
  { "$bin" app xml cleancode,codesize,controversial,design,naming,unusedcode 2>&1 || true; } | \
    grep -v Xdebug | \
    reviewdog \
      -f=phpmd \
      -name="phpmd" \
      -reporter=github-pr-review \
      -filter-mode=diff_context \
      -fail-level=none
}

case "$MODE" in
  composer-validate) run_composer_validate ;;
  pint)              run_pint ;;
  phpstan)           run_phpstan ;;
  phpmd)             run_phpmd ;;
  *)
    echo "Unknown mode: $MODE. Use one of: composer-validate, pint, phpstan, phpmd"
    exit 1
    ;;
esac
