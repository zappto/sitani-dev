import type { ReactElement } from 'react';

type Props = {
    average: number | null;
    count: number;
    testId: string;
    label: string;
    size?: 'compact' | 'default';
};

const ratingFormatter = new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

function formatRating(value: number): string {
    return ratingFormatter.format(value);
}

export function RatingSummary({
    average,
    count,
    testId,
    label,
    size = 'default',
}: Props): ReactElement {
    if (count === 0 || average === null) {
        return (
            <p
                data-test={testId}
                className={
                    size === 'compact'
                        ? 'text-xs text-muted-foreground'
                        : 'text-sm text-muted-foreground'
                }
            >
                Belum ada ulasan
            </p>
        );
    }

    const formatted = formatRating(average);

    return (
        <div
            data-test={testId}
            className={
                size === 'compact'
                    ? 'flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground'
                    : 'flex flex-wrap items-center gap-2 text-sm text-muted-foreground'
            }
        >
            <meter
                min={0}
                max={5}
                value={average}
                aria-label={`${label} rata-rata ${formatted} dari 5`}
                aria-valuetext={`${formatted} dari 5`}
                className="h-2 w-16 accent-primary-strong sm:w-20"
            >
                {formatted} dari 5
            </meter>
            <span className="font-semibold text-foreground">
                {formatted} / 5
            </span>
            <span>({String(count)} ulasan)</span>
        </div>
    );
}
