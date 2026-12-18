import { Form, Head, Link } from '@inertiajs/react';
import SellerProfileController from '@/actions/App/Http/Controllers/Seller/SellerProfileController';
import Heading from '@/components/heading';
import { SellerProfileFields } from '@/components/seller/seller-profile-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit } from '@/routes/seller/profile';
import { index as sellerProductsIndex } from '@/routes/seller/products';
import type { SellerProfile, SellerProfileStatus } from '@/types';

type Props = {
    seller: SellerProfile;
    publicProfileUrl: string | null;
};

function statusLabel(status: SellerProfileStatus): string {
    return status === 'active' ? 'Aktif' : 'Ditangguhkan';
}

function SellerStatusBadge({ status }: { status: SellerProfileStatus }) {
    return (
        <Badge
            variant={status === 'active' ? 'default' : 'destructive'}
            data-test="seller-status"
        >
            {statusLabel(status)}
        </Badge>
    );
}

export default function SellerProfilePage({ seller, publicProfileUrl }: Props) {
    const isSuspended = seller.status === 'suspended';

    return (
        <>
            <Head title="Profil Seller" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <h1 className="sr-only">Profil Seller</h1>

                    <Heading
                        variant="small"
                        title="Profil Seller"
                        description="Kelola informasi usaha yang ditampilkan kepada calon pembeli."
                    />

                    <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                        <span className="text-sm text-muted-foreground">
                            Status Seller:
                        </span>
                        <SellerStatusBadge status={seller.status} />
                        {seller.status === 'active' && publicProfileUrl && (
                            <>
                                <Button
                                    variant="outline"
                                    asChild
                                    className="h-12 w-full sm:h-11 sm:w-auto"
                                >
                                    <Link
                                        href={publicProfileUrl}
                                        data-test="public-seller-link"
                                    >
                                        Lihat profil publik
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    className="h-12 w-full sm:h-11 sm:w-auto"
                                >
                                    <Link
                                        href={sellerProductsIndex()}
                                        data-test="manage-products-link"
                                    >
                                        Kelola Produk
                                    </Link>
                                </Button>
                            </>
                        )}
                    </div>

                    {isSuspended && (
                        <p
                            role="status"
                            className="rounded-lg border border-destructive/40 bg-muted px-4 py-3 text-sm text-foreground"
                        >
                            Akun Seller Anda sedang ditangguhkan. Hubungi admin
                            untuk informasi lebih lanjut.
                        </p>
                    )}

                    <Form
                        {...SellerProfileController.update.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-5 sm:space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <SellerProfileFields
                                    defaultValues={seller}
                                    errors={errors}
                                />

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                    data-test="update-seller-button"
                                >
                                    {processing && <Spinner />}
                                    Simpan Perubahan
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}

SellerProfilePage.layout = {
    breadcrumbs: [
        {
            title: 'Profil Seller',
            href: edit(),
        },
    ],
};
