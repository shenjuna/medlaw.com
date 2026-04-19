#!/usr/bin/env bash
set -euo pipefail

export BASE_URL="${BASE_URL:-http://localhost:8098}"
export AWS_PROFILE="${AWS_PROFILE:-person}"
export AWS_REGION="${AWS_REGION:-us-west-1}"
export AWS_BUCKET="${AWS_BUCKET:-medlaw.com}"

if [[ ! -d node_modules/playwright ]]; then
  npm install
fi

npx playwright install chromium
npm run qa:run

