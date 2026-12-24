#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8012}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms12-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms12-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Laporan ${RUN_ID}"
BUYER_NAME="Pembeli Laporan ${RUN_ID}"
CONTACT="081234567890"
PRODUCT_PREFIX="MS12REP-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Segar"
PRODUCT_PRICE="5000"
PRODUCT_UNIT="ikat"
PRODUCT_QTY="5"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms12-report-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

assert_text_contains() {
    local selector="$1"
    local expected="$2"
    local actual

    actual="$(agent-browser get text "$selector")"

    if [[ "$actual" != *"$expected"* ]]; then
        fail "${selector} expected to contain '${expected}' but got '${actual}'"
    fi
}

assert_body_not_contains() {
    local expected="$1"
    local found

    found="$(agent-browser eval "document.body.innerText.includes(${expected@Q})" 2>/dev/null)"

    if [ "$found" = "true" ]; then
        fail "page body should not contain '${expected}'"
    fi
}

assert_no_horizontal_overflow() {
    local page="$1"
    local fits

    agent-browser wait 150 >/dev/null
    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
    fi
}

assert_min_target_height() {
    local selector="$1"
    local page="$2"
    local small

    small="$(agent-browser eval "(() => { const items = Array.from(document.querySelectorAll(${selector@Q})); if (items.length === 0) return -1; return items.filter((item) => item.getBoundingClientRect().height < 44).length; })()" 2>/dev/null)"

    if [ "$small" = "-1" ]; then
        fail "${page}: no elements found for ${selector}"
    fi

    if [ "$small" != "0" ]; then
        fail "${page}: ${small} controls below 44px for ${selector}"
    fi
}

stub_location_search() {
    local label="$1"
    local latitude="$2"
    local longitude="$3"

    agent-browser network unroute "**/locations/search*" >/dev/null 2>&1 || true
    agent-browser network unroute "**/locations/reverse*" >/dev/null 2>&1 || true
    agent-browser network route "**/locations/search*" --body "{\"results\":[{\"label\":\"${label}\",\"latitude\":${latitude},\"longitude\":${longitude}}]}" >/dev/null
}

pick_location() {
    local query="$1"

    agent-browser wait "[data-test=location-trigger]" >/dev/null
    agent-browser scrollintoview "[data-test=location-trigger]" >/dev/null
    agent-browser click "[data-test=location-trigger]" >/dev/null
    agent-browser wait "[data-test=location-sheet]" >/dev/null
    agent-browser wait "[data-test=location-map]" >/dev/null
    agent-browser fill "[data-test=location-combobox-input]" "${query}" >/dev/null
    agent-browser wait "[data-test=location-suggestion]" >/dev/null
    agent-browser click "[data-test=location-suggestion]" >/dev/null
    agent-browser wait "[data-test=location-marker]" >/dev/null
    agent-browser wait --text "Titik lokasi ditetapkan." >/dev/null
    agent-browser click "[data-test=location-confirm-button]" >/dev/null
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
}

select_option_by_label() {
    local selector="$1"
    local label="$2"
    local selected

    selected="$(agent-browser eval "(() => { const select = document.querySelector(${selector@Q}); if (!(select instanceof HTMLSelectElement)) return false; const option = Array.from(select.options).find((item) => item.textContent?.trim() === ${label@Q}); if (!option) return false; select.value = option.value; select.dispatchEvent(new Event('change', { bubbles: true })); return true; })()" 2>/dev/null)"

    if [ "$selected" != "true" ]; then
        fail "option '${label}' not found on ${selector}"
    fi
}

logout_user() {
    agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
    agent-browser wait "[data-test=logout-button]" >/dev/null
    agent-browser click "[data-test=logout-button]" >/dev/null
    agent-browser wait --url "**/login" >/dev/null
    agent-browser wait --load networkidle >/dev/null
}

login_user() {
    local email="$1"

    agent-browser open "${BASE_URL}/login" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser fill "#email" "${email}" >/dev/null
    agent-browser fill "#password" "${PASSWORD}" >/dev/null
    agent-browser click "[data-test=login-button]" >/dev/null
    agent-browser wait --url "**/dashboard" >/dev/null
    agent-browser wait --load networkidle >/dev/null
}

register_verified_user() {
    local name="$1"
    local email="$2"

    agent-browser open "${BASE_URL}/register" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser fill "#name" "${name}" >/dev/null
    agent-browser fill "#email" "${email}" >/dev/null
    agent-browser fill "#password" "${PASSWORD}" >/dev/null
    agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
    agent-browser click "[data-test=register-user-button]" >/dev/null
    agent-browser wait --url "**/email/verify" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    verify_email "${email}"
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E report seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E report buyer: %s\n' "${BUYER_EMAIL}"

agent-browser set viewport 1280 900 >/dev/null

register_verified_user "${SELLER_NAME}" "${SELLER_EMAIL}"

stub_location_search "Semarang Seller ${RUN_ID}" "${LOCATION_LAT}" "${LOCATION_LON}"
agent-browser open "${BASE_URL}/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null
agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#contact" "${CONTACT}" >/dev/null
pick_location "Semarang"
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${BASE_URL}/seller/products/create" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null
stub_location_search "${LOCATION_LABEL}" "${LOCATION_LAT}" "${LOCATION_LON}"
agent-browser fill "#name" "${PRODUCT_NAME}" >/dev/null
select_option_by_label "#category_id" "Sayuran"
agent-browser fill "#description" "Sayuran segar untuk laporan ${RUN_ID}" >/dev/null
agent-browser fill "#price" "${PRODUCT_PRICE}" >/dev/null
agent-browser fill "#unit" "${PRODUCT_UNIT}" >/dev/null
agent-browser fill "#stock" "${PRODUCT_QTY}" >/dev/null
pick_location "Simpang Lima"
agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

logout_user

register_verified_user "${BUYER_NAME}" "${BUYER_EMAIL}"

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-link]" >/dev/null
agent-browser click "[data-test=catalog-product-link]" >/dev/null
agent-browser wait --url "**/products/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
agent-browser click "[data-test=order-product-link]" >/dev/null
agent-browser wait --url "**/products/*/order" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=checkout-form]" >/dev/null
agent-browser fill "[data-test=order-quantity]" "2" >/dev/null
agent-browser scrollintoview "[data-test=submit-order-button]" >/dev/null
agent-browser click "[data-test=submit-order-button]" >/dev/null
agent-browser wait --url "**/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null

logout_user
login_user "${SELLER_EMAIL}"
agent-browser open "${BASE_URL}/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
agent-browser click "li:first-child [data-test=order-card] [data-test=order-detail-link]" >/dev/null
agent-browser wait --url "**/seller/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-order-detail]" >/dev/null
agent-browser click "[data-test=order-action-accept]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=order-status]')?.textContent?.trim() === 'Diterima'" >/dev/null
agent-browser click "[data-test=order-action-process]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=order-status]')?.textContent?.trim() === 'Diproses'" >/dev/null
agent-browser click "[data-test=order-action-complete]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=order-status]')?.textContent?.trim() === 'Selesai'" >/dev/null

agent-browser open "${BASE_URL}/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=dashboard-seller-report-link]" >/dev/null
agent-browser wait "[data-test=nav-seller-reports]" >/dev/null
agent-browser click "[data-test=dashboard-seller-report-link]" >/dev/null
agent-browser wait --url "**/seller/reports" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=report-period-form]" >/dev/null

assert_text_contains "h1" "Laporan Penjualan"
assert_text_contains "[data-test=report-revenue]" "10.000"
assert_text_contains "[data-test=report-total-orders]" "1"
assert_text_contains "[data-test=report-completed-orders]" "1"
assert_text_contains "[data-test=report-top-product-row]" "${PRODUCT_NAME}"
assert_text_contains "[data-test=report-top-product-row]" "2 ${PRODUCT_UNIT}"
assert_text_contains "[data-test=report-top-product-row]" "10.000"
assert_body_not_contains "${BUYER_NAME}"
assert_body_not_contains "${BUYER_EMAIL}"
DEFAULT_RANGE="$(agent-browser get text "[data-test=report-range]")"

agent-browser click "[data-test=report-period-label-7d]" >/dev/null
agent-browser click "[data-test=report-period-submit]" >/dev/null
agent-browser wait --url "**/seller/reports?period=7d" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=report-period-form]" >/dev/null
SEVEN_DAY_RANGE="$(agent-browser get text "[data-test=report-range]")"

if [ "${SEVEN_DAY_RANGE}" = "${DEFAULT_RANGE}" ]; then
    fail "7d period range did not change from default 30d range"
fi

assert_text_contains "[data-test=report-revenue]" "10.000"
assert_text_contains "[data-test=report-top-product-row]" "${PRODUCT_NAME}"
CHECKED_7D="$(agent-browser eval "document.querySelector('[data-test=report-period-7d]')?.checked === true" 2>/dev/null)"

if [ "${CHECKED_7D}" != "true" ]; then
    fail "7d radio should be checked after filtering"
fi

agent-browser click "[data-test=report-period-label-90d]" >/dev/null
agent-browser click "[data-test=report-period-submit]" >/dev/null
agent-browser wait --url "**/seller/reports?period=90d" >/dev/null
agent-browser wait --load networkidle >/dev/null
NINETY_DAY_RANGE="$(agent-browser get text "[data-test=report-range]")"

if [ "${NINETY_DAY_RANGE}" = "${SEVEN_DAY_RANGE}" ]; then
    fail "90d period range did not change from 7d range"
fi

agent-browser set viewport 390 844 >/dev/null
agent-browser wait 150 >/dev/null
assert_no_horizontal_overflow "seller report mobile"
assert_min_target_height "[data-test=report-period-submit], [data-test=report-period-label-7d], [data-test=report-period-label-30d], [data-test=report-period-label-90d]" "seller report mobile"
agent-browser set viewport 1280 900 >/dev/null

logout_user
login_user "${BUYER_EMAIL}"
agent-browser open "${BASE_URL}/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null

if agent-browser eval "document.querySelector('[data-test=nav-seller-reports]') !== null || document.querySelector('[data-test=dashboard-seller-report-link]') !== null" 2>/dev/null | grep -q true; then
    fail "buyer should not see seller report navigation or dashboard link"
fi

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: completed order -> seller sales report -> period filter -> mobile -> buyer hidden\n'
