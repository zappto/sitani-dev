#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms05-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Lokasi ${RUN_ID}"
LOCATION_LABEL="Simpang Lima, Semarang, Jawa Tengah, Indonesia"
LATITUDE="-6.9903000"
LONGITUDE="110.4229000"
SELLER_NAME="Tani Lokasi ${RUN_ID}"
CONTACT="081234567890"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms05-e2e-${RUN_ID}}"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

assert_value() {
    local selector="$1"
    local expected="$2"
    local actual

    actual="$(agent-browser get value "$selector")"

    if [ "$actual" != "$expected" ]; then
        fail "${selector} expected '${expected}' but got '${actual}'"
    fi
}

assert_no_horizontal_overflow() {
    local page="$1"
    local fits

    agent-browser set viewport 390 844 >/dev/null
    agent-browser wait 100 >/dev/null
    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
    fi
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"

printf 'E2E location user: %s\n' "$EMAIL"

agent-browser set viewport 1280 900 >/dev/null
agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#name" "${NAME}" >/dev/null
agent-browser fill "#email" "${EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser network route "**/locations/search*" --body "{\"results\":[{\"label\":\"${LOCATION_LABEL}\",\"latitude\":-6.9903,\"longitude\":110.4229},{\"label\":\"Semarang, Jawa Tengah, Indonesia\",\"latitude\":-6.9932,\"longitude\":110.4203}]}" >/dev/null

agent-browser open "${BASE_URL}/settings/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-map]" >/dev/null

agent-browser fill "[data-test=location-combobox-input]" "Simpang Lima" >/dev/null
agent-browser wait "[data-test=location-suggestion]" >/dev/null
agent-browser click "[data-test=location-suggestion]" >/dev/null
agent-browser wait "[data-test=location-marker]" >/dev/null
agent-browser wait --text "Titik lokasi ditetapkan." >/dev/null

assert_value "#address" "${LOCATION_LABEL}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"

agent-browser scrollintoview "[data-test=update-profile-button]" >/dev/null
agent-browser click "[data-test=update-profile-button]" >/dev/null
agent-browser wait --text "Profile updated." >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_value "#address" "${LOCATION_LABEL}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"
agent-browser wait "[data-test=location-marker]" >/dev/null

assert_no_horizontal_overflow "profile location picker"
agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${BASE_URL}/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-map]" >/dev/null

agent-browser fill "[data-test=location-combobox-input]" "Simpang Lima" >/dev/null
agent-browser wait "[data-test=location-suggestion]" >/dev/null
agent-browser click "[data-test=location-suggestion]" >/dev/null
agent-browser wait "[data-test=location-marker]" >/dev/null
agent-browser wait --text "Titik lokasi ditetapkan." >/dev/null

assert_value "#location" "${LOCATION_LABEL}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"

agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#contact" "${CONTACT}" >/dev/null
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null

assert_value "#location" "${LOCATION_LABEL}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"
agent-browser wait "[data-test=location-marker]" >/dev/null

assert_no_horizontal_overflow "seller location picker"
agent-browser set viewport 1280 900 >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: auto-search combobox -> set location -> profile persistence -> seller activation persistence -> mobile\n'
