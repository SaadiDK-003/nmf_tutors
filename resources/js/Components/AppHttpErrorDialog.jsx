import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { friendlyHttpError } from '../lib/friendlyHttpErrors';
import { lockBodyScroll } from '../lib/scrollLock';

/**
 * Replaces Inertia's raw HTML error dialog with a closable, plain-language panel.
 */
export default function AppHttpErrorDialog() {
    const [error, setError] = useState(null);

    useEffect(() => {
        const show = (payload) => {
            setError(payload);
        };

        const offHttp = router.on('httpException', (event) => {
            event.preventDefault();
            const response = event.detail?.response;
            const status = response?.status ?? null;
            show({
                ...friendlyHttpError(status, 'http'),
                status,
            });
        });

        const offNetwork = router.on('networkError', (event) => {
            event.preventDefault();
            show({
                ...friendlyHttpError(null, 'network'),
                status: null,
            });
        });

        const onKey = (event) => {
            if (event.key === 'Escape') {
                setError(null);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => {
            offHttp();
            offNetwork();
            window.removeEventListener('keydown', onKey);
        };
    }, []);

    useEffect(() => {
        if (!error) {
            return undefined;
        }

        return lockBodyScroll();
    }, [error]);

    if (!error || typeof document === 'undefined') {
        return null;
    }

    const close = () => setError(null);

    return createPortal(
        <div className="fixed inset-0 z-[300] flex items-end justify-center p-4 sm:items-center sm:p-6" role="presentation">
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]"
                aria-label="Dismiss error"
                onClick={close}
            />

            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="app-http-error-title"
                aria-describedby="app-http-error-message"
                className="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_32px_80px_-28px_rgba(15,23,42,0.55)]"
            >
                <div className="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <div className="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200/80">
                        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                        </svg>
                    </div>
                    <div className="min-w-0 flex-1 pt-0.5">
                        <h2 id="app-http-error-title" className="font-display text-lg font-semibold tracking-tight text-slate-900">
                            {error.title}
                        </h2>
                    </div>
                    <button
                        type="button"
                        onClick={close}
                        className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-50"
                        aria-label="Close"
                    >
                        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2.25" aria-hidden="true">
                            <path strokeLinecap="round" d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>

                <div className="space-y-3 px-5 py-4">
                    <p id="app-http-error-message" className="text-sm leading-relaxed text-slate-600">
                        {error.message}
                    </p>
                    {error.hint ? <p className="text-sm leading-relaxed text-slate-500">{error.hint}</p> : null}
                </div>

                <div className="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-5 py-3">
                    <button
                        type="button"
                        onClick={close}
                        className="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                    >
                        Got it
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
