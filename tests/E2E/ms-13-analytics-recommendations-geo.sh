#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_EMAIL="${E2E_ADMIN_EMAIL:-admin@sitani.test}"
ADMIN_PASSWORD="${E2E_ADMIN_PASSWORD:-password}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms13-seller-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Geo ${RUN_ID}"
CONTACT="081234567890"
PRODUCT_PREFIX="MS13GEO-${RUN_ID}"
PRODUCT_ONE="${PRODUCT_PREFIX} Bayam"
PRODUCT_TWO="${PRODUCT_PREFIX} Kangkung"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
FAR_LAT="-6.2088000"
FAR_LON="106.8456000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms13-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

run_artisan() {
    if [ -n "${E2E_ARTISAN_CMD:-}" ]; then
        # shellcheck disable=SC2086
        ${E2E_ARTISAN_CMD} "$@"
    elif command -v php >/dev/null 2>&1; then
        php artisan "$@"
    else
        fail "php artisan tidak tersedia; set E2E_ARTISAN_CMD (contoh: 'podman exec <container> php artisan')"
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

assert_selector_not_contains() {
    local selector="$1"
    local expected="$2"
    local found

    found="$(agent-browser eval "(() => { const el = document.querySelector(${selector@Q}); return (el?.textContent ?? '').includes(${expected@Q}); })()" 2>/dev/null)"

    if [ "$found" = "true" ]; then
        fail "${selector} should not contain '${expected}'"
    fi
}

assert_value() {
    local selector="$1"
    local expected="$2"
    local actual

    actual="$(agent-browser get value "$selector")"

    if [ "$actual" != "$expected" ]; then
        fail "${selector} expected value '${expected}' but got '${actual}'"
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

create_product() {
    local name="$1"
    local description="$2"
    local stock="$3"

    agent-browser open "${BASE_URL}/seller/products/create" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait "[data-test=location-trigger]" >/dev/null
    stub_location_search "${LOCATION_LABEL}" "${LOCATION_LAT}" "${LOCATION_LON}"
    agent-browser fill "#name" "${name}" >/dev/null
    select_option_by_label "#category_id" "Sayuran"
    agent-browser fill "#description" "${description}" >/dev/null
    agent-browser fill "#price" "5000" >/dev/null
    agent-browser fill "#unit" "ikat" >/dev/null
    agent-browser fill "#stock" "${stock}" >/dev/null
    pick_location "Simpang Lima"
    agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
    agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
    agent-browser click "[data-test=save-product-button]" >/dev/null
    agent-browser wait --url "**/seller/products" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
    agent-browser wait --text "${name}" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E MS-13 seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E MS-13 products: %s, %s\n' "${PRODUCT_ONE}" "${PRODUCT_TWO}"

agent-browser set viewport 1280 900 >/dev/null

register_verified_user "${SELLER_NAME}" "${SELLER_EMAIL}"

stub_location_search "${LOCATION_LABEL}" "${LOCATION_LAT}" "${LOCATION_LON}"
agent-browser open "${BASE_URL}/seller/register" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=location-trigger]" >/dev/null
agent-browser fill "#seller_name" "${SELLER_NAME}" >/dev/null
agent-browser fill "#contact" "${CONTACT}" >/dev/null
pick_location "Simpang Lima"
agent-browser scrollintoview "[data-test=activate-seller-button]" >/dev/null
agent-browser click "[data-test=activate-seller-button]" >/dev/null
agent-browser wait --url "**/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null

create_product "${PRODUCT_ONE}" "Bayam segar untuk MS-13 ${RUN_ID}" "15"
create_product "${PRODUCT_TWO}" "Kangkung segar untuk MS-13 ${RUN_ID}" "12"

logout_user

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-card]" >/dev/null
agent-browser wait --text "${PRODUCT_ONE}" >/dev/null

CLICKED="$(agent-browser eval "(() => { const cards = Array.from(document.querySelectorAll('[data-test=catalog-product-card]')); const card = cards.find((item) => item.textContent?.includes(${PRODUCT_ONE@Q})); const link = card?.querySelector('[data-test=catalog-product-link]'); if (!(link instanceof HTMLAnchorElement)) return false; link.click(); return true; })()" 2>/dev/null)"

if [ "${CLICKED}" != "true" ]; then
    fail "could not open product one from catalog"
fi

agent-browser wait --fn "window.location.pathname.startsWith('/products/') && !window.location.pathname.endsWith('/order')" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null

DETAIL_URL="$(agent-browser get url)"

agent-browser wait "[data-test=product-recommendations]" >/dev/null
assert_text_contains "[data-test=product-recommendations]" "${PRODUCT_TWO}"
assert_selector_not_contains "[data-test=product-recommendations]" "${PRODUCT_ONE}"
assert_text_contains "[data-test=product-recommendations]" "Tidak memakai data pribadi"

agent-browser set viewport 390 844 >/dev/null
assert_no_horizontal_overflow "product recommendations mobile"
assert_min_target_height "[data-test=product-recommendations] [data-test=catalog-product-link]" "product recommendations mobile"
agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${BASE_URL}/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
stub_location_search "${LOCATION_LABEL}" "${LOCATION_LAT}" "${LOCATION_LON}"
pick_location "Simpang Lima"
agent-browser fill "[data-test=catalog-filter-radius]" "10" >/dev/null
agent-browser click "[data-test=catalog-search-button]" >/dev/null
agent-browser wait --fn "window.location.search.includes('radius_km=10')" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "${PRODUCT_ONE}" >/dev/null
assert_value "[data-test=catalog-filter-radius]" "10"
agent-browser wait "[data-test=catalog-product-distance]" >/dev/null

agent-browser set viewport 390 844 >/dev/null
assert_no_horizontal_overflow "catalog radius mobile"
assert_min_target_height "[data-test=catalog-filter-radius]" "catalog radius mobile"
agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}&latitude=${FAR_LAT}&longitude=${FAR_LON}&radius_km=1" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-location-fallback]" >/dev/null
assert_text_contains "[data-test=catalog-location-fallback]" "wilayah lain"
agent-browser wait --text "${PRODUCT_ONE}" >/dev/null

run_artisan analytics:build-daily

login_user "${ADMIN_EMAIL}" "${ADMIN_PASSWORD}"
agent-browser open "${BASE_URL}/admin/analytics" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=analytics-metric-row]" >/dev/null
NAV_OK="$(agent-browser eval "(() => { const links = Array.from(document.querySelectorAll('a[href=\"/admin/analytics\"]')); return links.some((link) => link.textContent?.includes('Analitik')); })()" 2>/dev/null)"

if [ "${NAV_OK}" != "true" ]; then
    fail "admin navigation should include an Analitik link to /admin/analytics"
fi
assert_text_contains "[data-test=analytics-metric-row]" "Pesanan dibuat"
assert_text_contains "body" "agregat anonim"
assert_text_contains "body" "maksimal 365 hari"

ACTIVE_PRODUCTS="$(agent-browser get text "[data-test=analytics-summary-active-products]" | tr -dc '0-9')"

if [ -z "${ACTIVE_PRODUCTS}" ] || [ "${ACTIVE_PRODUCTS}" -lt 2 ]; then
    fail "analytics active products expected >= 2 but got '${ACTIVE_PRODUCTS}'"
fi

agent-browser wait "[data-test=analytics-period-7]" >/dev/null
agent-browser click "[data-test=analytics-period-7]" >/dev/null
agent-browser wait --fn "window.location.search.includes('period=7')" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=analytics-metric-row]" >/dev/null

PERIOD_CURRENT="$(agent-browser eval "document.querySelector('[data-test=analytics-period-7]')?.getAttribute('aria-current') ?? ''" 2>/dev/null | tr -d '\"')"

if [ "${PERIOD_CURRENT}" != "page" ]; then
    fail "analytics period 7 link should be marked aria-current=page"
fi

agent-browser open "${BASE_URL}/admin" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-analytics-link]" >/dev/null
ANALYTICS_HREF="$(agent-browser eval "(() => { const link = document.querySelector('[data-test=admin-analytics-link]'); return link instanceof HTMLAnchorElement ? link.getAttribute('href') ?? '' : ''; })()" 2>/dev/null)"

if [[ "${ANALYTICS_HREF}" != *"/admin/analytics"* ]]; then
    fail "admin analytics shortcut href expected '/admin/analytics' but got '${ANALYTICS_HREF}'"
fi

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/admin/analytics" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=analytics-metric-row]" >/dev/null
assert_no_horizontal_overflow "admin analytics mobile"
assert_min_target_height "[data-test=analytics-period-7], [data-test=analytics-period-30], [data-test=analytics-period-90]" "admin analytics mobile"
agent-browser set viewport 1280 900 >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: analytics pipeline -> admin analytics -> product recommendations -> radius + fallback -> mobile\n'
