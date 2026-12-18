import { Form, Head, Link, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { LocationPicker } from '@/components/location/location-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

type ProfileInputProps = {
    id: string;
    label: string;
    error: string | undefined;
    defaultValue: string;
    autoComplete: string;
    type?: 'text' | 'email' | 'tel';
    inputMode?: 'text' | 'email' | 'tel' | 'decimal';
    placeholder?: string;
    hint?: string;
    maxLength?: number;
    pattern?: string;
    required?: boolean;
};

function ProfileInput({
    id,
    label,
    error,
    defaultValue,
    autoComplete,
    type = 'text',
    inputMode,
    placeholder,
    hint,
    maxLength,
    pattern,
    required = false,
}: ProfileInputProps) {
    const hintId = `${id}-hint`;
    const errorId = `${id}-error`;
    const describedBy =
        [hint ? hintId : null, error ? errorId : null]
            .filter((value): value is string => value !== null)
            .join(' ') || undefined;

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>
                {label}
                {required && (
                    <span aria-hidden="true" className="ml-1 text-destructive">
                        *
                    </span>
                )}
            </Label>

            {hint && (
                <p id={hintId} className="text-sm text-muted-foreground">
                    {hint}
                </p>
            )}

            <Input
                id={id}
                name={id}
                type={type}
                className="h-12 w-full text-base"
                defaultValue={defaultValue}
                required={required}
                autoComplete={autoComplete}
                inputMode={inputMode}
                placeholder={placeholder}
                maxLength={maxLength}
                pattern={pattern}
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy}
            />

            <InputError id={errorId} className="mt-2" message={error} />
        </div>
    );
}

function ProfileEmailVerificationNotice({
    status,
}: {
    status: string | undefined;
}) {
    return (
        <div>
            <p className="-mt-4 text-sm text-muted-foreground">
                Your email address is unverified.{' '}
                <Link
                    href={send()}
                    as="button"
                    className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current!"
                >
                    Click here to re-send the verification email.
                </Link>
            </p>

            {status === 'verification-link-sent' && (
                <div className="mt-2 text-sm font-medium text-green-600">
                    A new verification link has been sent to your email address.
                </div>
            )}
        </div>
    );
}

type ProfileFieldsProps = {
    user: NonNullable<Auth['user']>;
    errors: Record<string, string | undefined>;
    mustVerifyEmail: boolean;
    status: string | undefined;
};

function ProfileFields({
    user,
    errors,
    mustVerifyEmail,
    status,
}: ProfileFieldsProps) {
    return (
        <>
            <ProfileInput
                id="name"
                label="Name"
                error={errors['name']}
                defaultValue={user.name}
                autoComplete="name"
                placeholder="Full name"
                maxLength={255}
                required
            />

            <ProfileInput
                id="email"
                label="Email address"
                type="email"
                error={errors['email']}
                defaultValue={user.email}
                autoComplete="email"
                inputMode="email"
                placeholder="nama@email.com"
                maxLength={255}
                required
            />

            {mustVerifyEmail && user.email_verified_at === null && (
                <ProfileEmailVerificationNotice status={status} />
            )}

            <ProfileInput
                id="phone"
                label="Phone number"
                type="tel"
                error={errors['phone']}
                defaultValue={user.phone ?? ''}
                autoComplete="tel"
                inputMode="tel"
                placeholder="081234567890"
                hint="8-15 digits, optional leading +."
                maxLength={30}
                pattern="[+]?[0-9]{8,15}"
            />

            <LocationPicker
                addressName="address"
                addressLabel="Address"
                addressPlaceholder="Street, city"
                addressHint="Optional. Type an address and pick a suggestion, or click the map to set the location."
                defaultValues={{
                    address: user.address,
                    latitude: user.latitude,
                    longitude: user.longitude,
                }}
                errors={errors}
            />
        </>
    );
}

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;
    const user = auth.user;

    if (user === null) {
        return null;
    }

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="min-w-0 space-y-5 sm:space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name, email, contact, and location"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <ProfileFields
                                user={user}
                                errors={errors}
                                mustVerifyEmail={mustVerifyEmail}
                                status={status}
                            />

                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                    className="h-12 w-full text-[15px] font-semibold sm:w-auto sm:px-6"
                                >
                                    Simpan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
