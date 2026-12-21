import type { ReactElement } from 'react';

type Props = {
    message: string;
    testId: string;
};

export function AdminEmptyState({ message, testId }: Props): ReactElement {
    return (
        <p
            className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
            data-test={testId}
        >
            {message}
        </p>
    );
}
