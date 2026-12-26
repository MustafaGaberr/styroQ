#!/usr/bin/env bash
set -euo pipefail

BASE_URL="https://styroq.com"
MAX_RETRIES=3
RETRY_DELAY=3

while [[ $# -gt 0 ]]; do
  case "$1" in
    --base-url) BASE_URL="$2"; shift 2 ;;
    *)
      echo "Unknown argument: $1" >&2
      exit 2
      ;;
  esac
done

BASE_URL="${BASE_URL%/}"
FAILURES=0

check_url() {
  local path="$1"
  local expected_csv="$2"
  local label="$3"
  local url="${BASE_URL}${path}"
  local code="000"
  local attempt

  for attempt in $(seq 1 "$MAX_RETRIES"); do
    code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 20 "$url" || echo "000")"
    if [[ ",${expected_csv}," == *",${code},"* ]]; then
      echo "[PASS] ${label}: ${path} -> HTTP ${code}"
      return 0
    fi
    if [[ "$attempt" -lt "$MAX_RETRIES" ]]; then
      sleep "$RETRY_DELAY"
    fi
  done

  echo "[FAIL] ${label}: ${path} -> HTTP ${code} (expected: ${expected_csv})" >&2
  FAILURES=$((FAILURES + 1))
  return 1
}

echo "==> Running post-deployment health checks against ${BASE_URL}"

check_url "/" "200,301,302" "Root redirect" || true
check_url "/en" "200" "English storefront" || true
check_url "/ar" "200" "Arabic storefront" || true
check_url "/en/shop" "200" "English shop" || true
check_url "/en/checkout" "200,302" "English checkout accessible" || true
check_url "/ar/checkout" "200,302" "Arabic checkout accessible" || true
check_url "/blog/" "200,301,302" "WordPress blog" || true
check_url "/.env" "403,404" "Dotenv protection" || true
check_url "/build/manifest.json" "200" "Root Vite manifest" || true
check_url "/public/build/manifest.json" "200" "Public Vite manifest" || true

if [[ "$FAILURES" -gt 0 ]]; then
  echo "==> Health checks FAILED (${FAILURES} check(s))." >&2
  exit 1
fi

echo "==> All health checks PASSED."
