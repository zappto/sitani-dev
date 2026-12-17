import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
};

type FieldProps = {
    error: string | undefined;
};

function RegisterNameField({ error }: FieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="name">Nama lengkap</Label>
            <Input
                id="name"
                type="text"
                required
                autoFocus
                autoComplete="name"
                name="name"
                placeholder="Nama lengkap"
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

function RegisterEmailField({ error }: FieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="email">Alamat email</Label>
            <Input
                id="email"
                type="email"
                required
                autoComplete="email"
                name="email"
                placeholder="nama@email.com"
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

type PasswordFieldProps = FieldProps & {
    passwordRules: string;
};

function RegisterPasswordField({ error, passwordRules }: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="password">Kata sandi</Label>
            <PasswordInput
                id="password"
                required
                autoComplete="new-password"
                name="password"
                placeholder="Kata sandi"
                passwordrules={passwordRules}
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

function RegisterPasswordConfirmationField({
    error,
    passwordRules,
}: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="password_confirmation">Konfirmasi kata sandi</Label>
            <PasswordInput
                id="password_confirmation"
                required
                autoComplete="new-password"
                name="password_confirmation"
                placeholder="Ulangi kata sandi"
                passwordrules={passwordRules}
                className="h-11 text-base"
            />
            <InputError message={error} />
        </div>
    );
}

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title="Daftar" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <RegisterNameField error={errors['name']} />

                            <RegisterEmailField error={errors['email']} />

                            <RegisterPasswordField
                                error={errors['password']}
                                passwordRules={passwordRules}
                            />

                            <RegisterPasswordConfirmationField
                                error={errors['password_confirmation']}
                                passwordRules={passwordRules}
                            />

                            <Button
                                type="submit"
                                className="mt-2 h-11 w-full text-[15px] font-semibold"
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Buat akun
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Sudah punya akun?{' '}
                            <TextLink href={login()}>Masuk</TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Buat akun SITANI',
    description: 'Masukkan data diri Anda untuk mulai menggunakan SITANI.',
};
