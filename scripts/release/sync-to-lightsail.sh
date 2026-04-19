#!/usr/bin/env bash
set -euo pipefail

# MedLaw local -> AWS Lightsail migration helper (SSH + rsync + wp-cli).
# Default mode is dry-run for safety.

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
COMPOSE_FILE="${COMPOSE_FILE:-${ROOT_DIR}/docker-compose.dev.yml}"
LOCAL_WP_CONTENT_DIR="${LOCAL_WP_CONTENT_DIR:-${ROOT_DIR}/wp-content}"
TMP_DIR="${TMP_DIR:-${ROOT_DIR}/.tmp-release}"

REMOTE_HOST="${REMOTE_HOST:-}"
REMOTE_USER="${REMOTE_USER:-bitnami}"
REMOTE_WP_PATH="${REMOTE_WP_PATH:-/opt/bitnami/wordpress}"
REMOTE_WP_CLI="${REMOTE_WP_CLI:-wp}"
REMOTE_SSH_KEY="${REMOTE_SSH_KEY:-}"

DEV_URL="${DEV_URL:-http://localhost:8098}"
PROD_URL="${PROD_URL:-}"

DRY_RUN="${DRY_RUN:-1}" # 1=dry-run, 0=execute
CONFIRM_EXECUTE="${CONFIRM_EXECUTE:-0}"

fail() {
  echo "ERROR: $1" >&2
  exit 1
}

require_bin() {
  command -v "$1" >/dev/null 2>&1 || fail "missing required command: $1"
}

require_bin docker
require_bin rsync
require_bin ssh

[[ -n "${REMOTE_HOST}" ]] || fail "REMOTE_HOST is required"
[[ -n "${PROD_URL}" ]] || fail "PROD_URL is required"
[[ -f "${COMPOSE_FILE}" ]] || fail "COMPOSE_FILE not found: ${COMPOSE_FILE}"
[[ -d "${LOCAL_WP_CONTENT_DIR}" ]] || fail "LOCAL_WP_CONTENT_DIR not found: ${LOCAL_WP_CONTENT_DIR}"

mkdir -p "${TMP_DIR}"
LOCAL_DB_SQL="${TMP_DIR}/medlaw-local.sql"

SSH_OPTS="-o StrictHostKeyChecking=accept-new"
if [[ -n "${REMOTE_SSH_KEY}" ]]; then
  [[ -f "${REMOTE_SSH_KEY}" ]] || fail "REMOTE_SSH_KEY not found: ${REMOTE_SSH_KEY}"
  SSH_OPTS="${SSH_OPTS} -i ${REMOTE_SSH_KEY}"
fi

REMOTE="${REMOTE_USER}@${REMOTE_HOST}"
REMOTE_SQL="/tmp/medlaw-local.sql"
RSYNC_FLAGS="-az"
if [[ "${DRY_RUN}" == "1" ]]; then
  RSYNC_FLAGS="${RSYNC_FLAGS} --dry-run"
fi

echo "== MedLaw Lightsail Sync =="
echo "Mode: $([[ "${DRY_RUN}" == "1" ]] && echo "DRY-RUN" || echo "EXECUTE")"
echo "Remote: ${REMOTE}"
echo "Remote WP path: ${REMOTE_WP_PATH}"
echo "Local WP content: ${LOCAL_WP_CONTENT_DIR}"
echo "DEV_URL -> PROD_URL: ${DEV_URL} -> ${PROD_URL}"
echo ""

if [[ "${DRY_RUN}" != "1" && "${CONFIRM_EXECUTE}" != "1" ]]; then
  fail "set CONFIRM_EXECUTE=1 to run non-dry migration"
fi

echo "[1/6] Export local database from docker db container..."
docker compose -f "${COMPOSE_FILE}" exec -T db mysqldump -uwp -pwp wordpress > "${LOCAL_DB_SQL}"
echo "Local SQL exported: ${LOCAL_DB_SQL}"

echo "[2/6] Sync wp-content to Lightsail..."
rsync ${RSYNC_FLAGS} --delete \
  -e "ssh ${SSH_OPTS}" \
  "${LOCAL_WP_CONTENT_DIR}/" \
  "${REMOTE}:${REMOTE_WP_PATH}/wp-content/"

echo "[3/6] Upload SQL dump to Lightsail..."
rsync ${RSYNC_FLAGS} \
  -e "ssh ${SSH_OPTS}" \
  "${LOCAL_DB_SQL}" \
  "${REMOTE}:${REMOTE_SQL}"

if [[ "${DRY_RUN}" == "1" ]]; then
  echo "[4/6] (dry-run) Skip remote DB import and URL replacement"
  echo "[5/6] (dry-run) Skip remote cache/rewrite flush"
  echo "[6/6] Done (dry-run)"
  exit 0
fi

echo "[4/6] Import DB on Lightsail..."
ssh ${SSH_OPTS} "${REMOTE}" \
  "${REMOTE_WP_CLI} --path='${REMOTE_WP_PATH}' db import '${REMOTE_SQL}' --allow-root"

echo "[5/6] Replace URLs and flush rewrite/cache..."
ssh ${SSH_OPTS} "${REMOTE}" \
  "${REMOTE_WP_CLI} --path='${REMOTE_WP_PATH}' search-replace '${DEV_URL}' '${PROD_URL}' --all-tables --skip-columns=guid --allow-root"
ssh ${SSH_OPTS} "${REMOTE}" \
  "${REMOTE_WP_CLI} --path='${REMOTE_WP_PATH}' rewrite flush --hard --allow-root"
ssh ${SSH_OPTS} "${REMOTE}" \
  "${REMOTE_WP_CLI} --path='${REMOTE_WP_PATH}' cache flush --allow-root"

echo "[6/6] Migration execution completed"
