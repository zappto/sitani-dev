import type { ReactNode } from 'react';

export function AdminPageShell({ children }: { children: ReactNode }) {
    return (
        <div className="px-4 py-5 sm:px-6 sm:py-6">
            <div className="mx-auto max-w-5xl min-w-0 space-y-5 sm:space-y-6">
                {children}
            </div>
        </div>
    );
}
