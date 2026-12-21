import type { ReactElement } from 'react';
import { Badge } from '@/components/ui/badge';

export type StatusTone = 'positive' | 'negative' | 'neutral' | 'muted';

const toneVariant: Record<
    StatusTone,
    'default' | 'destructive' | 'secondary' | 'outline'
> = {
    positive: 'default',
    negative: 'destructive',
    neutral: 'secondary',
    muted: 'outline',
};

type Props = {
    tone: StatusTone;
    label: string;
    testId: string;
};

export function StatusBadge({ tone, label, testId }: Props): ReactElement {
    return (
        <Badge variant={toneVariant[tone]} data-test={testId}>
            {label}
        </Badge>
    );
}
