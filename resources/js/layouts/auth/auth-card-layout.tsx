import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { BRAND_NAME } from '@/lib/brand';
import { home } from '@/routes';

export default function AuthCardLayout({
    children,
    title,
    description,
}: PropsWithChildren<{
    name?: string;
    title?: string;
    description?: string;
}>) {
    return (
        <main className="flex min-h-dvh flex-col items-center justify-center bg-muted px-4 pt-[calc(1.5rem+env(safe-area-inset-top))] pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:px-6 md:py-10">
            <div className="flex w-full max-w-md flex-col gap-5">
                <Link
                    href={home()}
                    className="self-center rounded-sm text-lg font-semibold tracking-tight text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    {BRAND_NAME}
                </Link>

                <Card className="gap-0 rounded-2xl py-0 shadow-sm sm:rounded-xl">
                    <CardHeader className="gap-2 px-5 pt-6 pb-0 text-center sm:px-10 sm:pt-8">
                        <h1 className="text-2xl leading-tight font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-[15px] leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                    </CardHeader>
                    <CardContent className="px-5 py-6 sm:px-10 sm:py-8">
                        {children}
                    </CardContent>
                </Card>
            </div>
        </main>
    );
}
