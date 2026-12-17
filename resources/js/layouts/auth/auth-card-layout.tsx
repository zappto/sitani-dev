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
        <main className="flex min-h-svh flex-col items-center justify-center bg-muted px-4 py-8 sm:px-6 md:py-10">
            <div className="flex w-full max-w-md flex-col gap-5">
                <Link
                    href={home()}
                    className="self-center rounded-sm text-lg font-semibold tracking-tight text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    {BRAND_NAME}
                </Link>

                <Card className="gap-0 rounded-xl py-0 shadow-sm">
                    <CardHeader className="gap-2 px-6 pt-7 pb-0 text-center sm:px-10 sm:pt-8">
                        <h1 className="text-2xl leading-tight font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-[15px] leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                    </CardHeader>
                    <CardContent className="px-6 py-7 sm:px-10 sm:py-8">
                        {children}
                    </CardContent>
                </Card>
            </div>
        </main>
    );
}
