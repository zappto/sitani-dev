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
                className="h-11 bg-muted text-base text-muted-foreground"
                readOnly
            />
            <InputError message={error} />
        </div>
    );
}

type PasswordFieldProps = FieldProps & {
    passwordRules: string;
};

function ResetPasswordField({ error, passwordRules }: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="password">Kata sandi baru</Label>
            <PasswordInput
                id="password"
                name="password"
                autoComplete="new-password"
                autoFocus
                placeholder="Kata sandi baru"
                passwordrules={passwordRules}
                className="h-11 text-base"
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
            <Label htmlFor="password_confirmation">
                Konfirmasi kata sandi baru
            </Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                autoComplete="new-password"
                placeholder="Ulangi kata sandi baru"
                passwordrules={passwordRules}
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Atur ulang kata sandi" />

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
                            className="mt-4 h-11 w-full text-[15px] font-semibold"
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Simpan kata sandi baru
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    title: 'Atur ulang kata sandi',
    description: 'Masukkan kata sandi baru Anda di bawah ini.',
};
