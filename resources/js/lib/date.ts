const orderDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

export function formatOrderDateTime(isoDate: string): string {
    const date = new Date(isoDate);

    if (Number.isNaN(date.getTime())) {
        return isoDate;
    }

    return orderDateTimeFormatter.format(date);
}

const reportDateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});

export function formatReportDate(dateOnly: string): string {
    const date = new Date(`${dateOnly}T00:00:00+07:00`);

    if (Number.isNaN(date.getTime())) {
        return dateOnly;
    }

    return reportDateFormatter.format(date);
}
