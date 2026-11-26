import { router } from '@inertiajs/react';
import { Component } from 'react';

export default class AppErrorBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { hasError: false, errorMessage: null };
        this.unsubscribe = null;
    }

    static getDerivedStateFromError(error) {
        return {
            hasError: true,
            errorMessage: error?.message || 'Something went wrong while rendering this view.',
        };
    }

    componentDidMount() {
        this.unsubscribe = router.on('navigate', () => {
            if (this.state.hasError) {
                this.setState({ hasError: false, errorMessage: null });
            }
        });
    }

    componentWillUnmount() {
        this.unsubscribe?.();
    }

    componentDidCatch(error, info) {
        if (typeof console !== 'undefined') {
            console.error('NMF UI error boundary:', error, info);
        }
    }

    handleReload = () => {
        window.location.reload();
    };

    handleHome = () => {
        window.location.href = '/';
    };

    render() {
        if (!this.state.hasError) {
            return this.props.children;
        }

        return (
            <div className="flex min-h-[50vh] items-center justify-center bg-[#f3f6fb] px-4 py-16">
                <div className="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-[0_24px_60px_-36px_rgba(15,23,42,0.35)]">
                    <h1 className="font-display text-2xl font-semibold tracking-tight text-slate-900">
                        Something went wrong
                    </h1>
                    <p className="mt-3 text-sm leading-relaxed text-slate-600">
                        This screen hit an unexpected error. Reloading usually fixes it — your work on other pages is
                        still safe.
                    </p>
                    <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <button
                            type="button"
                            onClick={this.handleReload}
                            className="rounded-xl bg-cyan-400 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300"
                        >
                            Reload page
                        </button>
                        <button
                            type="button"
                            onClick={this.handleHome}
                            className="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            Go home
                        </button>
                    </div>
                </div>
            </div>
        );
    }
}
