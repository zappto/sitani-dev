import Logo13 from '@/features/welcome/welcome-13-logo';
import LaravelLogo from '@/features/welcome/welcome-laravel-logo';

export default function WelcomeIllustration() {
    return (
        <div className="relative -mb-px aspect-[335/364] w-full shrink-0 overflow-hidden rounded-t-lg bg-[#fff2f2] lg:mb-0 lg:-ml-px lg:aspect-auto lg:w-[438px] lg:rounded-t-none lg:rounded-r-lg dark:bg-[#1D0002]">
            {/* Laravel Logo */}
            <LaravelLogo />
            {/* 13 */}
            <Logo13 />
            <div className="absolute inset-0 rounded-t-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:rounded-t-none lg:rounded-r-lg dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"></div>
        </div>
    );
}
