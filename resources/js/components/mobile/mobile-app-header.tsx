import type { ReactElement } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { BRAND_NAME } from '@/lib/brand';
import { dashboard, home, login } from '@/routes';
import type { Auth } from '@/types';

type Props = {
    title: string;
    onOpenAccount: () => void;
};

export function MobileAppHeader({ title, onOpenAccount }: Props): ReactElement {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();

    return (
        <header
            data-test="mobile-topbar"
            className="sticky top-0 z-30 flex min-h-14 items-center justify-between gap-3 border-b border-border bg-background px-4 pt-[env(safe-area-inset-top)] lg:hidden"
        >
            <div className="flex min-w-0 items-center gap-2">
                <Link
                    href={auth.user ? dashboard() : home()}
                    className="shrink-0 rounded-sm text-base font-semibold tracking-tight text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    {BRAND_NAME}
                </Link>
                {title ? (
                    <span className="truncate text-sm text-muted-foreground">
                        / {title}
                    </span>
                ) : null}
            </div>

            {auth.user ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onOpenAccount}
                    data-test="sidebar-menu-button"
                    aria-label="Buka menu akun"
                    className="h-11 w-11 shrink-0 rounded-full p-1"
                >
                    <Avatar className="size-8 overflow-hidden rounded-full">
                        <AvatarImage src={auth.user.avatar} alt="" />
                        <AvatarFallback className="bg-muted text-xs font-medium text-foreground">
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                </Button>
            ) : (
                <Button
                    asChild
                    variant="outline"
                    className="h-11 shrink-0 font-semibold"
                >
                    <Link href={login()}>Masuk</Link>
                </Button>
            )}
        </header>
    );
}
