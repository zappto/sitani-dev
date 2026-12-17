import { Form } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import type { RefObject } from 'react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { confirm } from '@/routes/two-factor';

type VerificationErrors = {
    confirmTwoFactorAuthentication?: { code?: string };
};

type VerificationFieldsProps = {
    code: string;
    processing: boolean;
    errors: VerificationErrors | undefined;
    onCodeChange: (code: string) => void;
    onBack: () => void;
    pinInputContainerRef: RefObject<HTMLDivElement | null>;
};

function VerificationFields({
    code,
    processing,
    errors,
    onCodeChange,
    onBack,
    pinInputContainerRef,
}: VerificationFieldsProps) {
    return (
        <div ref={pinInputContainerRef} className="relative w-full space-y-3">
            <div className="flex w-full flex-col items-center space-y-3 py-2">
                <InputOTP
                    id="otp"
                    name="code"
                    maxLength={OTP_MAX_LENGTH}
                    onChange={onCodeChange}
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
                <InputError
                    message={errors?.confirmTwoFactorAuthentication?.code}
                />
            </div>

            <div className="flex w-full space-x-5">
                <Button
                    type="button"
                    variant="outline"
                    className="flex-1"
                    onClick={onBack}
                    disabled={processing}
                >
                    Back
                </Button>
                <Button
                    type="submit"
                    className="flex-1"
                    disabled={processing || code.length < OTP_MAX_LENGTH}
                >
                    Confirm
                </Button>
            </div>
        </div>
    );
}

export default function TwoFactorVerificationStep({
    onClose,
    onBack,
}: {
    onClose: () => void;
    onBack: () => void;
}) {
    const [code, setCode] = useState<string>('');
    const pinInputContainerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        setTimeout(() => {
            pinInputContainerRef.current?.querySelector('input')?.focus();
        }, 0);
    }, []);

    return (
        <Form
            {...confirm.form()}
            onSuccess={() => {
                onClose();
            }}
            resetOnError
            resetOnSuccess
        >
            {({
                processing,
                errors,
            }: {
                processing: boolean;
                errors?: VerificationErrors;
            }) => (
                <VerificationFields
                    code={code}
                    processing={processing}
                    errors={errors}
                    onCodeChange={setCode}
                    onBack={onBack}
                    pinInputContainerRef={pinInputContainerRef}
                />
            )}
        </Form>
    );
}
