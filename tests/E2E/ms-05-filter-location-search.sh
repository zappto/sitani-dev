#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
EMAIL="e2e-ms05-filter-${RUN_ID}@example.com"
PASSWORD="password"
NAME="E2E Filter ${RUN_ID}"
SELLER_NAME="Tani Filter ${RUN_ID}"
PRODUCT_PREFIX="MS05FLT-${RUN_ID}"
PRODUCT_NEAR="${PRODUCT_PREFIX} Sayur Dekat"
PRODUCT_FAR="${PRODUCT_PREFIX} Buah Jauh"
USER_LABEL="Simpang Lima ${RUN_ID}, Semarang"
USER_LAT="-6.9903000"
USER_LON="110.4229000"
FAR_LABEL="Jakarta ${RUN_ID}"
FAR_LAT="-6.2088000"
FAR_LON="106.8456000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms05-filter-e2e-${RUN_ID}}"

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

assert_no_horizontal_overflow() {
    local page="$1"
    local fits

    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
    fi
}

wait_sheet_closed() {
    agent-browser wait --fn "!document.querySelector('[data-test=location-sheet]')" >/dev/null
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

card_names() {
    agent-browser eval "Array.from(document.querySelectorAll('[data-test=catalog-product-card] h2')).map((item) => item.textContent?.trim()).join('|')" 2>/dev/null | sed -e 's/^"//' -e 's/"$//'
}

assert_card_order() {
    local expected="$1"
    local actual

    actual="$(card_names)"

    if [ "$actual" != "$expected" ]; then
        fail "catalog card order expected '${expected}' but got '${actual}'"
    fi
}

card_contains_distance() {
    local product_name="$1"
    local has_distance

    has_distance="$(agent-browser eval "(() => { const card = Array.from(document.querySelectorAll('[data-test=catalog-product-card]')).find((item) => item.textContent?.includes(${product_name@Q})); const distance = card?.querySelector('[data-test=catalog-product-distance]'); return distance instanceof HTMLElement && /km dari lokasi Anda/.test(distance.textContent ?? ''); })()" 2>/dev/null)"

    if [ "$has_distance" != "true" ]; then
        fail "product '${product_name}' does not show distance"
    fi
}

create_product() {
    local name="$1"
    local category="$2"
    local price="$3"
    local stock="$4"
    local search_query="$5"
    local location_label="$6"
    local latitude="$7"
    local longitude="$8"

    agent-browser open "${BASE_URL}/seller/products/create" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=location-trigger]" >/dev/null

    stub_location_search "$location_label" "$latitude" "$longitude"

    agent-browser fill "#name" "$name" >/dev/null
    select_option_by_label "#category_id" "$category"
    agent-browser fill "#description" "Produk ${name}" >/dev/null
    agent-browser fill "#price" "$price" >/dev/null
    agent-browser fill "#unit" "kg" >/dev/null
    agent-browser fill "#stock" "$stock" >/dev/null
    pick_location "$search_query"
    agent-browser upload "#image" "$IMAGE_PATH" >/dev/null
    agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
    agent-browser click "[data-test=save-product-button]" >/dev/null
    agent-browser wait --url "**/seller/products" >/dev/null
    agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait --text "$name" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "$IMAGE_PATH" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E filter/location user: %s\n' "$EMAIL"

agent-browser set viewport 1280 900 >/dev/null
agent-browser open "${BASE_URL}/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#name" "$NAME" >/dev/null
agent-browser fill "#email" "$EMAIL" >/dev/null
agent-browser fill "#password" "$PASSWORD" >/dev/null
agent-browser fill "#password_confirmation" "$PASSWORD" >/dev/null
agent-browser click "[data-test=register-user-button]" >/dev/null
agent-browser wait --url "**/email/verify" >/dev/null
agent-browser wait --load networkidle >/dev/null
verify_email "$EMAIL"

stub_location_search "Semarang Seller ${RUN_ID}" "-6.9932000" "110.4203000"
agent-browser open "${BASE_URL}/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null
agent-browser fill "#seller_name" "$SELLER_NAME" >/dev/null
agent-browser fill "#contact" "081234567890" >/dev/null
pick_location "Semarang"
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null

create_product "$PRODUCT_NEAR" "Sayuran" "51000" "12" "Simpang Lima" "$USER_LABEL" "$USER_LAT" "$USER_LON"
create_product "$PRODUCT_FAR" "Buah-buahan" "99000" "8" "Jakarta" "$FAR_LABEL" "$FAR_LAT" "$FAR_LON"

agent-browser click "[data-test=sidebar-menu-button]" >/dev/null
agent-browser wait "[data-test=logout-button]" >/dev/null
agent-browser click "[data-test=logout-button]" >/dev/null
agent-browser wait --url "**/login" >/dev/null
agent-browser wait --load networkidle >/dev/null

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
agent-browser wait --text "$PRODUCT_NEAR" >/dev/null
agent-browser wait --text "$PRODUCT_FAR" >/dev/null

DISTANCE_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=catalog-product-distance]').length" 2>/dev/null)"

if [ "$DISTANCE_COUNT" != "0" ]; then
    fail "catalog without location should not show distance labels"
fi

stub_location_search "$USER_LABEL" "$USER_LAT" "$USER_LON"
pick_location "Simpang Lima"
agent-browser scrollintoview "[data-test=catalog-search-button]" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --fn "(() => { const params = new URLSearchParams(window.location.search); return Math.abs(Number(params.get('latitude')) - (-6.9903)) < 0.000001 && Math.abs(Number(params.get('longitude')) - 110.4229) < 0.000001 && params.get('q') === ${PRODUCT_PREFIX@Q} && !params.has('category_id') && !params.has('min_price') && !params.has('max_price'); })()" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
assert_card_order "${PRODUCT_NEAR}|${PRODUCT_FAR}"
card_contains_distance "$PRODUCT_NEAR"
card_contains_distance "$PRODUCT_FAR"

agent-browser reload >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
assert_value "#q" "$PRODUCT_PREFIX"
assert_value "#address" "$USER_LABEL"
assert_value "#latitude" "$USER_LAT"
assert_value "#longitude" "$USER_LON"
assert_card_order "${PRODUCT_NEAR}|${PRODUCT_FAR}"

select_option_by_label "#category_id" "Buah-buahan"
agent-browser scrollintoview "[data-test=catalog-search-button]" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --fn "new URLSearchParams(window.location.search).has('category_id')" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
assert_card_order "$PRODUCT_FAR"
card_contains_distance "$PRODUCT_FAR"
assert_value "#latitude" "$USER_LAT"

select_option_by_label "#category_id" "Semua kategori"
agent-browser fill "#min_price" "60000" >/dev/null
agent-browser fill "#max_price" "100000" >/dev/null
agent-browser scrollintoview "[data-test=catalog-search-button]" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --fn "(() => { const params = new URLSearchParams(window.location.search); return params.get('min_price') === '60000' && params.get('max_price') === '100000' && !params.has('category_id'); })()" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
assert_card_order "$PRODUCT_FAR"

agent-browser fill "#min_price" "0" >/dev/null
agent-browser fill "#max_price" "60000" >/dev/null
agent-browser scrollintoview "[data-test=catalog-search-button]" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --fn "(() => { const params = new URLSearchParams(window.location.search); return params.get('min_price') === '0' && params.get('max_price') === '60000'; })()" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
assert_card_order "$PRODUCT_NEAR"

agent-browser click "[data-test=catalog-clear-search]" >/dev/null
agent-browser wait --fn "window.location.pathname === '/products' && window.location.search === ''" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-search-form]" >/dev/null
assert_value "#q" ""
assert_value "#address" ""
assert_value "#latitude" ""
assert_value "#longitude" ""
assert_value "#min_price" ""
assert_value "#max_price" ""

RESET_DISTANCE_COUNT="$(agent-browser eval "document.querySelectorAll('[data-test=catalog-product-distance]').length" 2>/dev/null)"

if [ "$RESET_DISTANCE_COUNT" != "0" ]; then
    fail "reset catalog should clear location and distance labels"
fi

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}&latitude=91&longitude=110.4229" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --fn "document.querySelector('#address-error')?.textContent.includes('latitude')" >/dev/null

ADDRESS_ERROR="$(agent-browser eval "document.querySelector('#address-error')?.textContent ?? ''" 2>/dev/null)"
ADDRESS_INVALID="$(agent-browser eval "document.querySelector('[data-test=location-trigger]')?.getAttribute('aria-invalid') ?? ''" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [[ "$ADDRESS_ERROR" != *"latitude"* ]]; then
    fail "invalid coordinate error not shown: ${ADDRESS_ERROR}"
fi

if [ "$ADDRESS_INVALID" != "true" ]; then
    fail "invalid coordinate trigger is not marked aria-invalid"
fi

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-search-form]" >/dev/null
assert_no_horizontal_overflow "catalog filter page"

SMALL_TARGETS="$(agent-browser eval "Array.from(document.querySelectorAll('#q, #category_id, #min_price, #max_price, [data-test=location-trigger], [data-test=catalog-search-button]')).filter((item) => item.getBoundingClientRect().height < 44).length" 2>/dev/null)"

if [ "$SMALL_TARGETS" != "0" ]; then
    fail "mobile controls below 44px found: ${SMALL_TARGETS}"
fi

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: filter category/price -> URL state -> location distance -> fallback region -> reset -> validation -> mobile\n'
