#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms03-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Produk ${RUN_ID}"
SELLER_NAME="Tani Produk ${RUN_ID}"
PRODUCT_NAME="Bayam E2E ${RUN_ID}"
PRODUCT_NAME_UPDATED="Bayam Organik ${RUN_ID}"
CONTACT="081234567890"
LOCATION_LABEL="Semarang, Jawa Tengah, Indonesia"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms03-e2e-${RUN_ID}}"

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

    agent-browser set viewport 390 844 >/dev/null
    agent-browser wait 100 >/dev/null
    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
    fi
}

select_category_by_label() {
    local label="$1"
    local selected

    selected="$(agent-browser eval "(() => { const select = document.querySelector('#category_id'); if (!(select instanceof HTMLSelectElement)) return false; const option = Array.from(select.options).find((item) => item.textContent?.trim() === ${label@Q}); if (!option) return false; select.value = option.value; select.dispatchEvent(new Event('change', { bubbles: true })); return true; })()" 2>/dev/null)"

    if [ "$selected" != "true" ]; then
        fail "category option '${label}' not found"
    fi
}


wait_sheet_closed() {
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
}

pick_location() {
    local query="$1"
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

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E product user: %s\n' "$EMAIL"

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
verify_email "${EMAIL}"

agent-browser network route "**/locations/search*" --body "{\"results\":[{\"label\":\"${LOCATION_LABEL}\",\"latitude\":-6.9932,\"longitude\":110.4203}]}" >/dev/null

agent-browser open "${BASE_URL}/seller/profile" >/dev/null
agent-browser wait --url "**/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#contact" "${CONTACT}" >/dev/null
pick_location "Semarang"
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser click "[data-test=public-seller-link]" >/dev/null
agent-browser wait --url "**/sellers/**" >/dev/null
agent-browser wait --load networkidle >/dev/null
PUBLIC_URL="$(agent-browser get url)"
agent-browser wait --text "Belum ada produk aktif." >/dev/null

agent-browser open "${BASE_URL}/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser click "[data-test=manage-products-link]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=empty-products-state]" >/dev/null
assert_text "[data-test=empty-products-state]" "Belum ada produk. Tambahkan produk pertama Anda."

agent-browser click "[data-test=add-product-link]" >/dev/null
agent-browser wait --url "**/seller/products/create" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null

assert_no_horizontal_overflow "product create form"
agent-browser set viewport 1280 900 >/dev/null

agent-browser fill "#name" "${PRODUCT_NAME}" >/dev/null
select_category_by_label "Sayuran"
agent-browser fill "#description" "Sayuran segar hasil panen pagi" >/dev/null
agent-browser fill "#price" "5000" >/dev/null
agent-browser fill "#unit" "ikat" >/dev/null
agent-browser fill "#stock" "12" >/dev/null
pick_location "Semarang"
assert_value "#location" "${LOCATION_LABEL}"
assert_value "#latitude" "-6.9932000"
assert_value "#longitude" "110.4203000"

agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-row]" >/dev/null
agent-browser wait "[data-test=product-image-display]" >/dev/null

IMAGE_LOADED="$(agent-browser eval "(() => { const img = document.querySelector('[data-test=product-image-display]'); return img instanceof HTMLImageElement && img.complete && img.naturalWidth > 0; })()" 2>/dev/null)"

if [ "$IMAGE_LOADED" != "true" ]; then
    fail "product image was not loaded in product list"
fi

agent-browser wait --text "${PRODUCT_NAME}" >/dev/null
agent-browser wait --text "Sayuran" >/dev/null
assert_text "[data-test=product-status]" "Aktif"
assert_text "[data-test=product-stock-label]" "Stok 12 ikat"
agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

assert_no_horizontal_overflow "product list"
agent-browser set viewport 1280 900 >/dev/null

agent-browser click "[data-test=edit-product-link]" >/dev/null
agent-browser wait --url "**/seller/products/*/edit" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=current-product-image]" >/dev/null
assert_value "#name" "${PRODUCT_NAME}"
assert_value "#price" "5000"
assert_value "#unit" "ikat"
assert_value "#stock" "12"
assert_value "#location" "${LOCATION_LABEL}"

assert_no_horizontal_overflow "product edit form"
agent-browser set viewport 1280 900 >/dev/null

agent-browser fill "#name" "${PRODUCT_NAME_UPDATED}" >/dev/null
agent-browser fill "#price" "7500" >/dev/null
agent-browser fill "#stock" "21" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --text "Produk berhasil diperbarui." >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_value "#name" "${PRODUCT_NAME_UPDATED}"
assert_value "#price" "7500"
assert_value "#stock" "21"
agent-browser wait "[data-test=current-product-image]" >/dev/null

agent-browser open "${BASE_URL}/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_NAME_UPDATED}" >/dev/null
assert_text "[data-test=product-stock-label]" "Stok 21 ikat"

agent-browser click "[data-test=deactivate-product-button]" >/dev/null
agent-browser wait "[data-test=confirm-deactivate-button]" >/dev/null
agent-browser wait --text "Nonaktifkan produk ini?" >/dev/null
agent-browser click "[data-test=cancel-deactivate-button]" >/dev/null
agent-browser wait 200 >/dev/null
DIALOG_VISIBLE="$(agent-browser is visible "[data-test=confirm-deactivate-button]" 2>/dev/null || true)"

if [ "$DIALOG_VISIBLE" = "true" ]; then
    fail "deactivate dialog did not close after cancel"
fi

assert_text "[data-test=product-status]" "Aktif"

agent-browser click "[data-test=deactivate-product-button]" >/dev/null
agent-browser wait "[data-test=confirm-deactivate-button]" >/dev/null
agent-browser wait 250 >/dev/null
agent-browser click "[data-test=confirm-deactivate-button]" >/dev/null
agent-browser wait --text "Produk berhasil dinonaktifkan." >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-status]" >/dev/null
assert_text "[data-test=product-status]" "Nonaktif"

DEACTIVATE_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=deactivate-product-button]').length" 2>/dev/null)"

if [ "$DEACTIVATE_COUNT" != "0" ]; then
    fail "deactivate button should not be visible for inactive product"
fi

agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_text "[data-test=product-status]" "Nonaktif"

agent-browser open "${PUBLIC_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Belum ada produk aktif." >/dev/null
PUBLIC_HAS_PRODUCT="$(agent-browser eval "document.body.innerText.includes(${PRODUCT_NAME_UPDATED@Q})" 2>/dev/null)"

if [ "$PUBLIC_HAS_PRODUCT" != "false" ]; then
    fail "deactivated product still appears on public seller profile"
fi

agent-browser open "${BASE_URL}/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "product list after deactivation"
agent-browser set viewport 1280 900 >/dev/null

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${PUBLIC_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${SELLER_NAME}" >/dev/null
agent-browser wait --text "Belum ada produk aktif." >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: create product with image/category/location -> edit price/stock -> dialog cancel/confirm deactivate -> public profile hidden -> mobile\n'
