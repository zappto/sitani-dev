#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms01-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E User ${RUN_ID}"
PHONE="081234567890"
ADDRESS="Jl. E2E No. 1, Semarang"
LATITUDE="-6.9932000"
LONGITUDE="110.4203000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms01-e2e-${RUN_ID}}"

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

pick_profile_location() {
    agent-browser click "[data-test=location-trigger]" >/dev/null
    agent-browser wait "[data-test=location-sheet]" >/dev/null
    agent-browser wait "[data-test=location-map]" >/dev/null
    agent-browser fill "[data-test=location-combobox-input]" "Jl. E2E" >/dev/null
    agent-browser wait "[data-test=location-suggestion]" >/dev/null
    agent-browser click "[data-test=location-suggestion]" >/dev/null
    agent-browser wait "[data-test=location-marker]" >/dev/null
    agent-browser click "[data-test=location-confirm-button]" >/dev/null
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"

printf 'E2E user: %s\n' "$EMAIL"

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#name" "${NAME}" >/dev/null
agent-browser fill "#email" "${EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
agent-browser scrollintoview "[data-test=register-user-button]" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser network route "**/locations/search*" --body "{\"results\":[{\"label\":\"${ADDRESS}\",\"latitude\":-6.9932,\"longitude\":110.4203}]}" >/dev/null

agent-browser open "${BASE_URL}/settings/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#phone" "${PHONE}" >/dev/null
pick_profile_location
assert_value "#address" "${ADDRESS}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"
agent-browser scrollintoview "[data-test=update-profile-button]" >/dev/null
agent-browser click "[data-test=update-profile-button]" >/dev/null
agent-browser wait --text "Profile updated." >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null

assert_value "#phone" "${PHONE}"
assert_value "#address" "${ADDRESS}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=account-sheet]" >/dev/null
agent-browser wait 400 >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser fill "#email" "${EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=login-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${BASE_URL}/settings/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null

assert_value "#phone" "${PHONE}"
assert_value "#address" "${ADDRESS}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"

FITS_MOBILE="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

if [ "$FITS_MOBILE" != "true" ]; then
    fail "profile page overflows horizontally on mobile"
fi

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=account-sheet]" >/dev/null
agent-browser wait 400 >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null

printf 'E2E passed: register -> update profile with location sheet -> logout -> login -> persisted profile -> logout\n'
