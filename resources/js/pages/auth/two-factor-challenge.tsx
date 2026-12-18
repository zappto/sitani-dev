import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { store } from '@/routes/two-factor/login';

type FieldProps = {
    error: string | undefined;
};

type AuthConfigContent = {
    title: string;
    description: string;
    toggleText: string;
};

function getAuthConfigContent(showRecoveryInput: boolean): AuthConfigContent {
    if (showRecoveryInput) {
        return {
            title: 'Kode pemulihan',
            description:
                'Konfirmasi akses ke akun Anda dengan memasukkan salah satu kode pemulihan darurat.',
            toggleText: 'masuk menggunakan kode autentikator',
        };
    }

    return {
        title: 'Kode autentikasi',
        description:
            'Masukkan kode autentikasi dari aplikasi autentikator Anda.',
        toggleText: 'masuk menggunakan kode pemulihan',
    };
}

function RecoveryCodeInput({ error }: FieldProps) {
    return (
        <>
            <Input
                name="recovery_code"
                type="text"
                placeholder="Masukkan kode pemulihan"
                autoFocus
                required
                className="h-12 text-base"
            />
            <InputError message={error} />
        </>
    );
}

type OtpCodeInputProps = {
    code: string;
    processing: boolean;
    error: string | undefined;
    onChange: (value: string) => void;
};

function OtpCodeInput({
    code,
    processing,
    error,
    onChange,
}: OtpCodeInputProps) {
    return (
        <div className="flex flex-col items-center justify-center space-y-3 text-center">
            <div className="flex w-full items-center justify-center">
                <InputOTP
                    name="code"
                    maxLength={OTP_MAX_LENGTH}
                    value={code}
                    onChange={onChange}
                    disabled={processing}
                    pattern={REGEXP_ONLY_DIGITS}
                    autoFocus
                >
                    <InputOTPGroup>
                        {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                            <InputOTPSlot key={index} index={index} />
                        ))}
                    </InputOTPGroup>
                </InputOTP>
            </div>
            <InputError message={error} />
        </div>
    );
}

type ModeToggleProps = {
    toggleText: string;
    onToggle: () => void;
};

function TwoFactorModeToggle({ toggleText, onToggle }: ModeToggleProps) {
    return (
        <div className="text-center text-sm text-muted-foreground">
            <span>atau Anda dapat </span>
            <button
                type="button"
                className="cursor-pointer rounded-sm text-primary-strong underline decoration-primary-strong/40 underline-offset-4 transition-colors duration-200 ease-out hover:decoration-primary-strong focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                onClick={onToggle}
            >
                {toggleText}
            </button>
        </div>
    );
}

export default function TwoFactorChallenge() {
    const [showRecoveryInput, setShowRecoveryInput] = useState<boolean>(false);
    const [code, setCode] = useState<string>('');

    const authConfigContent = useMemo<AuthConfigContent>(
        () => getAuthConfigContent(showRecoveryInput),
        [showRecoveryInput],
    );

    setLayoutProps({
        title: authConfigContent.title,
        description: authConfigContent.description,
    });

    const toggleRecoveryMode = (clearErrors: () => void): void => {
        setShowRecoveryInput(!showRecoveryInput);
        clearErrors();
        setCode('');
    };

    return (
        <>
            <Head title="Verifikasi dua langkah" />

            <div className="space-y-6">
                <Form
                    {...store.form()}
                    className="space-y-4"
                    resetOnError
                    resetOnSuccess={!showRecoveryInput}
                >
                    {({ errors, processing, clearErrors }) => (
                        <>
                            {showRecoveryInput ? (
                                <RecoveryCodeInput
                                    error={errors['recovery_code']}
                                />
                            ) : (
                                <OtpCodeInput
                                    code={code}
                                    processing={processing}
                                    error={errors['code']}
                                    onChange={setCode}
                                />
                            )}

                            <Button
                                type="submit"
                                className="h-12 w-full text-[15px] font-semibold"
                                disabled={processing}
                            >
                                Lanjutkan
                            </Button>

                            <TwoFactorModeToggle
                                toggleText={authConfigContent.toggleText}
                                onToggle={() => {
                                    toggleRecoveryMode(clearErrors);
                                }}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
