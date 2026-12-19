verify_email() {
    local email="$1"
    local script_dir
    local log_file
    local email_hash
    local verification_url=""

    script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
    log_file="${E2E_MAIL_LOG:-${script_dir}/../../storage/logs/laravel.log}"
    email_hash="$(printf '%s' "${email}" | sha1sum | awk '{print $1}')"

    for _ in {1..20}; do
        if [ -f "${log_file}" ]; then
            verification_url="$(grep -oE "https?://[^\"'<> ]*email/verify/[^\"'<> ]*" "${log_file}" 2>/dev/null | grep -F "/${email_hash}?" | tail -1 | sed 's/&amp;/\&/g' || true)"
        fi

        if [ -n "${verification_url}" ]; then
            agent-browser open "${verification_url}" >/dev/null
            agent-browser wait --fn "!window.location.pathname.startsWith('/email/verify')" >/dev/null
            agent-browser wait --load networkidle >/dev/null
            return 0
        fi

        sleep 0.25
    done

    printf 'FAIL: verification link for %s not found in %s\n' "${email}" "${log_file}" >&2
    return 1
}
