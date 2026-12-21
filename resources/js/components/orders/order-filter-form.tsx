import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { OrderFilters, OrderStatusOption } from '@/types';

type Props = {
    status: OrderFilters['status'];
    options: OrderStatusOption[];
    actionUrl: string;
    resetUrl: string;
};

export function OrderFilterForm({
    status,
    options,
    actionUrl,
    resetUrl,
}: Props): ReactElement {
    return (
        <search aria-label="Filter pesanan">
            <form
                method="get"
                action={actionUrl}
                className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end sm:p-5"
                data-test="order-filter-form"
            >
                <div className="grid min-w-0 flex-1 gap-2">
                    <Label htmlFor="status">Filter status pesanan</Label>
                    <select
                        id="status"
                        name="status"
                        defaultValue={status ?? ''}
                        className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:h-11"
                        data-test="order-filter-status"
                    >
                        <option value="">Semua status</option>
                        {options.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <Button
                        type="submit"
                        variant="outline"
                        className="h-12 w-full font-semibold sm:h-11 sm:w-auto"
                        data-test="order-filter-submit"
                    >
                        Terapkan
                    </Button>
                    {status !== null && (
                        <Button
                            variant="ghost"
                            asChild
                            className="h-12 w-full sm:h-11 sm:w-auto"
                        >
                            <Link
                                href={resetUrl}
                                data-test="order-filter-reset"
                            >
                                Reset filter
                            </Link>
                        </Button>
                    )}
                </div>
            </form>
        </search>
    );
}
