#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
WORK_DIR="/tmp/opencode/ms06-${RUN_ID}"
mkdir -p "${WORK_DIR}"
SELLER_EMAIL="e2e-ms06-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms06-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Pesanan ${RUN_ID}"
BUYER_NAME="Pembeli Pesanan ${RUN_ID}"
PRODUCT_PREFIX="MS06ORD-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Segar"
PRODUCT_QTY="5"
PRODUCT_PRICE="5000"
PRODUCT_UNIT="kg"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms06-order-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

trap close_browser EXIT

assert_text() {
    local selector="$1"
    local expected="$2"
    local actual

    actual="$(agent-browser get text "$selector")"

    if [ "$actual" != "$expected" ]; then
        fail "${selector} expected '${expected}' but got '${actual}'"
    fi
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

wait_sheet_closed() {
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
}

wait_status() {
    local label="$1"

    agent-browser wait --fn "document.querySelector('[data-test=order-status]')?.textContent?.trim() === ${label@Q}" >/dev/null
}

wait_payment_status() {
    local label="$1"

    agent-browser wait --fn "document.querySelector('[data-test=order-payment-status]')?.textContent?.trim() === ${label@Q}" >/dev/null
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
    wait_sheet_closed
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

open_product_detail() {
    agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=catalog-product-link]" >/dev/null
    agent-browser click "[data-test=catalog-product-link]" >/dev/null
    agent-browser wait --url "**/products/*" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=product-detail]" >/dev/null
}

create_order() {
    local quantity="$1"
    local notes="$2"
    local output_file="$3"

    agent-browser open "${DETAIL_URL}" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=product-detail]" >/dev/null
    agent-browser click "[data-test=order-product-link]" >/dev/null
    agent-browser wait --url "**/products/*/order" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=checkout-form]" >/dev/null

    assert_text "[data-test=checkout-product-name]" "${PRODUCT_NAME}"
    agent-browser fill "[data-test=order-quantity]" "${quantity}" >/dev/null
    agent-browser fill "[data-test=order-notes]" "${notes}" >/dev/null
    agent-browser scrollintoview "[data-test=submit-order-button]" >/dev/null
    agent-browser click "[data-test=submit-order-button]" >/dev/null
    agent-browser wait --url "**/orders/*" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
    wait_status "Menunggu Konfirmasi"

    local order_url order_number
    order_url="$(agent-browser get url)"
    order_number="$(agent-browser get text '[data-test=order-detail-number]')"
    printf '%s\n%s\n' "${order_url}" "${order_number}" > "${output_file}"
}

apply_order_filter() {
    local label="$1"

    select_option_by_label "#status" "${label}"
    agent-browser scrollintoview "[data-test=order-filter-submit]" >/dev/null
    agent-browser click "[data-test=order-filter-submit]" >/dev/null
    agent-browser wait --load networkidle >/dev/null
}

order_card_count() {
    agent-browser eval "document.querySelectorAll('[data-test=order-card]').length" 2>/dev/null | sed -e 's/^"//' -e 's/"$//'
}

assert_card_count() {
    local expected="$1"
    local actual

    actual="$(order_card_count)"

    if [ "$actual" != "$expected" ]; then
        fail "expected ${expected} order cards but got ${actual}"
    fi
}

assert_card_contains() {
    local expected="$1"
    local found

    found="$(agent-browser eval "Array.from(document.querySelectorAll('[data-test=order-card]')).some((card) => (card.textContent ?? '').includes(${expected@Q}))" 2>/dev/null)"

    if [ "$found" != "true" ]; then
        fail "no order card contains '${expected}'"
    fi
}

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E order seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E order buyer: %s\n' "${BUYER_EMAIL}"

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

stub_location_search "Semarang Seller ${RUN_ID}" "-6.9932000" "110.4203000"
agent-browser open "${BASE_URL}/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null
agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#contact" "081234567890" >/dev/null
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
agent-browser fill "#description" "Bayam segar untuk pesanan ${RUN_ID}" >/dev/null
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

open_product_detail
DETAIL_URL="$(agent-browser get url)"
assert_text "[data-test=product-detail-stock]" "Stok 5 kg"

create_order "2" "Order pertama ambil sore" "${WORK_DIR}/order1.txt"
ORDER1_URL="$(sed -n '1p' "${WORK_DIR}/order1.txt")"
ORDER1_NUMBER="$(sed -n '2p' "${WORK_DIR}/order1.txt")"
assert_text_contains "[data-test=order-detail-total]" "10.000"
assert_text_contains "[data-test=order-item]" "${PRODUCT_NAME}"
assert_text_contains "[data-test=order-notes]" "Order pertama ambil sore"
assert_text_contains "[data-test=order-seller-info]" "${SELLER_NAME}"
assert_text "[data-test=order-payment-status]" "Belum dibayar"

agent-browser click "[data-test=order-back-link]" >/dev/null
agent-browser wait --url "**/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "1"
assert_card_contains "${ORDER1_NUMBER}"
apply_order_filter "Selesai"
agent-browser wait "[data-test=orders-empty-state]" >/dev/null
assert_card_count "0"
agent-browser click "[data-test=order-filter-reset]" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null

create_order "1" "Order kedua akan dibatalkan" "${WORK_DIR}/order2.txt"
ORDER2_URL="$(sed -n '1p' "${WORK_DIR}/order2.txt")"
ORDER2_NUMBER="$(sed -n '2p' "${WORK_DIR}/order2.txt")"
agent-browser click "[data-test=order-action-cancel]" >/dev/null
agent-browser wait "[data-test=order-action-sheet]" >/dev/null
agent-browser wait 250 >/dev/null
agent-browser click "[data-test=confirm-order-action]" >/dev/null
wait_status "Dibatalkan"
agent-browser wait --load networkidle >/dev/null
assert_text "[data-test=order-payment-status]" "Belum dibayar"

CANCEL_ACTIONS="$(agent-browser eval "document.querySelectorAll('[data-test=order-action-cancel]').length" 2>/dev/null)"

if [ "${CANCEL_ACTIONS}" != "0" ]; then
    fail "cancelled order should not show cancel action"
fi

create_order "1" "Order ketiga akan ditolak" "${WORK_DIR}/order3.txt"
ORDER3_URL="$(sed -n '1p' "${WORK_DIR}/order3.txt")"
ORDER3_NUMBER="$(sed -n '2p' "${WORK_DIR}/order3.txt")"

agent-browser open "${BASE_URL}/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "3"

apply_order_filter "Dibatalkan"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'cancelled'" >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "1"
assert_card_contains "${ORDER2_NUMBER}"

apply_order_filter "Ditolak"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'rejected'" >/dev/null
agent-browser wait "[data-test=orders-empty-state]" >/dev/null
assert_card_count "0"

apply_order_filter "Menunggu Konfirmasi"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'pending'" >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "2"
assert_card_contains "${ORDER1_NUMBER}"
assert_card_contains "${ORDER3_NUMBER}"

agent-browser click "[data-test=order-filter-reset]" >/dev/null
agent-browser wait --load networkidle >/dev/null
logout_user

login_user "${SELLER_EMAIL}"
agent-browser wait "a[href='/seller/orders']" >/dev/null
agent-browser click "a[href='/seller/orders']" >/dev/null
agent-browser wait --url "**/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "3"

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_no_horizontal_overflow "seller orders mobile"
assert_min_target_height "#status, [data-test=order-filter-submit], [data-test=order-detail-link]" "seller orders mobile"
agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${BASE_URL}/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
agent-browser click "li:first-child [data-test=order-card] [data-test=order-detail-link]" >/dev/null
agent-browser wait --url "**/seller/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-order-detail]" >/dev/null
assert_text_contains "[data-test=order-buyer-info]" "${BUYER_NAME}"
assert_text_contains "[data-test=order-buyer-info]" "Belum ada kontak"
wait_status "Menunggu Konfirmasi"

agent-browser set viewport 390 844 >/dev/null
agent-browser open "$(agent-browser get url)" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-order-detail]" >/dev/null
assert_no_horizontal_overflow "seller order detail mobile"
assert_min_target_height "[data-test^=order-action-], [data-test=order-back-link]" "seller order detail mobile"
agent-browser set viewport 1280 900 >/dev/null

REJECT_BUTTONS="$(agent-browser eval "Array.from(document.querySelectorAll('[data-test^=order-action-]')).map((item) => item.getAttribute('data-test')).join('|')" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [ "${REJECT_BUTTONS}" != "order-action-accept|order-action-reject|order-action-cancel|order-action-mark_paid" ]; then
    fail "pending seller actions unexpected: ${REJECT_BUTTONS}"
fi

agent-browser click "[data-test=order-action-reject]" >/dev/null
agent-browser wait "[data-test=order-action-sheet]" >/dev/null
agent-browser wait 250 >/dev/null
agent-browser click "[data-test=confirm-order-action]" >/dev/null
wait_status "Ditolak"
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Tidak ada tindakan yang tersedia untuk pesanan ini." >/dev/null
assert_text "[data-test=order-payment-status]" "Belum dibayar"

REJECTED_ACTIONS="$(agent-browser eval "document.querySelectorAll('[data-test^=order-action-]').length" 2>/dev/null)"

if [ "${REJECTED_ACTIONS}" != "0" ]; then
    fail "rejected order should not expose seller actions"
fi

agent-browser click "[data-test=order-back-link]" >/dev/null
agent-browser wait --url "**/seller/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null

agent-browser click "li:last-child [data-test=order-card] [data-test=order-detail-link]" >/dev/null
agent-browser wait --url "**/seller/orders/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-order-detail]" >/dev/null
assert_text "[data-test=order-detail-number]" "${ORDER1_NUMBER}"
wait_status "Menunggu Konfirmasi"

agent-browser click "[data-test=order-action-mark_paid]" >/dev/null
wait_payment_status "Sudah dibayar"
wait_status "Menunggu Konfirmasi"

agent-browser click "[data-test=order-action-accept]" >/dev/null
wait_status "Diterima"
agent-browser wait "[data-test=order-action-process]" >/dev/null
agent-browser click "[data-test=order-action-process]" >/dev/null
wait_status "Diproses"
agent-browser wait "[data-test=order-action-ready_for_pickup]" >/dev/null
agent-browser click "[data-test=order-action-ready_for_pickup]" >/dev/null
wait_status "Siap Diambil"
agent-browser wait "[data-test=order-action-complete]" >/dev/null
agent-browser click "[data-test=order-action-complete]" >/dev/null
wait_status "Selesai"
agent-browser wait "[data-test=order-action-mark_unpaid]" >/dev/null
COMPLETED_ACTIONS="$(agent-browser eval "Array.from(document.querySelectorAll('[data-test^=order-action-]')).map((item) => item.getAttribute('data-test')).join('|')" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [ "${COMPLETED_ACTIONS}" != "order-action-mark_unpaid" ]; then
    fail "completed paid order actions unexpected: ${COMPLETED_ACTIONS}"
fi

assert_text "[data-test=order-payment-status]" "Sudah dibayar"
assert_text_contains "[data-test=order-buyer-info]" "${BUYER_NAME}"

HISTORY_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=order-history-item]').length" 2>/dev/null)"

if [ "${HISTORY_COUNT}" != "5" ]; then
    fail "expected 5 order history entries but got ${HISTORY_COUNT}"
fi

logout_user

login_user "${BUYER_EMAIL}"
agent-browser open "${BASE_URL}/orders" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "3"

apply_order_filter "Selesai"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'completed'" >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "1"
assert_card_contains "${ORDER1_NUMBER}"

apply_order_filter "Ditolak"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'rejected'" >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "1"
assert_card_contains "${ORDER3_NUMBER}"

apply_order_filter "Dibatalkan"
agent-browser wait --fn "new URLSearchParams(window.location.search).get('status') === 'cancelled'" >/dev/null
agent-browser wait "[data-test=order-card]" >/dev/null
assert_card_count "1"
assert_card_contains "${ORDER2_NUMBER}"

agent-browser open "${ORDER1_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
wait_status "Selesai"
wait_payment_status "Sudah dibayar"
assert_text_contains "[data-test=order-seller-info]" "${SELLER_NAME}"

agent-browser open "${ORDER2_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
wait_status "Dibatalkan"

agent-browser open "${ORDER3_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
wait_status "Ditolak"

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_text "[data-test=product-detail-stock]" "Stok 3 kg"

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${ORDER1_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=buyer-order-detail]" >/dev/null
assert_no_horizontal_overflow "buyer order detail mobile"
assert_min_target_height "[data-test=order-back-link]" "buyer order detail mobile"

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: checkout -> buyer list/filter -> cancel -> seller reject -> seller accept/pay/process/ready/complete -> buyer history/filter -> stock restore -> mobile\n'
