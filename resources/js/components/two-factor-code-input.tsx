import { REGEXP_ONLY_DIGITS } from 'input-otp';
import InputError from '@/components/input-error';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Label } from '@/components/ui/label';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';

type Props = {
    id: string;
    name: string;
    label: string;
    error: string | undefined;
    disabled: boolean;
    value?: string;
    onChange: (value: string) => void;
};

export function TwoFactorCodeInput({
    id,
    name,
    label,
    error,
    disabled,
    value,
    onChange,
}: Props) {
    return (
        <div className="flex flex-col items-center justify-center space-y-3 text-center">
            <Label htmlFor={id} className="text-sm text-muted-foreground">
                {label}
            </Label>
            <div className="flex w-full items-center justify-center">
                <InputOTP
                    id={id}
                    name={name}
                    maxLength={OTP_MAX_LENGTH}
                    value={value}
                    onChange={onChange}
                    disabled={disabled}
                    pattern={REGEXP_ONLY_DIGITS}
                    autoFocus
                    aria-invalid={error ? 'true' : undefined}
                    aria-describedby={error ? `${id}-error` : undefined}
                >
                    <InputOTPGroup>
                        {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                            <InputOTPSlot
                                key={`otp-slot-${String(index)}`}
                                index={index}
                            />
                        ))}
                    </InputOTPGroup>
                </InputOTP>
            </div>
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
