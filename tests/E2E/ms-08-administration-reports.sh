#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_EMAIL="${E2E_ADMIN_EMAIL:-admin@sitani.test}"
ADMIN_PASSWORD="${E2E_ADMIN_PASSWORD:-password}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms08-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms08-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Admin ${RUN_ID}"
BUYER_NAME="Pelapor Admin ${RUN_ID}"
CONTACT="081234567890"
PRODUCT_PREFIX="MS08ADM-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Laporan"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
REPORT_DETAILS="Harga di foto tidak sesuai ${RUN_ID}"
HANDLING_NOTE="Sudah diverifikasi admin ${RUN_ID}"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms08-admin-e2e-${RUN_ID}}"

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

assert_min_target_height() {
    local selector="$1"
    local page="$2"
    local height

    height="$(agent-browser eval "(() => { const el = document.querySelector(${selector@Q}); return el ? Math.round(el.getBoundingClientRect().height) : 0; })()" 2>/dev/null | tr -d '"')"

    if [ "${height:-0}" -lt 44 ]; then
        fail "${page}: ${selector} height ${height} is below 44px"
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

http_status() {
    curl -sS -o /dev/null -w '%{http_code}' "$1"
}

wait_selector_text() {
    local selector="$1"
    local expected="$2"

    agent-browser wait --fn "document.querySelector(${selector@Q})?.textContent?.trim() === ${expected@Q}" >/dev/null
}

wait_row_text() {
    local row_selector="$1"
    local needle="$2"
    local child_selector="$3"
    local expected="$4"

    agent-browser wait --fn "(() => { const row = Array.from(document.querySelectorAll(${row_selector@Q})).find((item) => item.textContent?.includes(${needle@Q})); return row?.querySelector(${child_selector@Q})?.textContent?.trim() === ${expected@Q}; })()" >/dev/null
}

assert_row_text() {
    local row_selector="$1"
    local needle="$2"
    local child_selector="$3"
    local expected="$4"
    local actual

    actual="$(agent-browser eval "(() => { const row = Array.from(document.querySelectorAll(${row_selector@Q})).find((item) => item.textContent?.includes(${needle@Q})); return row?.querySelector(${child_selector@Q})?.textContent?.trim() ?? ''; })()" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

    if [ "$actual" != "$expected" ]; then
        fail "${row_selector} (${needle}) ${child_selector} expected '${expected}' but got '${actual}'"
    fi
}

click_row_action() {
    local row_selector="$1"
    local needle="$2"
    local action_selector="$3"
    local result

    result="$(agent-browser eval "(() => { const row = Array.from(document.querySelectorAll(${row_selector@Q})).find((item) => item.textContent?.includes(${needle@Q})); if (!row) return 'row-missing'; const el = row.querySelector(${action_selector@Q}); if (!(el instanceof HTMLElement)) return 'action-missing'; el.click(); return 'ok'; })()" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

    if [ "$result" != "ok" ]; then
        fail "row action failed (${row_selector}, ${needle}, ${action_selector}): ${result}"
    fi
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

confirm_status_change() {
    local sheet_key="$1"
    local confirm_selector="[data-test=confirm-${sheet_key}-button]"

    agent-browser wait "[data-test=${sheet_key}-sheet]" >/dev/null
    agent-browser wait 350 >/dev/null
    agent-browser click "${confirm_selector}" >/dev/null
    agent-browser wait --fn "!document.querySelector('[data-test=${sheet_key}-sheet]')" >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
command -v curl >/dev/null 2>&1 || fail "curl is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E admin seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E admin buyer: %s\n' "${BUYER_EMAIL}"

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
agent-browser fill "#description" "Sayuran segar untuk laporan ${RUN_ID}" >/dev/null
agent-browser fill "#price" "5000" >/dev/null
agent-browser fill "#unit" "ikat" >/dev/null
agent-browser fill "#stock" "8" >/dev/null
pick_location "Simpang Lima"
agent-browser upload "#image" "${IMAGE_PATH}" >/dev/null
agent-browser scrollintoview "[data-test=save-product-button]" >/dev/null
agent-browser click "[data-test=save-product-button]" >/dev/null
agent-browser wait --url "**/seller/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Produk berhasil ditambahkan." >/dev/null
agent-browser wait --text "${PRODUCT_NAME}" >/dev/null

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-link]" >/dev/null
PRODUCT_PATH="$(agent-browser eval "document.querySelector('[data-test=catalog-product-link]')?.getAttribute('href') ?? ''" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

if [[ "$PRODUCT_PATH" == /* ]]; then
    DETAIL_URL="${BASE_URL}${PRODUCT_PATH}"
else
    DETAIL_URL="${PRODUCT_PATH}"
fi

if [ -z "${DETAIL_URL}" ] || [ "${DETAIL_URL}" = "${BASE_URL}" ]; then
    fail "product detail URL not found"
fi

logout_user

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
GUEST_REPORT_LINKS="$(agent-browser eval "document.querySelectorAll('[data-test=report-product-link]').length" 2>/dev/null | tr -d '"')"

if [ "${GUEST_REPORT_LINKS}" != "0" ]; then
    fail "guest should not see report-product-link"
fi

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

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
agent-browser wait "[data-test=report-product-link]" >/dev/null
agent-browser click "[data-test=report-product-link]" >/dev/null
agent-browser wait --url "**/products/*/report" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=report-product-name]" >/dev/null
assert_text_contains "[data-test=report-product-name]" "${PRODUCT_NAME}"
select_option_by_label "[data-test=report-reason]" "Tidak sesuai deskripsi"
agent-browser fill "[data-test=report-details]" "${REPORT_DETAILS}" >/dev/null
agent-browser scrollintoview "[data-test=submit-report-button]" >/dev/null
agent-browser click "[data-test=submit-report-button]" >/dev/null
agent-browser wait --fn "!window.location.pathname.endsWith('/report') && !!document.querySelector('[data-test=product-detail]')" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --fn "document.body.innerText.includes('Laporan berhasil dikirim.')" >/dev/null

logout_user
login_user "${ADMIN_EMAIL}" "${ADMIN_PASSWORD}"

agent-browser open "${BASE_URL}/admin" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-stat-users]" >/dev/null
assert_text_contains "body" "Dashboard Admin"

for link in admin-users-link admin-sellers-link admin-products-link admin-categories-link admin-reports-link; do
    agent-browser wait "[data-test=${link}]" >/dev/null
done

agent-browser set viewport 390 844 >/dev/null
agent-browser wait --load networkidle >/dev/null
assert_no_horizontal_overflow "admin dashboard mobile"
assert_min_target_height "[data-test=admin-users-link]" "admin dashboard mobile"
assert_min_target_height "[data-test=admin-reports-link]" "admin dashboard mobile"
agent-browser set viewport 1280 900 >/dev/null

agent-browser click "[data-test=admin-users-link]" >/dev/null
agent-browser wait --url "**/admin/users" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-user-row]" >/dev/null
click_row_action "[data-test=admin-user-row]" "${BUYER_EMAIL}" "[data-test=admin-user-detail-link]"
agent-browser wait --url "**/admin/users/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-user-detail]" >/dev/null
assert_text_contains "[data-test=admin-user-detail]" "${BUYER_EMAIL}"
assert_row_text "[data-test=admin-user-detail]" "${BUYER_EMAIL}" "[data-test=admin-user-status]" "Aktif"

agent-browser click "[data-test=admin-user-status-button]" >/dev/null
confirm_status_change "user-status"
wait_selector_text "[data-test=admin-user-status]" "Ditangguhkan"

agent-browser click "[data-test=admin-user-status-button]" >/dev/null
confirm_status_change "user-status"
wait_selector_text "[data-test=admin-user-status]" "Aktif"

agent-browser open "${BASE_URL}/admin/sellers" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-seller-row]" >/dev/null
assert_row_text "[data-test=admin-seller-row]" "${SELLER_EMAIL}" "[data-test=admin-seller-status]" "Aktif"
click_row_action "[data-test=admin-seller-row]" "${SELLER_EMAIL}" "[data-test=admin-seller-status-button]"
confirm_status_change "seller-status"
wait_row_text "[data-test=admin-seller-row]" "${SELLER_EMAIL}" "[data-test=admin-seller-status]" "Ditangguhkan"

if [ "$(http_status "${DETAIL_URL}")" != "404" ]; then
    fail "suspended seller product detail should return 404"
fi

click_row_action "[data-test=admin-seller-row]" "${SELLER_EMAIL}" "[data-test=admin-seller-status-button]"
confirm_status_change "seller-status"
wait_row_text "[data-test=admin-seller-row]" "${SELLER_EMAIL}" "[data-test=admin-seller-status]" "Aktif"

if [ "$(http_status "${DETAIL_URL}")" != "200" ]; then
    fail "reactivated seller product detail should return 200"
fi

agent-browser open "${BASE_URL}/admin/products" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-product-row]" >/dev/null
assert_row_text "[data-test=admin-product-row]" "${PRODUCT_NAME}" "[data-test=admin-product-status]" "Aktif"
click_row_action "[data-test=admin-product-row]" "${PRODUCT_NAME}" "[data-test=admin-product-takedown-button]"
confirm_status_change "product-takedown"
wait_row_text "[data-test=admin-product-row]" "${PRODUCT_NAME}" "[data-test=admin-product-status]" "Nonaktif"

if [ "$(http_status "${DETAIL_URL}")" != "404" ]; then
    fail "taken down product detail should return 404"
fi

agent-browser open "${BASE_URL}/admin/reports" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-report-row]" >/dev/null
click_row_action "[data-test=admin-report-row]" "${PRODUCT_NAME}" "[data-test=admin-report-detail-link]"
agent-browser wait --url "**/admin/reports/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-report-detail]" >/dev/null
assert_text_contains "[data-test=admin-report-detail]" "${PRODUCT_NAME}"
assert_text_contains "[data-test=admin-report-detail]" "Tidak sesuai deskripsi"
assert_text_contains "[data-test=admin-report-detail]" "${REPORT_DETAILS}"
assert_row_text "[data-test=admin-report-detail]" "${PRODUCT_NAME}" "[data-test=admin-report-status]" "Menunggu"

select_option_by_label "[data-test=admin-report-status-select]" "Selesai"
agent-browser fill "[data-test=admin-report-note]" "${HANDLING_NOTE}" >/dev/null
agent-browser scrollintoview "[data-test=submit-report-handling-button]" >/dev/null
agent-browser click "[data-test=submit-report-handling-button]" >/dev/null
wait_selector_text "[data-test=admin-report-status]" "Selesai"
assert_text_contains "[data-test=admin-report-detail]" "${HANDLING_NOTE}"

agent-browser open "${BASE_URL}/admin/categories" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait --text "Kategori Produk" >/dev/null

agent-browser set viewport 390 844 >/dev/null
agent-browser open "${BASE_URL}/admin/reports" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=admin-report-row]" >/dev/null
assert_no_horizontal_overflow "admin reports mobile"
agent-browser set viewport 1280 900 >/dev/null

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: admin dashboard -> user suspend/activate -> seller suspend/activate -> product takedown -> report handling -> categories -> mobile\n'
