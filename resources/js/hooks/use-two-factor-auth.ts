import type { UrlMethodPair } from '@inertiajs/core';
import { useHttp } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { qrCode, recoveryCodes, secretKey } from '@/routes/two-factor';

export type UseTwoFactorAuthReturn = {
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    recoveryCodesList: string[];
    hasSetupData: boolean;
    errors: string[];
    clearErrors: () => void;
    clearSetupData: () => void;
    clearTwoFactorAuthData: () => void;
    fetchQrCode: () => Promise<void>;
    fetchSetupKey: () => Promise<void>;
    fetchSetupData: () => Promise<void>;
    fetchRecoveryCodes: () => Promise<void>;
};

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null;

const isUnknownArray = (value: unknown): value is unknown[] =>
    Array.isArray(value);

const parseQrCodeSvg = (response: unknown): string => {
    if (!isRecord(response) || typeof response['svg'] !== 'string') {
        throw new Error('Malformed QR code response');
    }

    return response['svg'];
};

const parseSecretKey = (response: unknown): string => {
    if (!isRecord(response) || typeof response['secretKey'] !== 'string') {
        throw new Error('Malformed secret key response');
    }

    return response['secretKey'];
};

const parseRecoveryCodes = (response: unknown): string[] => {
    if (!isUnknownArray(response)) {
        throw new Error('Malformed recovery codes response');
    }

    const codes: string[] = [];

    for (const code of response) {
        if (typeof code !== 'string') {
            throw new Error('Malformed recovery codes response');
        }

        codes.push(code);
    }

    return codes;
};

type SubmitRequest = (options: UrlMethodPair) => Promise<unknown>;

type TwoFactorSetters = {
    setQrCodeSvg: (value: string | null) => void;
    setManualSetupKey: (value: string | null) => void;
    setRecoveryCodesList: (value: string[]) => void;
    setErrors: (updater: (previous: string[]) => string[]) => void;
};

const requestQrCode = async (
    submit: SubmitRequest,
    setters: Pick<TwoFactorSetters, 'setQrCodeSvg' | 'setErrors'>,
): Promise<void> => {
    try {
        const svg = parseQrCodeSvg(await submit(qrCode()));

        setters.setQrCodeSvg(svg);
    } catch {
        setters.setErrors((previous) => [
            ...previous,
            'Failed to fetch QR code',
        ]);
        setters.setQrCodeSvg(null);
    }
};

const requestSetupKey = async (
    submit: SubmitRequest,
    setters: Pick<TwoFactorSetters, 'setManualSetupKey' | 'setErrors'>,
): Promise<void> => {
    try {
        const key = parseSecretKey(await submit(secretKey()));

        setters.setManualSetupKey(key);
    } catch {
        setters.setErrors((previous) => [
            ...previous,
            'Failed to fetch a setup key',
        ]);
        setters.setManualSetupKey(null);
    }
};

const requestRecoveryCodes = async (
    submit: SubmitRequest,
    setters: Pick<TwoFactorSetters, 'setRecoveryCodesList' | 'setErrors'>,
): Promise<void> => {
    try {
        setters.setErrors(() => []);
        const codes = parseRecoveryCodes(await submit(recoveryCodes()));

        setters.setRecoveryCodesList(codes);
    } catch {
        setters.setErrors((previous) => [
            ...previous,
            'Failed to fetch recovery codes',
        ]);
        setters.setRecoveryCodesList([]);
    }
};

const useTwoFactorFetchers = (
    submit: SubmitRequest,
    setters: TwoFactorSetters,
) => {
    const { setQrCodeSvg, setManualSetupKey, setRecoveryCodesList, setErrors } =
        setters;

    const fetchQrCode = useCallback(
        (): Promise<void> => requestQrCode(submit, { setQrCodeSvg, setErrors }),
        [submit, setQrCodeSvg, setErrors],
    );

    const fetchSetupKey = useCallback(
        (): Promise<void> =>
            requestSetupKey(submit, { setManualSetupKey, setErrors }),
        [submit, setManualSetupKey, setErrors],
    );

    const fetchRecoveryCodes = useCallback(
        (): Promise<void> =>
            requestRecoveryCodes(submit, {
                setRecoveryCodesList,
                setErrors,
            }),
        [submit, setRecoveryCodesList, setErrors],
    );

    return { fetchQrCode, fetchSetupKey, fetchRecoveryCodes };
};

export const OTP_MAX_LENGTH = 6;

export const useTwoFactorAuth = (): UseTwoFactorAuthReturn => {
    const { submit } = useHttp();

    const [qrCodeSvg, setQrCodeSvg] = useState<string | null>(null);
    const [manualSetupKey, setManualSetupKey] = useState<string | null>(null);
    const [recoveryCodesList, setRecoveryCodesList] = useState<string[]>([]);
    const [errors, setErrors] = useState<string[]>([]);

    const hasSetupData = qrCodeSvg !== null && manualSetupKey !== null;

    const clearErrors = useCallback((): void => {
        setErrors([]);
    }, []);

    const clearSetupData = useCallback((): void => {
        setManualSetupKey(null);
        setQrCodeSvg(null);
        setErrors([]);
    }, []);

    const clearTwoFactorAuthData = useCallback((): void => {
        setManualSetupKey(null);
        setQrCodeSvg(null);
        setErrors([]);
        setRecoveryCodesList([]);
    }, []);

    const { fetchQrCode, fetchSetupKey, fetchRecoveryCodes } =
        useTwoFactorFetchers(submit, {
            setQrCodeSvg,
            setManualSetupKey,
            setRecoveryCodesList,
            setErrors,
        });

    const fetchSetupData = useCallback(async (): Promise<void> => {
        try {
            setErrors([]);
            await Promise.all([fetchQrCode(), fetchSetupKey()]);
        } catch {
            setQrCodeSvg(null);
            setManualSetupKey(null);
        }
    }, [fetchQrCode, fetchSetupKey]);

    return {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        hasSetupData,
        errors,
        clearErrors,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchQrCode,
        fetchSetupKey,
        fetchSetupData,
        fetchRecoveryCodes,
    };
};
