#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms09-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms09-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Rilis ${RUN_ID}"
BUYER_NAME="Pembeli Rilis ${RUN_ID}"
CONTACT="081234567890"
PRODUCT_PREFIX="MS09REL-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Segar"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms09-release-e2e-${RUN_ID}}"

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
    local height

    height="$(agent-browser eval "(() => { const el = document.querySelector(${selector@Q}); return el ? Math.round(el.getBoundingClientRect().height) : 0; })()" 2>/dev/null | tr -d '"')"

    if [ "${height:-0}" -lt 44 ]; then
        fail "${page}: ${selector} height ${height} is below 44px"
    fi
}

assert_accessible_names() {
    local page="$1"
    local result

    result="$(agent-browser eval "(() => { const controls = [...document.querySelectorAll('button, a')]; return controls.every((el) => (el.textContent?.trim().length ?? 0) > 0 || (el.getAttribute('aria-label')?.trim().length ?? 0) > 0); })()" 2>/dev/null)"

    if [ "$result" != "true" ]; then
        fail "${page}: control without accessible name"
    fi

    result="$(agent-browser eval "[...document.querySelectorAll('img')].every((img) => (img.getAttribute('alt')?.trim().length ?? 0) > 0)" 2>/dev/null)"

    if [ "$result" != "true" ]; then
        fail "${page}: image without alt text"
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

wait_text() {
    local selector="$1"
    local expected="$2"

    agent-browser wait --fn "document.querySelector(${selector@Q})?.textContent?.trim() === ${expected@Q}" >/dev/null
}

wait_status() {
    local label="$1"

    agent-browser wait --fn "document.querySelector('[data-test=order-status]')?.textContent?.trim() === ${label@Q}" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E release seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E release buyer: %s\n' "${BUYER_EMAIL}"

agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#email" "${SELLER_EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null
verify_email "${SELLER_EMAIL}"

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
agent-browser fill "#description" "Sayuran segar untuk rilis ${RUN_ID}" >/dev/null
agent-browser fill "#price" "5000" >/dev/null
agent-browser fill "#unit" "kg" >/dev/null
agent-browser fill "#stock" "5" >/dev/null
pick_location "Simpang Lima"
agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

logout_user

agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#name" "${BUYER_NAME}" >/dev/null
agent-browser fill "#email" "${BUYER_EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser fill "#password_confirmation" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null
verify_email "${BUYER_EMAIL}"

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-link]" >/dev/null
agent-browser click "[data-test=catalog-product-link]" >/dev/null
agent-browser wait --url "**/products/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_accessible_names "product detail"
DETAIL_URL="$(agent-browser get url)"

agent-browser click "[data-test=order-product-link]" >/dev/null
agent-browser wait --url "**/products/*/order" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=checkout-form]" >/dev/null
agent-browser fill "[data-test=order-quantity]" "2" >/dev/null
agent-browser fill "[data-test=order-notes]" "Ambil sore hari ${RUN_ID}" >/dev/null
agent-browser scrollintoview "[data-test=submit-order-button]" >/dev/null
agent-browser click "[data-test=submit-order-button]" >/dev/null
agent-browser wait --url "**/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
wait_status "Menunggu Konfirmasi"
ORDER_URL="$(agent-browser get url)"
ORDER_NUMBER="$(agent-browser get text '[data-test=order-detail-number]')"

agent-browser open "${BASE_URL}/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=dashboard-welcome]" >/dev/null
wait_text "[data-test=dashboard-buyer-total-orders]" "1"
wait_text "[data-test=dashboard-buyer-active-orders]" "1"
wait_text "[data-test=dashboard-buyer-completed-orders]" "0"
assert_text_contains "[data-test=dashboard-buyer-order]" "${ORDER_NUMBER}"
agent-browser wait "[data-test=dashboard-notifications-empty]" >/dev/null
wait_text "[data-test=dashboard-unread-count]" "0"
agent-browser set viewport 390 844 >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "buyer dashboard mobile"
assert_min_target_height "[data-test=dashboard-orders-link]" "buyer dashboard mobile"
assert_min_target_height "[data-test=dashboard-notifications-link]" "buyer dashboard mobile"
agent-browser set viewport 1280 900 >/dev/null

logout_user
login_user "${SELLER_EMAIL}"

wait_text "[data-test=dashboard-seller-active-products]" "1"
wait_text "[data-test=dashboard-seller-out-of-stock-products]" "0"
wait_text "[data-test=dashboard-seller-pending-orders]" "1"
wait_text "[data-test=dashboard-seller-total-orders]" "1"
assert_text_contains "[data-test=dashboard-seller-order]" "${ORDER_NUMBER}"
wait_text "[data-test=dashboard-unread-count]" "1"
agent-browser wait "[data-test=dashboard-notification-item]" >/dev/null
assert_text_contains "[data-test=dashboard-notification-item]" "${ORDER_NUMBER}"
agent-browser click "[data-test=dashboard-notifications-link]" >/dev/null
agent-browser wait --url "**/notifications" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=notifications-page]" >/dev/null
wait_text "[data-test=notifications-unread-count]" "1"
agent-browser wait "[data-test=notification-item]" >/dev/null
assert_text_contains "[data-test=notification-title]" "Pesanan Baru"
assert_text_contains "[data-test=notification-message]" "${ORDER_NUMBER}"
agent-browser click "[data-test=notification-read-button]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=notifications-unread-count]')?.textContent?.trim() === '0'" >/dev/null
agent-browser wait --fn "document.body.innerText.includes('Notifikasi ditandai sudah dibaca.')" >/dev/null

agent-browser open "${BASE_URL}/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
agent-browser click "[data-test=order-card] [data-test=order-detail-link]" >/dev/null
agent-browser wait --url "**/seller/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-order-detail]" >/dev/null
wait_status "Menunggu Konfirmasi"
agent-browser click "[data-test=order-action-accept]" >/dev/null
wait_status "Diterima"
agent-browser wait "[data-test=order-action-process]" >/dev/null
agent-browser click "[data-test=order-action-process]" >/dev/null
wait_status "Diproses"
agent-browser wait "[data-test=order-action-complete]" >/dev/null
agent-browser click "[data-test=order-action-complete]" >/dev/null
wait_status "Selesai"
agent-browser wait --load networkidle >/dev/null

logout_user
login_user "${BUYER_EMAIL}"

wait_text "[data-test=dashboard-buyer-total-orders]" "1"
wait_text "[data-test=dashboard-buyer-active-orders]" "0"
wait_text "[data-test=dashboard-buyer-completed-orders]" "1"
wait_text "[data-test=dashboard-unread-count]" "3"
agent-browser wait "[data-test=dashboard-notification-item]" >/dev/null
assert_text_contains "[data-test=dashboard-notification-item]" "${ORDER_NUMBER}"
agent-browser click "[data-test=dashboard-notifications-link]" >/dev/null
agent-browser wait --url "**/notifications" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=notifications-page]" >/dev/null
wait_text "[data-test=notifications-unread-count]" "3"
NOTIFICATION_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=notification-item]').length" 2>/dev/null | tr -d '"')"

if [ "${NOTIFICATION_COUNT}" != "3" ]; then
    fail "expected 3 buyer notifications but got ${NOTIFICATION_COUNT}"
fi

assert_accessible_names "notifications desktop"
agent-browser set viewport 390 844 >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "notifications mobile"
assert_min_target_height "[data-test=notifications-mark-all-read-button]" "notifications mobile"
assert_min_target_height "[data-test=notification-link]" "notifications mobile"
agent-browser set viewport 1280 900 >/dev/null

NOTIFICATION_HREF="$(agent-browser eval "document.querySelector('[data-test=notification-link]')?.getAttribute('href') ?? ''" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [[ "${NOTIFICATION_HREF}" != /orders/* ]]; then
    fail "notification link expected /orders/* but got '${NOTIFICATION_HREF}'"
fi

agent-browser click "[data-test=notifications-mark-all-read-button]" >/dev/null
agent-browser wait --fn "document.querySelector('[data-test=notifications-unread-count]')?.textContent?.trim() === '0'" >/dev/null
agent-browser wait --fn "document.body.innerText.includes('Semua notifikasi ditandai sudah dibaca.')" >/dev/null
READ_BUTTONS="$(agent-browser eval "document.querySelectorAll('[data-test=notification-read-button]').length" 2>/dev/null | tr -d '"')"

if [ "${READ_BUTTONS}" != "0" ]; then
    fail "read buttons should disappear after mark all read"
fi

agent-browser open "${ORDER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
wait_status "Selesai"
assert_text_contains "[data-test=order-item]" "${PRODUCT_NAME}"
assert_accessible_names "order detail"

agent-browser open "${BASE_URL}/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null
wait_text "[data-test=dashboard-unread-count]" "0"
agent-browser wait "[data-test=dashboard-notification-item]" >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: release readiness register -> seller product -> order -> notifications -> status completed -> dashboard -> mobile/a11y\n'
