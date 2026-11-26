import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { registerConfirmDialog } from '../lib/confirmDialog';
import { lockBodyScroll } from '../lib/scrollLock';
import { buttonClass, secondaryButtonClass } from './ui';

const tones = {
    danger: {
        iconWrap: 'bg-rose-50 text-rose-700 ring-rose-200/80',
        confirmClass: 'rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-[0_10px_24px_-12px_rgba(225,29,72,0.75)] transition hover:bg-rose-500 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40',
    },
    caution: {
        iconWrap: 'bg-amber-50 text-amber-700 ring-amber-200/80',
        confirmClass: buttonClass,
    },
    default: {
        iconWrap: 'bg-sky-50 text-sky-700 ring-sky-200/80',
        confirmClass: buttonClass,
    },
};

/**
 * Global confirm dialog host — use confirmDialog() from lib/confirmDialog.
 */
export default function AppConfirmDialog() {
    const [dialog, setDialog] = useState(null);
    const resolveRef = useRef(null);
    const confirmButtonRef = useRef(null);

    useEffect(() => {
        return registerConfirmDialog((options) => {
            return new Promise((resolve) => {
                resolveRef.current = resolve;
                setDialog({
                    title: options.title,
                    message: options.message || '',
                    confirmLabel: options.confirmLabel || 'Confirm',
                    cancelLabel: options.cancelLabel || 'Cancel',
                    tone: options.tone || 'default',
                });
            });
        });
    }, []);

    const finish = (confirmed) => {
        const resolve = resolveRef.current;
        resolveRef.current = null;
        setDialog(null);
        resolve?.(confirmed);
    };

    useEffect(() => {
        if (!dialog) {
            return undefined;
        }

        const unlockScroll = lockBodyScroll();
        const onKey = (event) => {
            if (event.key === 'Escape') {
                const resolve = resolveRef.current;
                resolveRef.current = null;
                setDialog(null);
                resolve?.(false);
            }
        };

        window.addEventListener('keydown', onKey);
        queueMicrotask(() => confirmButtonRef.current?.focus());

        return () => {
            unlockScroll();
            window.removeEventListener('keydown', onKey);
        };
    }, [dialog]);

    if (!dialog || typeof document === 'undefined') {
        return null;
    }

    const tone = tones[dialog.tone] ?? tones.default;

    return createPortal(
        <div className="fixed inset-0 z-[310] flex items-end justify-center p-4 sm:items-center sm:p-6" role="presentation">
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]"
                aria-label="Cancel"
                onClick={() => finish(false)}
            />

            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="app-confirm-title"
                aria-describedby={dialog.message ? 'app-confirm-message' : undefined}
                className="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_32px_80px_-28px_rgba(15,23,42,0.55)]"
            >
                <div className="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <div className={`mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full ring-1 ${tone.iconWrap}`}>
                        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                        </svg>
                    </div>
                    <div className="min-w-0 flex-1 pt-0.5">
                        <h2 id="app-confirm-title" className="font-display text-lg font-semibold tracking-tight text-slate-900">
                            {dialog.title}
                        </h2>
                    </div>
                </div>

                {dialog.message ? (
                    <div className="px-5 py-4">
                        <p id="app-confirm-message" className="text-sm leading-relaxed text-slate-600">
                            {dialog.message}
                        </p>
                    </div>
                ) : null}

                <div className="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/80 px-5 py-3 sm:flex-row sm:justify-end">
                    <button type="button" className={secondaryButtonClass} onClick={() => finish(false)}>
                        {dialog.cancelLabel}
                    </button>
                    <button
                        ref={confirmButtonRef}
                        type="button"
                        className={tone.confirmClass}
                        onClick={() => finish(true)}
                    >
                        {dialog.confirmLabel}
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
