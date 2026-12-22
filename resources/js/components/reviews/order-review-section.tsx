import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import orders from '@/routes/orders';
import type { OrderDetail } from '@/types';

type Props = {
    order: Pick<OrderDetail, 'id' | 'can_review' | 'review'>;
};

export function OrderReviewSection({ order }: Props): ReactElement | null {
    const canReview = order.can_review === true;
    const review = order.review ?? null;

    if (!canReview && review === null) {
        return null;
    }

    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-review-heading"
            data-test="order-review-section"
        >
            <h2
                id="order-review-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Ulasan Pesanan
            </h2>

            {canReview && (
                <>
                    <p className="text-sm text-muted-foreground">
                        Pesanan sudah selesai. Bagikan pengalaman Anda kepada
                        pembeli lain.
                    </p>
                    <Button
                        asChild
                        className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                    >
                        <Link
                            href={orders.reviews.create(order.id)}
                            data-test="review-create-link"
                        >
                            Tulis Ulasan
                        </Link>
                    </Button>
                </>
            )}

            {review !== null && (
                <div
                    className="space-y-2 rounded-lg bg-muted p-3 sm:p-4"
                    data-test="order-review-summary"
                >
                    <div className="flex flex-wrap items-center gap-2">
                        <p className="font-semibold text-primary-strong">
                            {String(review.rating)} / 5
                        </p>
                        <span className="text-xs text-muted-foreground">
                            {review.status_label}
                        </span>
                    </div>
                    {review.body !== null && (
                        <p className="text-sm break-words whitespace-pre-line text-foreground">
                            {review.body}
                        </p>
                    )}
                </div>
            )}
        </section>
    );
}
