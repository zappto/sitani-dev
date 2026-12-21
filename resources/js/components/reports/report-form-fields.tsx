import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import type { ReportReasonOption } from '@/types';

type Props = {
    reasonOptions: ReportReasonOption[];
    errors: Record<string, string | undefined>;
};

function ReasonField({
    reasonOptions,
    error,
}: {
    reasonOptions: ReportReasonOption[];
    error: string | undefined;
}): ReactElement {
    const hint = 'Pilih alasan yang paling sesuai dengan masalah produk.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="reason">
                Alasan laporan
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="reason-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <select
                id="reason"
                name="reason"
                required
                defaultValue=""
                className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={
                    error ? 'reason-hint reason-error' : 'reason-hint'
                }
                data-test="report-reason"
            >
                <option value="" disabled>
                    Pilih alasan
                </option>
                {reasonOptions.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            <InputError id="reason-error" message={error} />
        </div>
    );
}

function DetailsField({ error }: { error: string | undefined }): ReactElement {
    const hint = 'Opsional, maksimal 500 karakter.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="details">Detail laporan</Label>
            <p id="details-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <textarea
                id="details"
                name="details"
                rows={5}
                maxLength={500}
                placeholder="Jelaskan ketidaksesuaian produk, harga, atau informasi lainnya."
                className="flex min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={
                    error ? 'details-hint details-error' : 'details-hint'
                }
                data-test="report-details"
            />
            <InputError id="details-error" message={error} />
        </div>
    );
}

export function ReportFormFields({
    reasonOptions,
    errors,
}: Props): ReactElement {
    return (
        <>
            <ReasonField
                reasonOptions={reasonOptions}
                error={errors['reason']}
            />
            <DetailsField error={errors['details']} />
        </>
    );
}
