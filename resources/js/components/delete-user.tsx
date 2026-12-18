import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

function DeleteAccountForm() {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <Form
            {...ProfileController.destroy.form()}
            options={{
                preserveScroll: true,
            }}
            onError={() => passwordInput.current?.focus()}
            resetOnSuccess
            className="space-y-6"
        >
            {({ resetAndClearErrors, processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="password" className="sr-only">
                            Password
                        </Label>

                        <PasswordInput
                            id="password"
                            name="password"
                            ref={passwordInput}
                            placeholder="Password"
                            autoComplete="current-password"
                            className="h-12 text-base"
                        />

                        <InputError message={errors['password']} />
                    </div>

                    <DialogFooter className="gap-2 sm:flex-row">
                        <DialogClose asChild>
                            <Button
                                variant="secondary"
                                className="h-12 w-full sm:w-auto"
                                onClick={() => {
                                    resetAndClearErrors();
                                }}
                            >
                                Cancel
                            </Button>
                        </DialogClose>

                        <Button
                            variant="destructive"
                            disabled={processing}
                            asChild
                            className="h-12 w-full sm:w-auto"
                        >
                            <button
                                type="submit"
                                data-test="confirm-delete-user-button"
                            >
                                Delete account
                            </button>
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

function DeleteAccountDialog() {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    variant="destructive"
                    data-test="delete-user-button"
                    className="h-12 w-full sm:w-auto"
                >
                    Delete account
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    Are you sure you want to delete your account?
                </DialogTitle>
                <DialogDescription>
                    Once your account is deleted, all of its resources and data
                    will also be permanently deleted. Please enter your password
                    to confirm you would like to permanently delete your
                    account.
                </DialogDescription>

                <DeleteAccountForm />
            </DialogContent>
        </Dialog>
    );
}

export default function DeleteUser() {
    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Delete account"
                description="Delete your account and all of its resources"
            />
            <div className="space-y-4 rounded-lg border border-red-200 bg-red-50 p-4">
                <div className="relative space-y-0.5 text-red-700">
                    <p className="font-medium">Warning</p>
                    <p className="text-sm">
                        Please proceed with caution, this cannot be undone.
                    </p>
                </div>

                <DeleteAccountDialog />
            </div>
        </div>
    );
}
