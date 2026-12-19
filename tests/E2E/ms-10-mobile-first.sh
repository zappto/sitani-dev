#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-mobile-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Mobile ${RUN_ID}"
VERIFIED_EMAIL="${E2E_VERIFIED_EMAIL:-test@example.com}"
VERIFIED_PASSWORD="${E2E_VERIFIED_PASSWORD:-password}"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-mobile-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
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

assert_min_height() {
    local selector="$1"
    local minimum="$2"
    local height

    height="$(agent-browser eval "(() => { const el = document.querySelector('${selector}'); return el ? Math.round(el.getBoundingClientRect().height) : 0; })()" 2>/dev/null)"

    if [ "${height:-0}" -lt "${minimum}" ]; then
        fail "${selector} height ${height} is below ${minimum}px"
    fi
}

show_path() {
    local path="$1"

    agent-browser open "${BASE_URL}${path}" >/dev/null
    agent-browser wait --load networkidle >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "register page"
assert_min_height "#name" 48
assert_min_height "#email" 48
assert_min_height "[data-test=register-user-button]" 48

agent-browser fill "#name" "${NAME}" >/dev/null
agent-browser fill "#email" "${EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null
verify_email "${EMAIL}"

agent-browser network route "**/locations/search*" --body '{"results":[{"label":"Semarang, Jawa Tengah, Indonesia","latitude":-6.9932,"longitude":110.4203}]}' >/dev/null

show_path "/seller/profile"
agent-browser wait --url "**/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "seller register page"

agent-browser wait "[data-test=mobile-topbar]" >/dev/null
agent-browser wait "[data-test=mobile-bottom-nav]" >/dev/null

NAV_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=mobile-nav-item]').length" 2>/dev/null)"
if [ "${NAV_COUNT:-0}" -lt 3 ]; then
    fail "expected at least 3 mobile nav items, got ${NAV_COUNT}"
fi

NAV_TARGETS_OK="$(agent-browser eval "[...document.querySelectorAll('[data-test=mobile-nav-item]')].every((el) => el.getBoundingClientRect().height >= 44)" 2>/dev/null)"
if [ "${NAV_TARGETS_OK}" != "true" ]; then
    fail "mobile nav has target below 44px"
fi

NAV_HREFS="$(agent-browser eval "JSON.stringify([...document.querySelectorAll('[data-test=mobile-nav-item]')].map((el) => el.getAttribute('href') || '').filter(Boolean))" 2>/dev/null)"
if echo "${NAV_HREFS}" | grep -q '""'; then
    fail "mobile nav item has empty href: ${NAV_HREFS}"
fi

agent-browser wait "[data-test=sidebar-menu-button]" >/dev/null
assert_min_height "[data-test=sidebar-menu-button]" 44
agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=account-sheet]" >/dev/null
agent-browser press Escape >/dev/null
agent-browser wait 600 >/dev/null
SHEET_AFTER_ESCAPE="$(agent-browser eval "document.querySelectorAll('[data-test=account-sheet]').length" 2>/dev/null)"
if [ "${SHEET_AFTER_ESCAPE}" != "0" ]; then
    fail "account sheet did not close with Escape"
fi

assert_min_height "#seller_name" 48
assert_min_height "#contact" 48
assert_min_height "[data-test=activate-seller-button]" 48
assert_min_height "[data-test=location-trigger]" 48
agent-browser fill "#seller_name" "Tani Mobile ${RUN_ID}" >/dev/null
agent-browser fill "#contact" "081234567890" >/dev/null
agent-browser click "[data-test=location-trigger]" >/dev/null
agent-browser wait "[data-test=location-sheet]" >/dev/null
agent-browser wait "[data-test=location-map]" >/dev/null
assert_min_height "[data-test=location-combobox-input]" 48
agent-browser fill "[data-test=location-combobox-input]" "Semarang" >/dev/null
agent-browser wait "[data-test=location-suggestion]" >/dev/null
agent-browser click "[data-test=location-suggestion]" >/dev/null
agent-browser wait "[data-test=location-marker]" >/dev/null
agent-browser click "[data-test=location-confirm-button]" >/dev/null
agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-status]" >/dev/null
assert_no_horizontal_overflow "seller profile page"
assert_min_height "[data-test=update-seller-button]" 44
assert_min_height "[data-test=public-seller-link]" 44
agent-browser click "[data-test=public-seller-link]" >/dev/null
agent-browser wait --url "**/sellers/**" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "public seller profile page"
agent-browser wait "[data-test=mobile-topbar]" >/dev/null

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=account-sheet]" >/dev/null
agent-browser wait 400 >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser wait 500 >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "login page"
assert_min_height "[data-test=login-button]" 48
assert_min_height "#email" 48

agent-browser fill "#email" "${VERIFIED_EMAIL}" >/dev/null
agent-browser fill "#password" "${VERIFIED_PASSWORD}" >/dev/null
agent-browser click "[data-test=login-button]" >/dev/null
agent-browser wait --url "**/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "dashboard page"
agent-browser wait "[data-test=dashboard-welcome]" >/dev/null
agent-browser wait "[data-test=mobile-topbar]" >/dev/null
agent-browser wait "[data-test=mobile-bottom-nav]" >/dev/null
CATALOG_NAV_OK="$(agent-browser eval "[...document.querySelectorAll('[data-test=mobile-nav-item]')].some((el) => el.getAttribute('href') === '/products')" 2>/dev/null)"
if [ "${CATALOG_NAV_OK}" != "true" ]; then
    fail "mobile bottom nav is missing the catalog link"
fi

show_path "/settings/profile"
assert_no_horizontal_overflow "settings profile page"
agent-browser wait "[data-test=mobile-bottom-nav]" >/dev/null
agent-browser wait "[data-test=settings-tabs]" >/dev/null
assert_min_height "[data-test=settings-tabs] [data-test=settings-tab]" 44

show_path "/settings/security"
CURRENT_URL="$(agent-browser get url 2>/dev/null || true)"
if echo "${CURRENT_URL}" | grep -q "confirm-password"; then
    assert_no_horizontal_overflow "confirm password page"
    agent-browser fill "#password" "${VERIFIED_PASSWORD}" >/dev/null
    agent-browser click "[data-test=confirm-password-button]" >/dev/null
    agent-browser wait --url "**/settings/security" >/dev/null
    agent-browser wait --load networkidle >/dev/null
fi
assert_no_horizontal_overflow "settings security page"
agent-browser wait "[data-test=settings-tabs]" >/dev/null

agent-browser open "${BASE_URL}/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"
if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: mobile auth pages, app shell, bottom nav, account sheet, dashboard, settings\n'
