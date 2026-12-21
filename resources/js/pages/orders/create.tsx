import { Form, Head, Link } from '@inertiajs/react';
import OrderController from '@/actions/App/Http/Controllers/OrderController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/currency';
import { show as productShow, index as productsIndex } from '@/routes/products';
import type { ProductDetail } from '@/types';

type Props = {
    product: ProductDetail;
    idempotency_key: string;
};

function CheckoutProduct({ product }: { product: ProductDetail }) {
    return (
        <section
            className="flex min-w-0 gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:gap-4 sm:p-5"
            aria-labelledby="checkout-product-heading"
            data-test="checkout-product"
        >
            {product.image_url !== null ? (
                <img
                    src={product.image_url}
                    alt={`Foto ${product.name}`}
                    width={640}
                    height={480}
                    loading="lazy"
                    className="h-24 w-24 shrink-0 rounded-lg border border-border object-cover sm:h-32 sm:w-32"
                />
            ) : (
                <div
                    className="flex h-24 w-24 shrink-0 items-center justify-center rounded-lg border border-dashed border-border bg-muted text-center text-xs text-muted-foreground sm:h-32 sm:w-32"
                    aria-label={`${product.name} belum memiliki foto`}
                >
                    Belum ada foto
                </div>
            )}
            <div className="min-w-0 flex-1 space-y-1">
                <h2
                    id="checkout-product-heading"
                    className="text-base font-semibold break-words text-foreground"
                    data-test="checkout-product-name"
                >
                    {product.name}
                </h2>
                <p className="text-sm font-semibold text-primary-strong">
                    {formatRupiah(product.price)} / {product.unit}
                </p>
                <p className="text-sm text-muted-foreground">
                    Stok tersedia: {String(product.stock)} {product.unit}
                </p>
                {product.seller !== null && (
                    <p className="text-sm break-words text-muted-foreground">
                        Penjual: {product.seller.seller_name}
                    </p>
                )}
                <p className="text-sm break-words text-muted-foreground">
                    Lokasi: {product.location}
                </p>
            </div>
        </section>
    );
}

function QuantityField({ error }: { error: string | undefined }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="quantity">
                Jumlah
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <Input
                id="quantity"
                name="quantity"
                type="text"
                inputMode="numeric"
                pattern="[0-9]*"
                defaultValue="1"
                required
                maxLength={7}
                className="h-12 w-full text-base sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={
                    error ? 'quantity-hint quantity-error' : 'quantity-hint'
                }
                data-test="order-quantity"
            />
            <p id="quantity-hint" className="text-sm text-muted-foreground">
                Masukkan jumlah yang ingin dipesan. Stok akan diperiksa saat
                pesanan dibuat.
            </p>
            <InputError id="quantity-error" message={error} />
        </div>
    );
}

function NotesField({ error }: { error: string | undefined }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="notes">Catatan (opsional)</Label>
            <textarea
                id="notes"
                name="notes"
                rows={4}
                maxLength={500}
                placeholder="Contoh: ambil sore hari atau sepakati pengiriman dengan penjual."
                className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? 'notes-error' : undefined}
                data-test="order-notes"
            />
            <InputError id="notes-error" message={error} />
        </div>
    );
}

export default function OrderCreate({ product, idempotency_key }: Props) {
    return (
        <>
            <Head title="Pesan Produk" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <Link
                        href={productShow(product.id)}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        data-test="checkout-back-link"
                    >
                        Kembali ke produk
                    </Link>

                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Pesan Produk
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Tentukan jumlah pesanan. Pembayaran dan pengiriman
                            disepakati langsung dengan penjual.
                        </p>
                    </header>

                    <CheckoutProduct product={product} />

                    <Form
                        {...OrderController.store.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-5 sm:space-y-6"
                        data-test="checkout-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="product_id"
                                    value={product.id}
                                />
                                <input
                                    type="hidden"
                                    name="idempotency_key"
                                    value={idempotency_key}
                                />
                                <InputError message={errors.product_id} />
                                <InputError message={errors.idempotency_key} />

                                <QuantityField error={errors.quantity} />
                                <NotesField error={errors.notes} />

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                    data-test="submit-order-button"
                                >
                                    {processing && <Spinner />}
                                    Buat Pesanan
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}

OrderCreate.layout = {
    breadcrumbs: [
        {
            title: 'Pesan Produk',
            href: productsIndex(),
        },
    ],
};
