#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8098}"
TIMEOUT_SECONDS="${TIMEOUT_SECONDS:-15}"

pass_count=0
fail_count=0

log_pass() {
  pass_count=$((pass_count + 1))
  echo "[PASS] $1"
}

log_fail() {
  fail_count=$((fail_count + 1))
  echo "[FAIL] $1"
}

http_status() {
  local url="$1"
  curl -sS -o /dev/null -w "%{http_code}" --max-time "${TIMEOUT_SECONDS}" "$url" || echo "000"
}

http_body() {
  local url="$1"
  curl -sS --max-time "${TIMEOUT_SECONDS}" "$url" || true
}

http_headers() {
  local url="$1"
  curl -sSI --max-time "${TIMEOUT_SECONDS}" "$url" || true
}

check_status_200() {
  local name="$1"
  local url="$2"
  local status
  status="$(http_status "$url")"
  if [[ "$status" == "200" ]]; then
    log_pass "${name} -> 200"
  else
    log_fail "${name} -> expected 200, got ${status} (${url})"
  fi
}

echo "MedLaw smoke check target: ${BASE_URL}"

check_status_200 "Home" "${BASE_URL}/"
check_status_200 "Case Review" "${BASE_URL}/case-review/"
check_status_200 "Chinese Home" "${BASE_URL}/zh/"
check_status_200 "Topics API" "${BASE_URL}/wp-json/medlaw/v1/topics"

api_headers="$(http_headers "${BASE_URL}/wp-json/medlaw/v1/topics")"
if grep -qiE '^content-type:\s*application/json' <<<"$api_headers"; then
  log_pass "Topics API content-type is JSON"
else
  log_fail "Topics API content-type is not JSON"
fi

api_body="$(http_body "${BASE_URL}/wp-json/medlaw/v1/topics")"
if grep -q '"items"' <<<"$api_body"; then
  log_pass "Topics API body includes items field"
else
  log_fail "Topics API body missing items field"
fi

home_body="$(http_body "${BASE_URL}/")"
if grep -q 'rel="canonical"' <<<"$home_body"; then
  log_pass "Home includes canonical tag"
else
  log_fail "Home missing canonical tag"
fi

if grep -q 'hreflang="en"' <<<"$home_body" && grep -q 'hreflang="zh"' <<<"$home_body"; then
  log_pass "Home includes hreflang en/zh"
else
  log_fail "Home missing hreflang en/zh"
fi

zh_body="$(http_body "${BASE_URL}/zh/")"
if grep -q '<html lang="zh' <<<"$zh_body"; then
  log_pass "ZH page language attribute is zh*"
else
  log_fail "ZH page language attribute is not zh*"
fi

echo ""
echo "Smoke summary: ${pass_count} passed, ${fail_count} failed"
if [[ "${fail_count}" -gt 0 ]]; then
  exit 1
fi
