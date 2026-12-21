import type { ReactElement } from 'react';

type Props = {
    label: string;
    value: number;
    testId: string;
};

export function StatCard({ label, value, testId }: Props): ReactElement {
    return (
        <div className="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm">
            <dt className="text-sm break-words text-muted-foreground">
                {label}
            </dt>
            <dd
                className="mt-1 text-2xl font-semibold tracking-tight text-foreground"
                data-test={testId}
            >
                {String(value)}
            </dd>
        </div>
    );
}
