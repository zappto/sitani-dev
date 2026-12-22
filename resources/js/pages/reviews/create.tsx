import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import Heading from '@/components/heading';
import { ReviewForm } from '@/components/reviews/review-form';
import { index as ordersIndex, show as orderShow } from '@/routes/orders';
import type { ReviewOrderContext } from '@/types';

type Props = {
    order: ReviewOrderContext;
};

export default function CreateReview({ order }: Props): ReactElement {
    return (
        <>
            <Head title="Tulis Ulasan" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <Link
                        href={orderShow(order.id)}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        data-test="review-back-link"
                    >
                        Kembali ke detail pesanan
                    </Link>

                    <Heading
                        variant="small"
                        title="Tulis Ulasan"
                        description="Ulasan hanya dapat dikirim satu kali untuk pesanan yang sudah selesai."
                    />

                    <section
                        className="space-y-1 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
                        aria-labelledby="review-order-heading"
                    >
                        <h2
                            id="review-order-heading"
                            className="text-sm text-muted-foreground"
                        >
                            Pesanan {order.order_number}
                        </h2>
                        <p className="text-base font-semibold break-words text-foreground">
                            {order.product_name ?? 'Produk pesanan'}
                        </p>
                    </section>

                    <ReviewForm order={order} />
                </div>
            </div>
        </>
    );
}

CreateReview.layout = {
    breadcrumbs: [
        {
            title: 'Pesanan Saya',
            href: ordersIndex(),
        },
        {
            title: 'Tulis Ulasan',
            href: ordersIndex(),
        },
    ],
};
