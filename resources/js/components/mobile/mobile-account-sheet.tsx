import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, ShieldCheck, UserRound } from 'lucide-react';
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
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { Auth } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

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
                    <Button
                        asChild
                        variant="ghost"
                        className="h-12 justify-start px-3 text-base"
                    >
                        <Link
                            href={editProfile()}
                            onClick={() => {
                                onOpenChange(false);
                            }}
                            data-test="mobile-account-profile"
                        >
                            <UserRound className="size-5" aria-hidden="true" />
                            Profil
                        </Link>
                    </Button>
                    <Button
                        asChild
                        variant="ghost"
                        className="h-12 justify-start px-3 text-base"
                    >
                        <Link
                            href={editSecurity()}
                            onClick={() => {
                                onOpenChange(false);
                            }}
                            data-test="mobile-account-security"
                        >
                            <ShieldCheck
                                className="size-5"
                                aria-hidden="true"
                            />
                            Keamanan
                        </Link>
                    </Button>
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
