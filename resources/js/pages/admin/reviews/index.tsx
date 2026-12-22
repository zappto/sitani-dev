import { useState } from 'react';
import type { ReactElement } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageShell } from '@/components/admin/page-shell';
import { AdminPagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { formatOrderDateTime } from '@/lib/date';
import admin from '@/routes/admin';
import type { AdminReview, AdminReviewsPage } from '@/types';

type Props = {
    reviews: AdminReviewsPage;
};

function reviewProductName(review: AdminReview): string {
    return review.product?.name ?? 'Produk tidak tersedia';
}

function reviewBuyerName(review: AdminReview): string {
    return review.buyer?.name ?? 'Akun tidak tersedia';
}

function reviewSellerName(review: AdminReview): string {
    return review.seller?.seller_name ?? 'Seller tidak tersedia';
}

function reviewCreatedAt(review: AdminReview): string {
    return review.created_at !== null
        ? formatOrderDateTime(review.created_at)
        : 'Tidak tersedia';
}

function ReviewMeta({ review }: { review: AdminReview }): ReactElement {
    return (
        <dl className="grid gap-1 text-sm text-muted-foreground sm:grid-cols-2">
            <div>
                <dt className="inline">Pembeli: </dt>
                <dd className="inline break-words text-foreground">
                    {reviewBuyerName(review)}
                </dd>
            </div>
            <div>
                <dt className="inline">Seller: </dt>
                <dd className="inline break-words text-foreground">
                    {reviewSellerName(review)}
                </dd>
            </div>
            <div className="sm:col-span-2">
                <dt className="inline">Dibuat: </dt>
                <dd className="inline text-foreground">
                    {reviewCreatedAt(review)}
                </dd>
            </div>
        </dl>
    );
}

function ReviewCard({
    review,
    onTakedown,
}: {
    review: AdminReview;
    onTakedown: (review: AdminReview) => void;
}): ReactElement {
    const isVisible = review.status === 'visible';

    return (
        <li
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
            data-test="admin-review-row"
        >
            <div className="space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold break-words text-foreground">
                        {reviewProductName(review)}
                    </h2>
                    <StatusBadge
                        tone={isVisible ? 'positive' : 'muted'}
                        label={review.status_label}
                        testId="admin-review-status"
                    />
                </div>

                <p className="text-sm font-semibold text-primary-strong">
                    {String(review.rating)} / 5
                </p>

                {review.body !== null && (
                    <p className="text-sm break-words whitespace-pre-line text-foreground">
                        {review.body}
                    </p>
                )}

                <ReviewMeta review={review} />
            </div>

            {isVisible && (
                <Button
                    type="button"
                    variant="destructive"
                    className="h-11 w-full sm:w-auto"
                    onClick={() => {
                        onTakedown(review);
                    }}
                    data-test="admin-review-takedown-button"
                >
                    Sembunyikan Ulasan
                </Button>
            )}
        </li>
    );
}

export default function AdminReviewsIndex({ reviews }: Props): ReactElement {
    const [selectedReview, setSelectedReview] = useState<AdminReview | null>(
        null,
    );
    const [isProcessing, setIsProcessing] = useState(false);
    const errors = usePage().props.errors;
    const firstError = Object.values(errors)[0];

    function confirmTakedown(): void {
        if (selectedReview === null) {
            return;
        }

        setIsProcessing(true);
        router.patch(
            admin.reviews.takedown.url(selectedReview.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsProcessing(false);
                    setSelectedReview(null);
                },
            },
        );
    }

    return (
        <>
            <Head title="Moderasi Ulasan" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Moderasi Ulasan"
                    description="Tinjau ulasan pembeli dan sembunyikan ulasan yang melanggar ketentuan."
                />

                <InputError message={firstError} />

                {reviews.data.length === 0 ? (
                    <AdminEmptyState
                        message="Belum ada ulasan pembeli."
                        testId="admin-reviews-empty"
                    />
                ) : (
                    <ul className="space-y-3">
                        {reviews.data.map((review) => (
                            <ReviewCard
                                key={review.id}
                                review={review}
                                onTakedown={setSelectedReview}
                            />
                        ))}
                    </ul>
                )}

                <AdminPagination
                    prevUrl={reviews.links.prev}
                    nextUrl={reviews.links.next}
                    label="Navigasi halaman ulasan"
                />

                <ConfirmActionSheet
                    open={selectedReview !== null}
                    title="Sembunyikan ulasan ini?"
                    description="Ulasan tidak akan tampil di halaman publik dan tidak dihitung dalam rating produk maupun Seller. Data ulasan tetap tersedia untuk Admin."
                    confirmLabel="Sembunyikan Ulasan"
                    isProcessing={isProcessing}
                    sheetTestId="review-takedown-sheet"
                    cancelTestId="cancel-review-takedown-button"
                    confirmTestId="confirm-review-takedown-button"
                    onOpenChange={(open) => {
                        if (!open && !isProcessing) {
                            setSelectedReview(null);
                        }
                    }}
                    onConfirm={confirmTakedown}
                />
            </AdminPageShell>
        </>
    );
}

AdminReviewsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Ulasan',
            href: admin.reviews.index(),
        },
    ],
};
