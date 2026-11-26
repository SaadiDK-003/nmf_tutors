import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const VARIANTS = {
    success: {
        panel: 'border-emerald-200/80 bg-emerald-50/95 text-emerald-900',
        badge: 'bg-emerald-600 text-white',
        mark: '✓',
    },
    error: {
        panel: 'border-rose-200/80 bg-rose-50/95 text-rose-900',
        badge: 'bg-rose-600 text-white',
        mark: '!',
    },
    warning: {
        panel: 'border-amber-200/80 bg-amber-50/95 text-amber-950',
        badge: 'bg-amber-500 text-white',
        mark: '!',
    },
};

function resolveFlash(flash) {
    if (!flash) {
        return null;
    }

    if (flash.error) {
        return { type: 'error', message: flash.error };
    }

    if (flash.warning) {
        return { type: 'warning', message: flash.warning };
    }

    if (flash.success) {
        return { type: 'success', message: flash.success };
    }

    if (flash.status) {
        return { type: 'success', message: flash.status };
    }

    return null;
}

export default function FlashToast() {
    const { flash } = usePage().props;
    const next = resolveFlash(flash);
    const [toast, setToast] = useState(null);
    const [visitTick, setVisitTick] = useState(0);

    useEffect(() => {
        return router.on('success', () => {
            setVisitTick((tick) => tick + 1);
        });
    }, []);

    useEffect(() => {
        if (!next?.message) {
            return undefined;
        }

        setToast({ ...next, shownAt: Date.now() });

        if (next.type !== 'success') {
            return undefined;
        }

        const timer = window.setTimeout(() => {
            setToast((current) => (current?.message === next.message ? null : current));
        }, 4000);

        return () => window.clearTimeout(timer);
    }, [visitTick, next?.type, next?.message]);

    if (!toast?.message) {
        return null;
    }

    const variant = VARIANTS[toast.type] ?? VARIANTS.success;

    return (
        <div
            className="pointer-events-none fixed inset-x-0 top-3 z-[80] flex justify-center px-4 sm:top-4 sm:justify-end sm:px-6"
            role="status"
            aria-live="polite"
        >
            <div
                className={`pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm font-medium shadow-lg backdrop-blur-sm ${variant.panel}`}
            >
                <span
                    className={`mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs ${variant.badge}`}
                >
                    {variant.mark}
                </span>
                <span className="min-w-0 flex-1 pt-0.5 leading-snug">{toast.message}</span>
                <button
                    type="button"
                    onClick={() => setToast(null)}
                    className="ml-1 shrink-0 rounded-lg px-1.5 py-0.5 text-base leading-none opacity-60 transition hover:bg-black/5 hover:opacity-100"
                    aria-label="Dismiss notification"
                >
                    ×
                </button>
            </div>
        </div>
    );
}
