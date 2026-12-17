import { Head, usePage } from '@inertiajs/react';
import WelcomeGettingStarted from '@/features/welcome/welcome-hero';
import WelcomeIllustration from '@/features/welcome/welcome-illustration';
import WelcomeNav from '@/features/welcome/welcome-nav';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Welcome" />
            <div className="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a]">
                <WelcomeNav user={auth.user} />
                <div className="flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0">
                    <main className="flex w-full max-w-[335px] flex-col-reverse lg:max-w-4xl lg:flex-row">
                        <WelcomeGettingStarted />
                        <WelcomeIllustration />
                    </main>
                </div>
                <div className="hidden h-14.5 lg:block"></div>
            </div>
        </>
    );
}
