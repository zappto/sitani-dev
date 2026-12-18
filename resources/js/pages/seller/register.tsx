import { Form, Head } from '@inertiajs/react';
import SellerRegistrationController from '@/actions/App/Http/Controllers/Seller/SellerRegistrationController';
import Heading from '@/components/heading';
import { SellerProfileFields } from '@/components/seller/seller-profile-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes/seller';
import type { SellerProfileFieldValues } from '@/types';

const emptySellerValues: SellerProfileFieldValues = {
    seller_name: '',
    description: null,
    contact: '',
    location: '',
    latitude: null,
    longitude: null,
};

export default function RegisterSeller() {
    return (
        <>
            <Head title="Daftar Seller" />

            <div className="px-4 py-6 sm:px-6">
                <div className="max-w-2xl space-y-6">
                    <h1 className="sr-only">Daftar sebagai Seller</h1>

                    <Heading
                        variant="small"
                        title="Daftar sebagai Seller"
                        description="Lengkapi profil usaha Anda. Profil Seller langsung aktif setelah formulir disimpan."
                    />

                    <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        <span>Status Seller:</span>
                        <Badge
                            variant="outline"
                            data-test="seller-registration-status"
                        >
                            Belum terdaftar
                        </Badge>
                    </div>

                    <Form
                        {...SellerRegistrationController.store.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <SellerProfileFields
                                    defaultValues={emptySellerValues}
                                    errors={errors}
                                />

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="h-12 w-full text-[15px] font-semibold sm:w-auto sm:px-6"
                                    data-test="activate-seller-button"
                                >
                                    {processing && <Spinner />}
                                    Aktifkan Seller
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}

RegisterSeller.layout = {
    breadcrumbs: [
        {
            title: 'Daftar Seller',
            href: register(),
        },
    ],
};
