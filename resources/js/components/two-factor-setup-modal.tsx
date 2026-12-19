import { Check, Copy } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import AlertError from '@/components/alert-error';
import {
    GridScanIcon,
    QrCodePreview,
} from '@/components/two-factor-setup-visuals';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import TwoFactorVerificationStep from '@/components/two-factor-verification-step';
import { useAppearance } from '@/hooks/use-appearance';
import { useClipboard } from '@/hooks/use-clipboard';

type ManualSetupKeyProps = {
    manualSetupKey: string | null;
    copiedText: string | null;
    onCopy: (value: string) => void;
};

function ManualSetupKey({
    manualSetupKey,
    copiedText,
    onCopy,
}: ManualSetupKeyProps) {
    const IconComponent = copiedText === manualSetupKey ? Check : Copy;

    return (
        <div className="w-full space-y-2">
            <Label
                htmlFor="manual-setup-key"
                className="text-xs text-muted-foreground"
            >
                Setup key
            </Label>
            <div className="flex w-full space-x-2">
                <div className="flex w-full items-stretch overflow-hidden rounded-xl border border-border">
                    {!manualSetupKey ? (
                        <div className="flex h-full w-full items-center justify-center bg-muted p-3">
                            <Spinner />
                        </div>
                    ) : (
                        <>
                            <input
                                id="manual-setup-key"
                                name="manual_setup_key"
                                type="text"
                                readOnly
                                value={manualSetupKey}
                                className="h-full w-full bg-background p-3 text-foreground outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset"
                            />
                            <button
                                type="button"
                                aria-label={
                                    copiedText === manualSetupKey
                                        ? 'Setup key copied'
                                        : 'Copy setup key'
                                }
                                onClick={() => {
                                    onCopy(manualSetupKey);
                                }}
                                className="border-l border-border px-3 hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none focus-visible:ring-inset"
                            >
                                <IconComponent
                                    className="w-4"
                                    aria-hidden="true"
                                />
                            </button>
                        </>
                    )}
                </div>
            </div>
        </div>
    );
}

function TwoFactorSetupStep({
    qrCodeSvg,
    manualSetupKey,
    buttonText,
    onNextStep,
    errors,
}: {
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    buttonText: string;
    onNextStep: () => void;
    errors: string[];
}) {
    const { resolvedAppearance } = useAppearance();
    const [copiedText, copy] = useClipboard();

    return (
        <>
            {errors.length ? (
                <AlertError errors={errors} />
            ) : (
                <>
                    <QrCodePreview
                        qrCodeSvg={qrCodeSvg}
                        isDark={resolvedAppearance === 'dark'}
                    />

                    <div className="flex w-full space-x-5">
                        <Button className="w-full" onClick={onNextStep}>
                            {buttonText}
                        </Button>
                    </div>

                    <div className="relative flex w-full items-center justify-center">
                        <div className="absolute inset-0 top-1/2 h-px w-full bg-border" />
                        <span className="relative bg-card px-2 py-1">
                            or, enter the code manually
                        </span>
                    </div>

                    <ManualSetupKey
                        manualSetupKey={manualSetupKey}
                        copiedText={copiedText}
                        onCopy={(value) => {
                            void copy(value);
                        }}
                    />
                </>
            )}
        </>
    );
}

type ModalConfig = {
    title: string;
    description: string;
    buttonText: string;
};

function getModalConfig(
    twoFactorEnabled: boolean,
    showVerificationStep: boolean,
): ModalConfig {
    if (twoFactorEnabled) {
        return {
            title: 'Two-factor authentication enabled',
            description:
                'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
            buttonText: 'Close',
        };
    }

    if (showVerificationStep) {
        return {
            title: 'Verify authentication code',
            description: 'Enter the 6-digit code from your authenticator app',
            buttonText: 'Continue',
        };
    }

    return {
        title: 'Enable two-factor authentication',
        description:
            'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app',
        buttonText: 'Continue',
    };
}

function useSetupDataFetch(
    isOpen: boolean,
    qrCodeSvg: string | null,
    fetchSetupData: () => Promise<void>,
) {
    const fetchSetupDataRef = useRef(fetchSetupData);

    useEffect(() => {
        fetchSetupDataRef.current = fetchSetupData;
    }, [fetchSetupData]);

    useEffect(() => {
        if (isOpen && !qrCodeSvg) {
            void fetchSetupDataRef.current();
        }
    }, [isOpen, qrCodeSvg]);
}

type ModalContentProps = {
    modalConfig: ModalConfig;
    showVerificationStep: boolean;
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    errors: string[];
    onClose: () => void;
    onBack: () => void;
    onNextStep: () => void;
};

function TwoFactorModalContent({
    modalConfig,
    showVerificationStep,
    qrCodeSvg,
    manualSetupKey,
    errors,
    onClose,
    onBack,
    onNextStep,
}: ModalContentProps) {
    return (
        <DialogContent className="sm:max-w-md">
            <DialogHeader className="flex items-center justify-center">
                <GridScanIcon />
                <DialogTitle>{modalConfig.title}</DialogTitle>
                <DialogDescription className="text-center">
                    {modalConfig.description}
                </DialogDescription>
            </DialogHeader>

            <div className="flex flex-col items-center space-y-5">
                {showVerificationStep ? (
                    <TwoFactorVerificationStep
                        onClose={onClose}
                        onBack={onBack}
                    />
                ) : (
                    <TwoFactorSetupStep
                        qrCodeSvg={qrCodeSvg}
                        manualSetupKey={manualSetupKey}
                        buttonText={modalConfig.buttonText}
                        onNextStep={onNextStep}
                        errors={errors}
                    />
                )}
            </div>
        </DialogContent>
    );
}

type Props = {
    isOpen: boolean;
    onClose: () => void;
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    clearSetupData: () => void;
    fetchSetupData: () => Promise<void>;
    errors: string[];
};

export default function TwoFactorSetupModal({
    isOpen,
    onClose,
    requiresConfirmation,
    twoFactorEnabled,
    qrCodeSvg,
    manualSetupKey,
    clearSetupData,
    fetchSetupData,
    errors,
}: Props) {
    const [showVerificationStep, setShowVerificationStep] =
        useState<boolean>(false);
    const modalConfig = getModalConfig(twoFactorEnabled, showVerificationStep);

    const resetModalState = useCallback(() => {
        if (twoFactorEnabled) {
            clearSetupData();
        }

        setShowVerificationStep(false);
    }, [clearSetupData, twoFactorEnabled]);

    const handleClose = useCallback(() => {
        resetModalState();
        onClose();
    }, [onClose, resetModalState]);

    const handleModalNextStep = useCallback(() => {
        if (requiresConfirmation) {
            setShowVerificationStep(true);

            return;
        }

        clearSetupData();
        handleClose();
    }, [requiresConfirmation, clearSetupData, handleClose]);

    useSetupDataFetch(isOpen, qrCodeSvg, fetchSetupData);

    return (
        <Dialog
            open={isOpen}
            onOpenChange={(open) => {
                if (!open) {
                    handleClose();
                }
            }}
        >
            <TwoFactorModalContent
                modalConfig={modalConfig}
                showVerificationStep={showVerificationStep}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                errors={errors}
                onClose={handleClose}
                onBack={() => {
                    setShowVerificationStep(false);
                }}
                onNextStep={handleModalNextStep}
            />
        </Dialog>
    );
}
