#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms02-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Seller ${RUN_ID}"
SELLER_NAME="Tani E2E ${RUN_ID}"
SELLER_NAME_UPDATED="Tani E2E Updated ${RUN_ID}"
DESCRIPTION="Sayuran segar dari kebun E2E"
CONTACT="081234567890"
LOCATION="Desa E2E, Semarang"
LATITUDE="-6.9932000"
LONGITUDE="110.4203000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms02-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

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

assert_text() {
    local selector="$1"
    local expected="$2"
    local actual

    actual="$(agent-browser get text "$selector")"

    if [ "$actual" != "$expected" ]; then
        fail "${selector} expected '${expected}' but got '${actual}'"
    fi
}

assert_no_horizontal_overflow() {
    local page="$1"
    local fits

    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
    fi
}

pick_seller_location() {
    agent-browser click "[data-test=location-trigger]" >/dev/null
    agent-browser wait "[data-test=location-sheet]" >/dev/null
    agent-browser wait "[data-test=location-map]" >/dev/null
    agent-browser fill "[data-test=location-combobox-input]" "Desa E2E" >/dev/null
    agent-browser wait "[data-test=location-suggestion]" >/dev/null
    agent-browser click "[data-test=location-suggestion]" >/dev/null
    agent-browser wait "[data-test=location-marker]" >/dev/null
    agent-browser click "[data-test=location-confirm-button]" >/dev/null
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"

printf 'E2E seller user: %s\n' "$EMAIL"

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
verify_email "${EMAIL}"

agent-browser network route "**/locations/search*" --body "{\"results\":[{\"label\":\"${LOCATION}\",\"latitude\":-6.9932,\"longitude\":110.4203}]}" >/dev/null

agent-browser open "${BASE_URL}/seller/profile" >/dev/null
agent-browser wait --url "**/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_text "[data-test=seller-registration-status]" "Belum terdaftar"

agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#description" "${DESCRIPTION}" >/dev/null
agent-browser fill "#contact" "${CONTACT}" >/dev/null
pick_seller_location
assert_value "#location" "${LOCATION}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-status]" >/dev/null
assert_text "[data-test=seller-status]" "Aktif"

agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_value "#seller_name" "${SELLER_NAME}"
assert_value "#description" "${DESCRIPTION}"
assert_value "#contact" "${CONTACT}"
assert_value "#location" "${LOCATION}"
assert_value "#latitude" "${LATITUDE}"
assert_value "#longitude" "${LONGITUDE}"

agent-browser fill "#seller_name" "${SELLER_NAME_UPDATED}" >/dev/null
agent-browser fill "#description" "" >/dev/null
agent-browser scrollintoview "[data-test=update-seller-button]" >/dev/null
agent-browser click "[data-test=update-seller-button]" >/dev/null
agent-browser wait --text "Profil Seller berhasil diperbarui." >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_value "#seller_name" "${SELLER_NAME_UPDATED}"
assert_value "#description" ""
assert_value "#contact" "${CONTACT}"
assert_value "#location" "${LOCATION}"
assert_text "[data-test=seller-status]" "Aktif"

agent-browser click "[data-test=public-seller-link]" >/dev/null
agent-browser wait --url "**/sellers/**" >/dev/null
agent-browser wait --load networkidle >/dev/null
PUBLIC_URL="$(agent-browser get url)"
agent-browser wait --text "${SELLER_NAME_UPDATED}" >/dev/null
agent-browser wait --text "${CONTACT}" >/dev/null
agent-browser wait --text "${LOCATION}" >/dev/null
agent-browser wait --text "Belum ada produk aktif." >/dev/null
assert_no_horizontal_overflow "public seller profile"

agent-browser open "${BASE_URL}/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "seller profile form"

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=account-sheet]" >/dev/null
agent-browser wait 400 >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${PUBLIC_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${SELLER_NAME_UPDATED}" >/dev/null
agent-browser wait --text "${CONTACT}" >/dev/null
agent-browser wait --text "${LOCATION}" >/dev/null
agent-browser wait --text "Belum ada produk aktif." >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: register -> activate seller via location sheet -> edit profile -> public profile -> logout -> guest public profile\n'
