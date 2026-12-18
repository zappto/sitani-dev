function normalizeWhatsAppNumber(contact: string): string | null {
    const trimmed = contact.trim();
    const digits = trimmed.startsWith('+') ? trimmed.slice(1) : trimmed;

    if (!/^\d{8,15}$/.test(digits)) {
        return null;
    }

    if (digits.startsWith('0')) {
        return `62${digits.slice(1)}`;
    }

    return digits;
}

export function buildWhatsAppUrl(
    contact: string,
    message: string,
): string | null {
    const number = normalizeWhatsAppNumber(contact);

    if (number === null) {
        return null;
    }

    return `https://wa.me/${number}?text=${encodeURIComponent(message)}`;
}
