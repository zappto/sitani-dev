#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms04-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Katalog ${RUN_ID}"
SELLER_NAME="Tani Katalog ${RUN_ID}"
PRODUCT_NAME="Bayam MS04-${RUN_ID}"
SEARCH_KEYWORD="MS04-${RUN_ID}"
DESCRIPTION="Sayuran hijau segar untuk katalog"
CONTACT="081234567890"
LOCATION_LABEL="Semarang, Jawa Tengah, Indonesia"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms04-e2e-${RUN_ID}}"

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

assert_href_contains() {
    local selector="$1"
    local expected="$2"
    local href

    href="$(agent-browser eval "(() => { const link = document.querySelector(${selector@Q}); return link instanceof HTMLAnchorElement ? link.getAttribute('href') : null; })()" 2>/dev/null)"

    if [ -z "$href" ] || [[ "$href" != *"$expected"* ]]; then
        fail "${selector} href expected to contain '${expected}' but got '${href}'"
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

printf 'E2E catalog user: %s\n' "$EMAIL"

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
agent-browser fill "#name" "${PRODUCT_NAME}" >/dev/null
select_category_by_label "Sayuran"
agent-browser fill "#description" "${DESCRIPTION}" >/dev/null
agent-browser fill "#price" "5000" >/dev/null
agent-browser fill "#unit" "ikat" >/dev/null
agent-browser fill "#stock" "15" >/dev/null
pick_location "Semarang"
agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${BASE_URL}/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

CARD_IMAGE_LOADED="$(agent-browser eval "(() => { const cards = Array.from(document.querySelectorAll('[data-test=catalog-product-card]')); const card = cards.find((item) => item.textContent?.includes(${PRODUCT_NAME@Q})); const image = card?.querySelector('[data-test=catalog-product-image]'); return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0; })()" 2>/dev/null)"

if [ "$CARD_IMAGE_LOADED" != "true" ]; then
    fail "catalog card image was not loaded"
fi

assert_no_horizontal_overflow "catalog page"
agent-browser set viewport 1280 900 >/dev/null

agent-browser fill "[data-test=catalog-search-input]" "${SEARCH_KEYWORD}" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --url "**/products?q=*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null
assert_value "[data-test=catalog-search-input]" "${SEARCH_KEYWORD}"
assert_href_contains "[data-test=catalog-clear-search]" "/products"

agent-browser fill "[data-test=catalog-search-input]" "tidakcocok-${RUN_ID}" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --url "**/products?q=*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-empty-state]" >/dev/null
assert_text_contains "[data-test=catalog-empty-state]" "Tidak ada produk yang cocok dengan kata kunci \"tidakcocok-${RUN_ID}\"."

agent-browser click "[data-test=catalog-clear-search]" >/dev/null
agent-browser wait --url "**/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_value "[data-test=catalog-search-input]" ""

agent-browser fill "[data-test=catalog-search-input]" "${SEARCH_KEYWORD}" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null
agent-browser click "[data-test=catalog-product-link]" >/dev/null
agent-browser wait --url "**/products/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null

DETAIL_URL="$(agent-browser get url)"

assert_text "[data-test=product-detail-name]" "${PRODUCT_NAME}"
assert_text "[data-test=product-detail-stock]" "Stok 15 ikat"
assert_text "[data-test=product-detail-location]" "Lokasi produk: ${LOCATION_LABEL}"
assert_text "[data-test=product-detail-description]" "${DESCRIPTION}"
agent-browser wait --text "Sayuran" >/dev/null
agent-browser wait --text "${SELLER_NAME}" >/dev/null
agent-browser wait --text "${CONTACT}" >/dev/null

DETAIL_IMAGE_LOADED="$(agent-browser eval "(() => { const image = document.querySelector('[data-test=product-detail-image]'); return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0; })()" 2>/dev/null)"

if [ "$DETAIL_IMAGE_LOADED" != "true" ]; then
    fail "product detail image was not loaded"
fi

assert_href_contains "[data-test=seller-profile-link]" "/sellers/"
assert_href_contains "[data-test=order-product-link]" "/login"
assert_href_contains "[data-test=whatsapp-contact-link]" "/login"

agent-browser click "[data-test=seller-profile-link]" >/dev/null
agent-browser wait --url "**/sellers/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${SELLER_NAME}" >/dev/null
agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null

assert_no_horizontal_overflow "product detail page"
agent-browser set viewport 1280 900 >/dev/null

agent-browser click "[data-test=order-product-link]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser fill "#email" "${EMAIL}" >/dev/null
agent-browser fill "#password" "${PASSWORD}" >/dev/null
agent-browser click "[data-test=login-button]" >/dev/null
agent-browser wait --url "**/dashboard" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null

WHATSAPP_LINKS_VALID="$(agent-browser eval "(() => { const order = document.querySelector('[data-test=order-product-link]'); const contact = document.querySelector('[data-test=whatsapp-contact-link]'); if (!(order instanceof HTMLAnchorElement) || !(contact instanceof HTMLAnchorElement)) return false; const orderValid = order.href.startsWith('https://wa.me/6281234567890') && decodeURIComponent(order.href).includes(${PRODUCT_NAME@Q}) && order.target === '_blank' && order.rel.includes('noopener'); const contactValid = contact.href.startsWith('https://wa.me/6281234567890') && decodeURIComponent(contact.href).includes(${PRODUCT_NAME@Q}) && contact.target === '_blank' && contact.rel.includes('noopener'); return orderValid && contactValid; })()" 2>/dev/null)"

if [ "$WHATSAPP_LINKS_VALID" != "true" ]; then
    fail "authenticated WhatsApp links invalid"
fi

agent-browser open "${BASE_URL}/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-row]" >/dev/null
agent-browser click "[data-test=deactivate-product-button]" >/dev/null
agent-browser wait "[data-test=confirm-deactivate-button]" >/dev/null
agent-browser wait 250 >/dev/null
agent-browser click "[data-test=confirm-deactivate-button]" >/dev/null
agent-browser wait --text "Produk berhasil dinonaktifkan." >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${BASE_URL}/products?q=${SEARCH_KEYWORD}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-empty-state]" >/dev/null
assert_text_contains "[data-test=catalog-empty-state]" "Tidak ada produk yang cocok dengan kata kunci \"${SEARCH_KEYWORD}\"."

INACTIVE_DETAIL_STATUS="$(curl -sS -o /dev/null -w '%{http_code}' "${DETAIL_URL}")"

if [ "$INACTIVE_DETAIL_STATUS" != "404" ]; then
    fail "deactivated product detail expected 404 but got ${INACTIVE_DETAIL_STATUS}"
fi

assert_no_horizontal_overflow "catalog after deactivation"
agent-browser set viewport 1280 900 >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: catalog card -> search/empty state -> detail guest login -> WhatsApp authenticated -> deactivated hidden + 404 -> mobile\n'
