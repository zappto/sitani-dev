#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE_PATH="${PROJECT_ROOT}/tests/Fixtures/images/product.png"
RUN_ID="$(date +%s)-$$"
SELLER_EMAIL="e2e-ms07-seller-${RUN_ID}@example.com"
BUYER_EMAIL="e2e-ms07-buyer-${RUN_ID}@example.com"
PASSWORD="password"
SELLER_NAME="Tani Komunikasi ${RUN_ID}"
BUYER_NAME="Buyer Komunikasi ${RUN_ID}"
CONTACT="081234567890"
NORMALIZED_CONTACT="6281234567890"
UPDATED_CONTACT="+6281234567891"
UPDATED_NORMALIZED_CONTACT="6281234567891"
PRODUCT_PREFIX="MS07COM-${RUN_ID}"
PRODUCT_NAME="${PRODUCT_PREFIX} Bayam Komunikasi"
LOCATION_LABEL="Simpang Lima ${RUN_ID}, Semarang"
LOCATION_LAT="-6.9903000"
LOCATION_LON="110.4229000"
export AGENT_BROWSER_SESSION="${AGENT_BROWSER_SESSION:-ms07-communication-e2e-${RUN_ID}}"

source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/verify-email.sh"

close_browser() {
    agent-browser close >/dev/null 2>&1 || true
}

fail() {
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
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

assert_login_cta() {
    local selector="$1"
    local result

    result="$(agent-browser eval "(() => { const link = document.querySelector(${selector@Q}); if (!(link instanceof HTMLAnchorElement)) return 'missing'; const url = new URL(link.href, window.location.origin); if (url.origin !== window.location.origin) return 'origin:' + link.href; if (url.pathname !== '/login') return 'path:' + url.pathname; if (link.href.includes('wa.me')) return 'wa.me'; return 'ok'; })()" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

    if [ "$result" != "ok" ]; then
        fail "${selector} should point to login but was ${result}"
    fi
}

assert_whatsapp_link() {
    local selector="$1"
    local number="$2"
    local message="$3"
    local result

    result="$(agent-browser eval "(() => { const link = document.querySelector(${selector@Q}); if (!(link instanceof HTMLAnchorElement)) return 'missing'; const url = new URL(link.href); const decoded = decodeURIComponent(url.href); if (url.origin !== 'https://wa.me') return 'origin:' + url.origin; if (url.pathname !== '/${number}') return 'path:' + url.pathname; if (!decoded.includes(${message@Q})) return 'message'; if (link.target !== '_blank') return 'target'; if (!link.rel.includes('noopener') || !link.rel.includes('noreferrer')) return 'rel'; return 'ok'; })()" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

    if [ "$result" != "ok" ]; then
        fail "${selector} WhatsApp link invalid: ${result}"
    fi
}

assert_whatsapp_excludes_buyer() {
    local selector="$1"
    local result

    result="$(agent-browser eval "(() => { const link = document.querySelector(${selector@Q}); if (!(link instanceof HTMLAnchorElement)) return 'missing'; const decoded = decodeURIComponent(link.href); if (decoded.includes(${BUYER_EMAIL@Q})) return 'email'; if (decoded.includes(${BUYER_NAME@Q})) return 'name'; if (decoded.includes('081999999999')) return 'phone'; return 'ok'; })()" 2>/dev/null | sed -e 's/^"//' -e 's/"$//')"

    if [ "$result" != "ok" ]; then
        fail "${selector} leaked buyer data: ${result}"
    fi
}

assert_button_height() {
    local selector="$1"
    local minimum="$2"
    local height

    height="$(agent-browser eval "(() => { const el = document.querySelector(${selector@Q}); return el ? Math.round(el.getBoundingClientRect().height) : 0; })()" 2>/dev/null | tr -d '"')"

    if [ "${height:-0}" -lt "${minimum}" ]; then
        fail "${selector} height ${height} is below ${minimum}px"
    fi
}

assert_no_horizontal_overflow() {
    local page="$1"
    local fits

    agent-browser set viewport 390 844 >/dev/null
    agent-browser wait 150 >/dev/null
    fits="$(agent-browser eval "document.documentElement.scrollWidth <= window.innerWidth" 2>/dev/null)"

    if [ "$fits" != "true" ]; then
        fail "${page} overflows horizontally on mobile"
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

    agent-browser open "${BASE_URL}/login" >/dev/null
    agent-browser wait --load networkidle >/dev/null
    agent-browser fill "#email" "${email}" >/dev/null
    agent-browser fill "#password" "${PASSWORD}" >/dev/null
    agent-browser click "[data-test=login-button]" >/dev/null
    agent-browser wait --url "**/dashboard" >/dev/null
    agent-browser wait --load networkidle >/dev/null
}

trap close_browser EXIT

command -v agent-browser >/dev/null 2>&1 || fail "agent-browser is required"
[ -f "${IMAGE_PATH}" ] || fail "fixture image missing at ${IMAGE_PATH}"

printf 'E2E communication seller: %s\n' "${SELLER_EMAIL}"
printf 'E2E communication buyer: %s\n' "${BUYER_EMAIL}"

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
agent-browser fill "#description" "Sayuran segar untuk komunikasi ${RUN_ID}" >/dev/null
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

logout_user

agent-browser open "${BASE_URL}/products?q=${PRODUCT_PREFIX}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=catalog-product-link]" >/dev/null
agent-browser click "[data-test=catalog-product-link]" >/dev/null
agent-browser wait --url "**/products/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
DETAIL_URL="$(agent-browser get url)"

assert_text_contains "[data-test=seller-info]" "${CONTACT}"
assert_login_cta "[data-test=whatsapp-contact-link]"
assert_login_cta "[data-test=order-product-link]"

agent-browser click "[data-test=seller-profile-link]" >/dev/null
agent-browser wait --url "**/sellers/*" >/dev/null
agent-browser wait --load networkidle >/dev/null
SELLER_URL="$(agent-browser get url)"

agent-browser wait --text "${SELLER_NAME}" >/dev/null
assert_text_contains "[data-test=seller-public-contact]" "${CONTACT}"
assert_login_cta "[data-test=seller-whatsapp-contact-link]"
assert_no_horizontal_overflow "public seller profile guest"
assert_button_height "[data-test=seller-whatsapp-contact-link]" 44
agent-browser set viewport 1280 900 >/dev/null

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
assert_whatsapp_link "[data-test=whatsapp-contact-link]" "${NORMALIZED_CONTACT}" "${PRODUCT_NAME}"
assert_whatsapp_excludes_buyer "[data-test=whatsapp-contact-link]"
assert_no_horizontal_overflow "product detail buyer"
assert_button_height "[data-test=whatsapp-contact-link]" 44
agent-browser set viewport 1280 900 >/dev/null

agent-browser open "${SELLER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-whatsapp-contact-link]" >/dev/null
assert_whatsapp_link "[data-test=seller-whatsapp-contact-link]" "${NORMALIZED_CONTACT}" "produk Anda"
assert_whatsapp_excludes_buyer "[data-test=seller-whatsapp-contact-link]"
assert_no_horizontal_overflow "public seller profile buyer"
assert_button_height "[data-test=seller-whatsapp-contact-link]" 44
agent-browser set viewport 1280 900 >/dev/null

logout_user
login_user "${SELLER_EMAIL}"

agent-browser open "${BASE_URL}/seller/profile" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser fill "#contact" "${UPDATED_CONTACT}" >/dev/null
agent-browser scrollintoview "[data-test=update-seller-button]" >/dev/null
agent-browser click "[data-test=update-seller-button]" >/dev/null
agent-browser wait --text "Profil Seller berhasil diperbarui." >/dev/null
agent-browser wait --load networkidle >/dev/null

logout_user
login_user "${BUYER_EMAIL}"

agent-browser open "${DETAIL_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=product-detail]" >/dev/null
assert_whatsapp_link "[data-test=whatsapp-contact-link]" "${UPDATED_NORMALIZED_CONTACT}" "${PRODUCT_NAME}"
assert_whatsapp_excludes_buyer "[data-test=whatsapp-contact-link]"

agent-browser open "${SELLER_URL}" >/dev/null
agent-browser wait --load networkidle >/dev/null
agent-browser wait "[data-test=seller-whatsapp-contact-link]" >/dev/null
assert_whatsapp_link "[data-test=seller-whatsapp-contact-link]" "${UPDATED_NORMALIZED_CONTACT}" "produk Anda"
assert_whatsapp_excludes_buyer "[data-test=seller-whatsapp-contact-link]"

PAGE_ERRORS="$(agent-browser errors 2>/dev/null || true)"

if [ -n "${PAGE_ERRORS}" ]; then
    fail "browser page errors: ${PAGE_ERRORS}"
fi

printf 'E2E passed: guest login CTA -> buyer WhatsApp links on product & seller -> contact update -> mobile targets without overflow\n'
