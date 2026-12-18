import { Form, Head } from '@inertiajs/react';
import type { Ref } from 'react';
import { useRef } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';

// oxfmt-ignore
type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

type PasswordFieldProps = {
    error: string | undefined;
    passwordRules: string;
};

function CurrentPasswordField({
    error,
    inputRef,
}: {
    error: string | undefined;
    inputRef: Ref<HTMLInputElement>;
}) {
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor="current_password">Current password</Label>

            <PasswordInput
                id="current_password"
                ref={inputRef}
                name="current_password"
                className="mt-1 h-12 w-full text-base"
                autoComplete="current-password"
                placeholder="Current password"
            />

            <InputError message={error} />
        </div>
    );
}

function NewPasswordField({ error, passwordRules }: PasswordFieldProps) {
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor="password">New password</Label>

            <PasswordInput
                id="password"
                name="password"
                className="mt-1 h-12 w-full text-base"
                autoComplete="new-password"
                placeholder="New password"
                passwordrules={passwordRules}
            />

            <InputError message={error} />
        </div>
    );
}

function ConfirmPasswordField({ error, passwordRules }: PasswordFieldProps) {
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor="password_confirmation">Confirm password</Label>

            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                className="mt-1 h-12 w-full text-base"
                autoComplete="new-password"
                placeholder="Confirm password"
                passwordrules={passwordRules}
            />

            <InputError message={error} />
        </div>
    );
}

function UpdatePasswordForm({ passwordRules }: { passwordRules: string }) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <Form
            {...SecurityController.update.form()}
            options={{
                preserveScroll: true,
            }}
            resetOnError={[
                'password',
                'password_confirmation',
                'current_password',
            ]}
            resetOnSuccess
            onError={(errors) => {
                if (errors['password']) {
                    passwordInput.current?.focus();
                }

                if (errors['current_password']) {
                    currentPasswordInput.current?.focus();
                }
            }}
            className="space-y-6"
        >
            {({ errors, processing }) => (
                <>
                    <CurrentPasswordField
                        inputRef={currentPasswordInput}
                        error={errors['current_password']}
                    />

                    <NewPasswordField
                        error={errors['password']}
                        passwordRules={passwordRules}
                    />

                    <ConfirmPasswordField
                        error={errors['password_confirmation']}
                        passwordRules={passwordRules}
                    />

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <Button
                            disabled={processing}
                            data-test="update-password-button"
                            className="h-12 w-full text-[15px] font-semibold sm:w-auto sm:px-6"
                        >
                            Simpan
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

export default function Security(props: Props) {
    return (
        <>
            <Head title="Security settings" />

            <h1 className="sr-only">Security settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Update password"
                    description="Ensure your account is using a long, random password to stay secure"
                />

                <UpdatePasswordForm passwordRules={props.passwordRules} />
            </div>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Security settings',
            href: edit(),
        },
    ],
};
