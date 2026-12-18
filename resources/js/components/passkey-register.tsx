import { usePasskeyRegister } from '@laravel/passkeys/react';
import type { SyntheticEvent } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    onSuccess: () => void;
};

function detectDefaultName() {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' on ') || '';
}

type PasskeyFormProps = {
    name: string;
    error: string | null;
    isLoading: boolean;
    onNameChange: (name: string) => void;
    onSubmit: (e: SyntheticEvent<HTMLFormElement>) => void;
    onCancel: () => void;
};

function PasskeyForm({
    name,
    error,
    isLoading,
    onNameChange,
    onSubmit,
    onCancel,
}: PasskeyFormProps) {
    return (
        <form
            onSubmit={onSubmit}
            className="space-y-4 rounded-xl border border-border bg-muted/50 p-4"
        >
            <div className="grid gap-2">
                <Label htmlFor="passkey-name">Passkey name</Label>
                <Input
                    id="passkey-name"
                    type="text"
                    value={name}
                    onChange={(e) => {
                        onNameChange(e.target.value);
                    }}
                    placeholder="e.g., MacBook Pro, iPhone"
                    className="mt-1 block w-full border-foreground/20"
                    autoFocus
                />
                <p className="text-xs text-muted-foreground">
                    A name helps you identify this passkey later.
                </p>
            </div>

            {error && <InputError message={error} />}

            <div className="flex gap-2">
                <Button
                    type="submit"
                    className="h-11"
                    disabled={isLoading || !name.trim()}
                >
                    {isLoading ? 'Registering...' : 'Register passkey'}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    className="h-11"
                    onClick={onCancel}
                >
                    Cancel
                </Button>
            </div>
        </form>
    );
}

export default function PasskeyRegistration({ onSuccess }: Props) {
    const [name, setName] = useState(detectDefaultName);
    const [showForm, setShowForm] = useState(false);
    const { register, isLoading, error, isSupported } = usePasskeyRegister({
        onSuccess: () => {
            setName('');
            setShowForm(false);
            onSuccess();
        },
    });

    const handleSubmit = (e: SyntheticEvent<HTMLFormElement>) => {
        e.preventDefault();

        if (!name.trim()) {
            return;
        }

        void register(name);
    };

    const handleCancel = () => {
        setShowForm(false);
        setName('');
    };

    if (!isSupported) {
        return (
            <div className="text-sm text-muted-foreground">
                Passkeys are not supported in this browser.
            </div>
        );
    }

    if (!showForm) {
        return (
            <Button
                variant="outline"
                className="h-11 w-full sm:w-auto"
                onClick={() => {
                    setShowForm(true);
                }}
            >
                Add passkey
            </Button>
        );
    }

    return (
        <PasskeyForm
            name={name}
            error={error}
            isLoading={isLoading}
            onNameChange={setName}
            onSubmit={handleSubmit}
            onCancel={handleCancel}
        />
    );
}
