#!/usr/bin/sh

set -e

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

DEPLOY_FILE="${DEPLOY_FILE:-deploy.yml}"
LABELS_FILTER="${LABELS:-}"
TARGET_SELECTOR="${SELECTOR:-all}"
TARGET_ENVIRONMENT="$(resolve_environment)"

if [ ! -f "${DEPLOY_FILE}" ]; then
  echo "::error::deploy file not found: ${DEPLOY_FILE}" >&2
  exit 1
fi

if [ -z "${TARGET_SELECTOR}" ]; then
  TARGET_SELECTOR='all'
fi

SELECTOR_FILTER="${TARGET_SELECTOR}&env=${TARGET_ENVIRONMENT}"

echo "Parsing deploy file '${DEPLOY_FILE}' with selector '${SELECTOR_FILTER}' and labels '${LABELS_FILTER}'" >&2

HOSTS=$(awk -v selector="${SELECTOR_FILTER}" -v labels="${LABELS_FILTER}" -f "${ACTION_PATH}/selector.awk" "${DEPLOY_FILE}")

echo "Selected hosts: ${HOSTS}" >&2
printf 'hosts=%s\n' "${HOSTS}"
