import { Form } from '@inertiajs/react';
import type { RefObject } from 'react';
import { useEffect, useRef, useState } from 'react';
import { TwoFactorCodeInput } from '@/components/two-factor-code-input';
import { Button } from '@/components/ui/button';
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
    const codeError = errors?.confirmTwoFactorAuthentication?.code;

    return (
        <div ref={pinInputContainerRef} className="relative w-full space-y-3">
            <div className="py-2">
                <TwoFactorCodeInput
                    id="otp"
                    name="code"
                    label="Authentication code"
                    error={codeError}
                    disabled={processing}
                    onChange={onCodeChange}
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
        const timer = window.setTimeout(() => {
            pinInputContainerRef.current?.querySelector('input')?.focus();
        }, 0);

        return () => {
            window.clearTimeout(timer);
        };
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
