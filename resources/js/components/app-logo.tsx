import { BRAND_NAME } from '@/lib/brand';

export default function AppLogo() {
    return (
        <div className="ml-1 grid flex-1 text-left text-sm">
            <span className="mb-0.5 truncate leading-tight font-semibold">
                {BRAND_NAME}
            </span>
        </div>
    );
}
