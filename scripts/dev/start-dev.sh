#!/usr/bin/env bash
set -euo pipefail

PROFILE="${1:-person}"

AWS_ACCESS_KEY_ID="$(aws configure get aws_access_key_id --profile "$PROFILE")"
AWS_SECRET_ACCESS_KEY="$(aws configure get aws_secret_access_key --profile "$PROFILE")"
AWS_SESSION_TOKEN="$(aws configure get aws_session_token --profile "$PROFILE" || true)"

if [[ -z "${AWS_ACCESS_KEY_ID}" || -z "${AWS_SECRET_ACCESS_KEY}" ]]; then
  echo "Missing AWS keys for profile: ${PROFILE}" >&2
  exit 1
fi

export AWS_ACCESS_KEY_ID
export AWS_SECRET_ACCESS_KEY
export AWS_SESSION_TOKEN

docker compose -f docker-compose.dev.yml up -d --force-recreate wordpress wpcli

echo "Dev stack started on http://localhost:8098 using AWS profile ${PROFILE}"

