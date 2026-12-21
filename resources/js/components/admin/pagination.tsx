import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';

type Props = {
    prevUrl: string | null;
    nextUrl: string | null;
    label: string;
};

export function AdminPagination({
    prevUrl,
    nextUrl,
    label,
}: Props): ReactElement | null {
    if (prevUrl === null && nextUrl === null) {
        return null;
    }

    const linkClass =
        'inline-flex min-h-11 items-center text-primary-strong underline underline-offset-4';

    return (
        <nav
            aria-label={label}
            className="flex items-center justify-between text-sm"
        >
            {prevUrl !== null ? (
                <Link href={prevUrl} className={linkClass}>
                    Sebelumnya
                </Link>
            ) : (
                <span />
            )}
            {nextUrl !== null ? (
                <Link href={nextUrl} className={linkClass}>
                    Berikutnya
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
