import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type Props = {
    value: number;
    error?: string | undefined;
    onChange: (value: number) => void;
};

const RATING_TEXT: Record<number, string> = {
    0: 'Belum dinilai',
    1: '1 dari 5 bintang',
    2: '2 dari 5 bintang',
    3: '3 dari 5 bintang',
    4: '4 dari 5 bintang',
    5: '5 dari 5 bintang',
};

function ratingText(value: number): string {
    return RATING_TEXT[value] ?? 'Belum dinilai';
}

export function StarRatingInput({
    value,
    error,
    onChange,
}: Props): ReactElement {
    const describedBy = error
        ? 'review-rating-hint review-rating-error'
        : 'review-rating-hint';

    return (
        <div className="grid gap-2">
            <Label htmlFor="review-rating">
                Rating (1 sampai 5 bintang)
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>

            <div className="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                <input
                    id="review-rating"
                    name="rating"
                    type="range"
                    min={0}
                    max={5}
                    step={1}
                    value={value}
                    required
                    onChange={(event) => {
                        onChange(Number(event.target.value));
                    }}
                    aria-valuetext={ratingText(value)}
                    aria-invalid={error ? 'true' : 'false'}
                    aria-describedby={describedBy}
                    className="h-11 w-full max-w-64 cursor-pointer accent-primary-strong"
                    data-test="review-rating"
                />
                <output
                    htmlFor="review-rating"
                    aria-hidden="true"
                    className="text-sm font-semibold text-foreground"
                    data-test="review-rating-output"
                >
                    {value > 0 ? `${String(value)} / 5` : 'Belum dinilai'}
                </output>
            </div>

            <p
                id="review-rating-hint"
                className="text-sm text-muted-foreground"
            >
                Geser untuk memilih 1 sampai 5 bintang.
            </p>
            <InputError id="review-rating-error" message={error} />
        </div>
    );
}
