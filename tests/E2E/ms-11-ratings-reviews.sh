#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_EMAIL="${E2E_ADMIN_EMAIL:-admin@sitani.test}"
ADMIN_PASSWORD="${E2E_ADMIN_PASSWORD:-password}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms11-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms11-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Ulasan ${RUN_ID}"
BUYER_NAME="Pembeli Ulasan ${RUN_ID}"
CONTACT="081234567890"
PRODUCT_PREFIX="MS11REV-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Segar"
PRODUCT_PRICE="5000"
PRODUCT_UNIT="ikat"
PRODUCT_QTY="5"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
REVIEW_BODY="Sayuran segar dan sesuai pesanan ${RUN_ID}"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms11-review-e2e-${RUN_ID}}"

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

assert_selector_not_contains() {
    local selector="$1"
    local expected="$2"
    local found

    found="$(agent-browser eval "(() => { const el = document.querySelector(${selector@Q}); return (el?.textContent ?? '').includes(${expected@Q}); })()" 2>/dev/null)"

    if [ "$found" = "true" ]; then
        fail "${selector} should not contain '${expected}'"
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
    local password="${2:-${PASSWORD}}"

    agent-browser open "${BASE_URL}/login" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser fill "#email" "${email}" >/dev/null
    agent-browser fill "#password" "${password}" >/dev/null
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

set_range_value() {
    local selector="$1"
    local value="$2"

    agent-browser eval "(() => { const input = document.querySelector(${selector@Q}); if (!(input instanceof HTMLInputElement)) return 'missing'; const setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set; if (!setter) return 'no-setter'; setter.call(input, ${value@Q}); input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); return input.value; })()" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
command -v curl >/dev/null 2>&1 || fail "curl is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E review seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E review buyer: %s\n' "${BUYER_EMAIL}"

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
agent-browser fill "#description" "Sayuran segar untuk ulasan ${RUN_ID}" >/dev/null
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
DETAIL_URL="$(agent-browser get url)"
assert_text_contains "[data-test=product-rating-summary]" "Belum ada ulasan"
assert_text_contains "[data-test=product-reviews-empty]" "Belum ada ulasan"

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
ORDER_URL="$(agent-browser get url)"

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
logout_user

login_user "${BUYER_EMAIL}"
agent-browser open "${ORDER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
agent-browser wait "[data-test=review-create-link]" >/dev/null
assert_text_contains "[data-test=order-review-section]" "Tulis Ulasan"
agent-browser click "[data-test=review-create-link]" >/dev/null
agent-browser wait --url "**/orders/*/review" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=review-form]" >/dev/null

agent-browser set viewport 390 844 >/dev/null
assert_no_horizontal_overflow "review form mobile"
assert_min_target_height "[data-test=submit-review-button], [data-test=review-back-link], [data-test=review-rating]" "review form mobile"
agent-browser set viewport 1280 900 >/dev/null

set_range_value "[data-test=review-rating]" "5"
agent-browser wait --fn "document.querySelector('[data-test=review-rating-output]')?.textContent?.trim() === '5 / 5'" >/dev/null
agent-browser fill "[data-test=review-body]" "${REVIEW_BODY}" >/dev/null
agent-browser scrollintoview "[data-test=submit-review-button]" >/dev/null
agent-browser click "[data-test=submit-review-button]" >/dev/null
agent-browser wait --url "${ORDER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-review-summary]" >/dev/null
assert_text_contains "[data-test=order-review-summary]" "5 / 5"
assert_text_contains "[data-test=order-review-summary]" "${REVIEW_BODY}"

REVIEW_LINK_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=review-create-link]').length" 2>/dev/null | tr -d '"')"

if [ "${REVIEW_LINK_COUNT}" != "0" ]; then
    fail "review link should disappear after review submission"
fi

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_text_contains "[data-test=product-rating-summary]" "5,0 / 5"
assert_text_contains "[data-test=product-rating-summary]" "(1 ulasan)"
agent-browser wait "[data-test=product-review-item]" >/dev/null
assert_text_contains "[data-test=product-review-item]" "${REVIEW_BODY}"
assert_text_contains "[data-test=product-review-item]" "Pembeli Terverifikasi"
assert_selector_not_contains "[data-test=product-review-item]" "${BUYER_NAME}"
assert_selector_not_contains "[data-test=product-review-item]" "${BUYER_EMAIL}"
assert_selector_not_contains "[data-test=product-detail]" "${BUYER_NAME}"
assert_selector_not_contains "[data-test=product-detail]" "${BUYER_EMAIL}"
SELLER_PROFILE_URL="$(agent-browser eval "document.querySelector('[data-test=seller-profile-link]')?.getAttribute('href') ?? ''" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [[ "$SELLER_PROFILE_URL" == /* ]]; then
    SELLER_PROFILE_URL="${BASE_URL}${SELLER_PROFILE_URL}"
fi

agent-browser open "${SELLER_PROFILE_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-rating-summary]" >/dev/null
assert_text_contains "[data-test=seller-rating-summary]" "5,0 / 5"
assert_text_contains "[data-test=seller-product-rating]" "5,0 / 5"
assert_selector_not_contains "[data-test=seller-rating-summary]" "${BUYER_NAME}"

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-rating]" >/dev/null
assert_text_contains "[data-test=catalog-product-rating]" "5,0 / 5"

logout_user
login_user "${ADMIN_EMAIL}" "${ADMIN_PASSWORD}"
agent-browser open "${BASE_URL}/admin/reviews" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-review-row]" >/dev/null
assert_text_contains "[data-test=admin-review-row]" "${PRODUCT_NAME}"
assert_text_contains "[data-test=admin-review-row]" "${REVIEW_BODY}"
assert_text_contains "[data-test=admin-review-row]" "${BUYER_NAME}"
assert_text_contains "[data-test=admin-review-row]" "Tampil"

agent-browser set viewport 390 844 >/dev/null
assert_no_horizontal_overflow "admin reviews mobile"
assert_min_target_height "[data-test=admin-review-takedown-button]" "admin reviews mobile"
agent-browser set viewport 1280 900 >/dev/null

agent-browser click "[data-test=admin-review-takedown-button]" >/dev/null
agent-browser wait "[data-test=review-takedown-sheet]" >/dev/null
agent-browser wait 250 >/dev/null
agent-browser click "[data-test=confirm-review-takedown-button]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=admin-review-status]')?.textContent?.trim() === 'Disembunyikan'" >/dev/null

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_text_contains "[data-test=product-rating-summary]" "Belum ada ulasan"
assert_selector_not_contains "[data-test=product-detail]" "${REVIEW_BODY}"

REVIEW_ITEMS="$(agent-browser eval "document.querySelectorAll('[data-test=product-review-item]').length" 2>/dev/null | tr -d '"')"

if [ "${REVIEW_ITEMS}" != "0" ]; then
    fail "hidden review should not appear on product detail"
fi

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_no_horizontal_overflow "product detail mobile"
agent-browser set viewport 1280 900 >/dev/null
logout_user
login_user "${BUYER_EMAIL}"
agent-browser set viewport 390 844 >/dev/null
agent-browser open "${ORDER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
assert_no_horizontal_overflow "order detail mobile"
assert_text_contains "[data-test=order-review-summary]" "Disembunyikan"
assert_text_contains "[data-test=order-review-summary]" "${REVIEW_BODY}"
agent-browser set viewport 1280 900 >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: completed order -> review -> product/seller rating -> admin takedown -> hidden publicly -> mobile\n'
