import { Link, useForm, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { StarRatingInput } from '@/components/reviews/star-rating-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import orders, { show as orderShow } from '@/routes/orders';
import type { ReviewOrderContext } from '@/types';

type Props = {
    order: ReviewOrderContext;
};

export function ReviewForm({ order }: Props): ReactElement {
    const { data, setData, post, processing, errors } = useForm({
        rating: order.rating ?? 0,
        body: '',
    });
    const pageErrors = usePage().props.errors;
    const bodyDescribedBy = errors.body
        ? 'review-body-hint review-body-error'
        : 'review-body-hint';

    function handleSubmit(): void {
        post(orders.reviews.store.url(order.id), { preserveScroll: true });
    }

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                handleSubmit();
            }}
            className="space-y-5 rounded-xl border border-border bg-card p-4 shadow-sm sm:space-y-6 sm:p-5"
            data-test="review-form"
        >
            <StarRatingInput
                value={data.rating}
                error={errors.rating}
                onChange={(value) => {
                    setData('rating', value);
                }}
            />

            <div className="grid gap-2">
                <Label htmlFor="review-body">Ulasan (opsional)</Label>
                <textarea
                    id="review-body"
                    name="body"
                    rows={5}
                    maxLength={1000}
                    value={data.body}
                    onChange={(event) => {
                        setData('body', event.target.value);
                    }}
                    placeholder="Ceritakan kualitas produk dan pengalaman bertransaksi."
                    aria-invalid={errors.body ? 'true' : 'false'}
                    aria-describedby={bodyDescribedBy}
                    className="flex min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
                    data-test="review-body"
                />
                <p
                    id="review-body-hint"
                    className="text-sm text-muted-foreground"
                >
                    Maksimal 1000 karakter. Identitas Anda tidak ditampilkan
                    pada ulasan publik.
                </p>
                <InputError id="review-body-error" message={errors.body} />
            </div>

            <InputError message={pageErrors.order} />

            <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <Button
                    type="submit"
                    disabled={processing}
                    className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                    data-test="submit-review-button"
                >
                    {processing && <Spinner />}
                    Kirim Ulasan
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    asChild
                    className="h-12 w-full sm:h-11 sm:w-auto"
                >
                    <Link href={orderShow(order.id)}>Batal</Link>
                </Button>
            </div>
        </form>
    );
}
