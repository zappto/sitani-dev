import type { ReactElement } from 'react';
import { ScanLine } from 'lucide-react';
import { Spinner } from '@/components/ui/spinner';

export function GridScanIcon(): ReactElement {
    return (
        <div className="mb-3 rounded-full border border-border bg-card p-0.5 shadow-sm">
            <div className="relative overflow-hidden rounded-full border border-border bg-muted p-2.5">
                <div className="absolute inset-0 grid grid-cols-5 opacity-50">
                    {Array.from({ length: 5 }, (_, i) => (
                        <div
                            key={`col-${String(i + 1)}`}
                            className="border-r border-border last:border-r-0"
                        />
                    ))}
                </div>
                <div className="absolute inset-0 grid grid-rows-5 opacity-50">
                    {Array.from({ length: 5 }, (_, i) => (
                        <div
                            key={`row-${String(i + 1)}`}
                            className="border-b border-border last:border-b-0"
                        />
                    ))}
                </div>
                <ScanLine className="relative z-20 size-6 text-foreground" />
            </div>
        </div>
    );
}

export function QrCodePreview({
    qrCodeSvg,
    isDark,
}: {
    qrCodeSvg: string | null;
    isDark: boolean;
}): ReactElement {
    return (
        <div className="mx-auto flex max-w-md overflow-hidden">
            <div className="mx-auto aspect-square w-64 rounded-lg border border-border">
                <div className="z-10 flex h-full w-full items-center justify-center p-5">
                    {qrCodeSvg ? (
                        <img
                            src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(qrCodeSvg)}`}
                            alt="QR code for authenticator app"
                            width={256}
                            height={256}
                            className="aspect-square w-full rounded-lg bg-white object-contain p-2"
                            style={{
                                filter: isDark
                                    ? 'invert(1) brightness(1.5)'
                                    : undefined,
                            }}
                        />
                    ) : (
                        <Spinner />
                    )}
                </div>
            </div>
        </div>
    );
}
