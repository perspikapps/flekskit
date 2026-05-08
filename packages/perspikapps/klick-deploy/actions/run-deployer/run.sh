#!/usr/bin/sh

set -e

if [ -n "${GITHUB_WORKSPACE:-}" ]; then
  cd "${GITHUB_WORKSPACE}" || exit 1
  git config --global --add safe.directory "${GITHUB_WORKSPACE}" || exit 1
fi

resolve_environment() {
  if [ -n "${ENVIRONMENT:-}" ]; then
    printf '%s' "${ENVIRONMENT}"
    return
  fi

  if [ "${EVENT_NAME:-}" = "pull_request" ] && [ "${EVENT_ACTION:-}" = "review_requested" ]; then
    printf 'unstable'
    return
  fi

  case "${REF:-}" in
    refs/tags/*)
      if printf '%s' "${REF_NAME:-}" | grep -q -- '-'; then
        printf 'staging'
      else
        printf 'production'
      fi
      ;;
    refs/heads/release*)
      printf 'staging'
      ;;
    *)
      printf 'production'
      ;;
  esac
}

resolve_deployer_binary() {
  if [ -x "./vendor/bin/dep" ]; then
    printf './vendor/bin/dep'
    return
  fi

  if command -v dep >/dev/null 2>&1; then
    command -v dep
    return
  fi

  if ! command -v composer >/dev/null 2>&1; then
    echo "::error::composer is required to install deployer/deployer." >&2
    exit 1
  fi

  if [ -n "${VERSION:-}" ]; then
    echo "Installing deployer/deployer:${VERSION}" >&2
    composer global require "deployer/deployer:${VERSION}" --no-interaction --no-progress >/dev/null
  else
    echo "Installing deployer/deployer (latest)" >&2
    composer global require deployer/deployer --no-interaction --no-progress >/dev/null
  fi

  if [ -x "$HOME/.composer/vendor/bin/dep" ]; then
    printf '%s' "$HOME/.composer/vendor/bin/dep"
    return
  fi

  if [ -x "$HOME/.config/composer/vendor/bin/dep" ]; then
    printf '%s' "$HOME/.config/composer/vendor/bin/dep"
    return
  fi

  echo "::error::unable to find dep executable after installation." >&2
  exit 1
}

DEPLOYER_BIN="$(resolve_deployer_binary)"
TARGET_ENVIRONMENT="$(resolve_environment)"
TARGET_SELECTOR="${SELECTOR:-all}"
TARGET="${TARGET_SELECTOR}&env=${TARGET_ENVIRONMENT}"
REVISION_ARG=""

case "${REF:-}" in
  refs/tags/*)
    if [ -n "${REF_NAME:-}" ]; then
      REVISION_ARG="--tag=${REF_NAME}"
    fi
    ;;
  *)
    if [ "${EVENT_NAME:-}" = "pull_request" ] && [ "${EVENT_ACTION:-}" = "review_requested" ] && [ -n "${SHA:-}" ]; then
      REVISION_ARG="--branch=${SHA}"
    elif [ -n "${REF_NAME:-}" ]; then
      REVISION_ARG="--branch=${REF_NAME}"
    fi
    ;;
esac

echo "Running Deployer command: ${DEP_COMMAND} ${REVISION_ARG} -- ${TARGET}" >&2

set -- "${DEPLOYER_BIN}" "${DEP_COMMAND}"
if [ -n "${OPTIONS:-}" ]; then
  OLD_IFS="$IFS"
  IFS='
'
  for option in ${OPTIONS}; do
    if [ -n "${option}" ]; then
      set -- "$@" "${option}"
    fi
  done
  IFS="$OLD_IFS"
fi
if [ -n "${REVISION_ARG}" ]; then
  set -- "$@" "${REVISION_ARG}"
fi
set -- "$@" -- "${TARGET}"

"$@"
