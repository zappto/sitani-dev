import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

type FieldProps = {
    error: string | undefined;
};

function ResetEmailField({ email, error }: FieldProps & { email: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="email">Email</Label>
            <Input
                id="email"
                type="email"
                name="email"
                autoComplete="email"
                value={email}
                className="mt-1 block w-full"
                readOnly
            />
            <InputError message={error} className="mt-2" />
        </div>
    );
}

type PasswordFieldProps = FieldProps & {
    passwordRules: string;
};

function ResetPasswordField({ error, passwordRules }: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="password">Password</Label>
            <PasswordInput
                id="password"
                name="password"
                autoComplete="new-password"
                className="mt-1 block w-full"
                autoFocus
                placeholder="Password"
                passwordrules={passwordRules}
            />
            <InputError message={error} />
        </div>
    );
}

function ResetPasswordConfirmationField({
    error,
    passwordRules,
}: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="password_confirmation">Confirm password</Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                autoComplete="new-password"
                className="mt-1 block w-full"
                placeholder="Confirm password"
                passwordrules={passwordRules}
            />
            <InputError message={error} className="mt-2" />
        </div>
    );
}

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Reset password" />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <ResetEmailField
                            email={email}
                            error={errors['email']}
                        />

                        <ResetPasswordField
                            error={errors['password']}
                            passwordRules={passwordRules}
                        />

                        <ResetPasswordConfirmationField
                            error={errors['password_confirmation']}
                            passwordRules={passwordRules}
                        />

                        <Button
                            type="submit"
                            className="mt-4 w-full"
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Reset password
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    title: 'Reset password',
    description: 'Please enter your new password below',
};
