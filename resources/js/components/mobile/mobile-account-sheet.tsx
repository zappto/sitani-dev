import { Link, router, usePage } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { LogOut, ShieldCheck, Tags, UserRound } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { UserInfo } from '@/components/user-info';
import { logout } from '@/routes';
import { index as adminCategories } from '@/routes/admin/categories';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { Auth } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type AccountLinkProps = {
    href: NonNullable<ComponentProps<typeof Link>['href']>;
    testId: string;
    onNavigate: () => void;
    children: ReactNode;
};

function AccountLink({ href, testId, onNavigate, children }: AccountLinkProps) {
    return (
        <Button
            asChild
            variant="ghost"
            className="h-12 justify-start px-3 text-base"
        >
            <Link href={href} onClick={onNavigate} data-test={testId}>
                {children}
            </Link>
        </Button>
    );
}

export function MobileAccountSheet({ open, onOpenChange }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;

    if (!auth.user) {
        return null;
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                data-test="account-sheet"
                className="gap-0 rounded-t-2xl px-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
            >
                <div
                    aria-hidden="true"
                    className="mx-auto mt-2 h-1.5 w-10 rounded-full bg-border"
                />

                <SheetHeader className="px-5 pt-3 pb-4 text-left">
                    <SheetTitle className="sr-only">Menu akun</SheetTitle>
                    <SheetDescription className="sr-only">
                        Navigasi profil, keamanan, dan keluar akun
                    </SheetDescription>
                    <div className="flex items-center gap-3">
                        <UserInfo user={auth.user} showEmail />
                    </div>
                </SheetHeader>

                <Separator />

                <nav aria-label="Menu akun" className="grid gap-1 p-3">
                    <AccountLink
                        href={editProfile()}
                        testId="mobile-account-profile"
                        onNavigate={() => {
                            onOpenChange(false);
                        }}
                    >
                        <UserRound className="size-5" aria-hidden="true" />
                        Profil
                    </AccountLink>
                    <AccountLink
                        href={editSecurity()}
                        testId="mobile-account-security"
                        onNavigate={() => {
                            onOpenChange(false);
                        }}
                    >
                        <ShieldCheck className="size-5" aria-hidden="true" />
                        Keamanan
                    </AccountLink>
                    {auth.isAdmin && (
                        <AccountLink
                            href={adminCategories()}
                            testId="mobile-account-categories"
                            onNavigate={() => {
                                onOpenChange(false);
                            }}
                        >
                            <Tags className="size-5" aria-hidden="true" />
                            Kategori
                        </AccountLink>
                    )}
                </nav>

                <Separator />

                <div className="p-3">
                    <Button
                        type="button"
                        variant="ghost"
                        className="h-12 w-full justify-start px-3 text-base text-destructive hover:text-destructive"
                        data-test="logout-button"
                        onClick={() => {
                            onOpenChange(false);
                            router.flushAll();
                            router.post(logout.url());
                        }}
                    >
                        <LogOut className="size-5" aria-hidden="true" />
                        Keluar
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}
