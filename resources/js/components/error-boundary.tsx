import { Component } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

type ErrorBoundaryProps = {
    children: ReactNode;
    resetKey?: string;
};

type ErrorBoundaryState = {
    hasError: boolean;
};

export class ErrorBoundary extends Component<
    ErrorBoundaryProps,
    ErrorBoundaryState
> {
    override state: ErrorBoundaryState = { hasError: false };

    static getDerivedStateFromError(): ErrorBoundaryState {
        return { hasError: true };
    }

    override componentDidUpdate(prevProps: ErrorBoundaryProps): void {
        if (prevProps.resetKey !== this.props.resetKey && this.state.hasError) {
            this.setState({ hasError: false });
        }
    }

    private handleRetry = (): void => {
        this.setState({ hasError: false });
    };

    override render(): ReactNode {
        if (this.state.hasError) {
            return (
                <main
                    data-test="error-boundary"
                    className="flex min-h-dvh flex-col items-center justify-center gap-4 bg-background px-4 py-8 text-center text-foreground"
                >
                    <div className="max-w-sm space-y-2">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Terjadi kesalahan
                        </h1>
                        <p className="text-sm leading-relaxed text-muted-foreground">
                            Halaman tidak dapat ditampilkan. Silakan coba lagi.
                        </p>
                    </div>
                    <Button
                        type="button"
                        className="h-12 px-5 text-[15px] font-semibold"
                        onClick={this.handleRetry}
                    >
                        Coba lagi
                    </Button>
                </main>
            );
        }

        return this.props.children;
    }
}
