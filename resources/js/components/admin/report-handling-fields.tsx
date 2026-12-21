import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type Props = {
    errors: Record<string, string | undefined>;
};

function HandlingStatusField({
    error,
}: {
    error: string | undefined;
}): ReactElement {
    return (
        <div className="grid gap-2">
            <Label htmlFor="admin-report-status-select">
                Status penanganan
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <select
                id="admin-report-status-select"
                name="status"
                defaultValue="resolved"
                required
                className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={
                    error ? 'admin-report-status-error' : undefined
                }
                data-test="admin-report-status-select"
            >
                <option value="resolved">Selesai</option>
                <option value="dismissed">Ditolak</option>
            </select>
            <InputError id="admin-report-status-error" message={error} />
        </div>
    );
}

function HandlingNoteField({
    error,
}: {
    error: string | undefined;
}): ReactElement {
    return (
        <div className="grid gap-2">
            <Label htmlFor="admin-report-note">
                Catatan penanganan (opsional)
            </Label>
            <textarea
                id="admin-report-note"
                name="admin_note"
                rows={4}
                maxLength={500}
                placeholder="Tuliskan tindakan atau alasan keputusan."
                className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={
                    error
                        ? 'admin-report-note-hint admin-report-note-error'
                        : 'admin-report-note-hint'
                }
                data-test="admin-report-note"
            />
            <p
                id="admin-report-note-hint"
                className="text-sm text-muted-foreground"
            >
                Maksimal 500 karakter. Catatan akan tersimpan bersama status
                laporan.
            </p>
            <InputError id="admin-report-note-error" message={error} />
        </div>
    );
}

export function ReportHandlingFields({ errors }: Props): ReactElement {
    return (
        <>
            <HandlingStatusField error={errors['status']} />
            <HandlingNoteField error={errors['admin_note']} />
        </>
    );
}
