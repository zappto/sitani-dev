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
            <Label htmlFor="name">Name</Label>
            <Input
                id="name"
                type="text"
                required
                autoFocus
                tabIndex={1}
                autoComplete="name"
                name="name"
                placeholder="Full name"
            />
            <InputError message={error} className="mt-2" />
        </div>
    );
}

function RegisterEmailField({ error }: FieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="email">Email address</Label>
            <Input
                id="email"
                type="email"
                required
                tabIndex={2}
                autoComplete="email"
                name="email"
                placeholder="email@example.com"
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
            <Label htmlFor="password">Password</Label>
            <PasswordInput
                id="password"
                required
                tabIndex={3}
                autoComplete="new-password"
                name="password"
                placeholder="Password"
                passwordrules={passwordRules}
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
            <Label htmlFor="password_confirmation">Confirm password</Label>
            <PasswordInput
                id="password_confirmation"
                required
                tabIndex={4}
                autoComplete="new-password"
                name="password_confirmation"
                placeholder="Confirm password"
                passwordrules={passwordRules}
            />
            <InputError message={error} />
        </div>
    );
}

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title="Register" />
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
                                className="mt-2 w-full"
                                tabIndex={5}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Create account
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Already have an account?{' '}
                            <TextLink href={login()} tabIndex={6}>
                                Log in
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Create an account',
    description: 'Enter your details below to create your account',
};
