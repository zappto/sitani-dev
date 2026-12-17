import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/passkey-verify';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

type FieldProps = {
    error: string | undefined;
};

function LoginEmailField({ error }: FieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="email">Alamat email</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                autoFocus
                autoComplete="email"
                placeholder="nama@email.com"
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

function LoginPasswordField({
    error,
    canResetPassword,
}: FieldProps & { canResetPassword: boolean }) {
    return (
        <div className="grid gap-2">
            <div className="flex items-center">
                <Label htmlFor="password">Kata sandi</Label>
                {canResetPassword && (
                    <TextLink href={request()} className="ml-auto text-sm">
                        Lupa kata sandi?
                    </TextLink>
                )}
            </div>
            <PasswordInput
                id="password"
                name="password"
                required
                autoComplete="current-password"
                placeholder="Kata sandi"
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Masuk" />

            <PasskeyVerify />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <LoginEmailField error={errors['email']} />

                            <LoginPasswordField
                                error={errors['password']}
                                canResetPassword={canResetPassword}
                            />

                            <Button
                                type="submit"
                                className="mt-2 h-11 w-full text-[15px] font-semibold"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Masuk
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Belum punya akun?{' '}
                            <TextLink href={register()}>Daftar</TextLink>
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div className="mt-4 text-center text-sm font-medium text-primary-strong">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Masuk ke akun SITANI',
    description: 'Gunakan email dan kata sandi Anda untuk melanjutkan.',
};
