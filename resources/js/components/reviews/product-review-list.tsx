import type { ReactElement } from 'react';
import { formatOrderDateTime } from '@/lib/date';
import type { PublicReview } from '@/types';

type Props = {
    reviews: PublicReview[];
};

function ReviewItem({ review }: { review: PublicReview }): ReactElement {
    const createdAt =
        review.created_at !== null
            ? formatOrderDateTime(review.created_at)
            : null;

    return (
        <li
            className="min-w-0 space-y-2 rounded-lg border border-border bg-background p-3 sm:p-4"
            data-test="product-review-item"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm font-semibold text-primary-strong">
                    {String(review.rating)} / 5
                </p>
                <p className="text-xs text-muted-foreground">
                    Pembeli Terverifikasi
                </p>
            </div>
            {review.body !== null && (
                <p className="text-sm break-words whitespace-pre-line text-foreground">
                    {review.body}
                </p>
            )}
            {createdAt !== null && (
                <p className="text-xs text-muted-foreground">{createdAt}</p>
            )}
        </li>
    );
}

export function ProductReviewList({ reviews }: Props): ReactElement {
    if (reviews.length === 0) {
        return (
            <p
                className="rounded-lg border border-dashed border-border bg-muted px-4 py-6 text-center text-sm text-muted-foreground"
                data-test="product-reviews-empty"
            >
                Belum ada ulasan untuk produk ini.
            </p>
        );
    }

    return (
        <ul className="space-y-3">
            {reviews.map((review) => (
                <ReviewItem key={review.id} review={review} />
            ))}
        </ul>
    );
}
