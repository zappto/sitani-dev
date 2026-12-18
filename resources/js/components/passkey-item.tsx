import { KeyRound, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import type { Passkey } from '@/types/auth';

type Props = {
    passkey: Passkey;
    onDelete: (id: string, onError: () => void) => void;
};

function PasskeyDetails({ passkey }: { passkey: Passkey }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-muted">
                <KeyRound className="h-5 w-5 text-muted-foreground" />
            </div>
            <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <p className="font-medium tracking-tight break-words">
                        {passkey.name}
                    </p>
                    {passkey.authenticator && (
                        <span className="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase ring-1 ring-border ring-inset">
                            {passkey.authenticator}
                        </span>
                    )}
                </div>
                <p className="text-sm text-muted-foreground">
                    Added {passkey.created_at_diff}
                    {passkey.last_used_at_diff && (
                        <>
                            <span className="mx-1 text-muted-foreground/50">
                                /
                            </span>
                            Last used {passkey.last_used_at_diff}
                        </>
                    )}
                </p>
            </div>
        </div>
    );
}

export default function PasskeyItem({ passkey, onDelete }: Props) {
    const [isDeleting, setIsDeleting] = useState(false);
    const [open, setOpen] = useState(false);

    const handleDelete = () => {
        setIsDeleting(true);
        onDelete(passkey.id, () => {
            setIsDeleting(false);
        });
    };

    return (
        <div className="flex items-center justify-between gap-3 border-b p-4 last:border-b-0">
            <PasskeyDetails passkey={passkey} />

            <Sheet open={open} onOpenChange={setOpen}>
                <SheetTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-11 shrink-0 text-destructive hover:bg-destructive/10 hover:text-destructive"
                        aria-label={`Remove passkey ${passkey.name}`}
                    >
                        <Trash2 className="h-4 w-4" aria-hidden="true" />
                    </Button>
                </SheetTrigger>
                <SheetContent
                    side="bottom"
                    className="max-h-[85dvh] w-full max-w-none gap-3 overflow-y-auto rounded-t-2xl border-x-0 border-b-0 p-0 pb-[max(1rem,env(safe-area-inset-bottom,0px))] data-[state=closed]:duration-200 data-[state=open]:duration-200"
                >
                    <div
                        aria-hidden="true"
                        className="mx-auto mt-3 h-1.5 w-10 shrink-0 rounded-full bg-border"
                    />
                    <SheetHeader className="px-4 pt-0 text-left">
                        <SheetTitle>Remove passkey</SheetTitle>
                        <SheetDescription>
                            Are you sure you want to remove the "{passkey.name}"
                            passkey? You will no longer be able to use it to
                            sign in.
                        </SheetDescription>
                    </SheetHeader>
                    <SheetFooter className="gap-2 px-4 pb-4 sm:flex-row">
                        <Button
                            type="button"
                            variant="secondary"
                            className="h-12 w-full text-base font-semibold sm:h-11 sm:flex-1 sm:text-sm"
                            onClick={() => {
                                setOpen(false);
                            }}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            className="h-12 w-full text-base font-semibold sm:h-11 sm:flex-1 sm:text-sm"
                            onClick={handleDelete}
                            disabled={isDeleting}
                        >
                            {isDeleting ? 'Removing...' : 'Remove passkey'}
                        </Button>
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </div>
    );
}
