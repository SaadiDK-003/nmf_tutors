import { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { lockBodyScroll } from '../lib/scrollLock';

/**
 * Text-only “read more” sheet for founders and teachers.
 * Sizes to content on mobile (bottom sheet) — no empty full-screen white space.
 *
 * @param {{
 *   open: boolean,
 *   onClose: () => void,
 *   name: string,
 *   sections: Array<{ label: string, body: string }>,
 * }} props
 */
export default function TeamMemberDialog({ open, onClose, name, sections = [] }) {
    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const onKey = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        const unlockScroll = lockBodyScroll();
        window.addEventListener('keydown', onKey);

        return () => {
            unlockScroll();
            window.removeEventListener('keydown', onKey);
        };
    }, [open, onClose]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    const visibleSections = sections.filter((section) => section.body?.trim());

    return createPortal(
        <div
            className="fixed inset-0 z-[220] flex items-end justify-center overscroll-none sm:items-center sm:p-6"
            role="presentation"
        >
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/60 backdrop-blur-[2px]"
                aria-label="Close"
                onClick={onClose}
            />

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="team-member-dialog-title"
                className="relative z-10 flex h-auto w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-slate-200 bg-white shadow-md max-h-[min(92dvh,calc(100dvh-env(safe-area-inset-top,0px)-0.75rem))] sm:rounded-3xl"
            >
                <div className="mx-auto mt-2.5 h-1 w-10 shrink-0 rounded-full bg-slate-200 sm:hidden" aria-hidden="true" />

                <div className="flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-4 pb-3 pt-2 sm:px-5 sm:py-4">
                    <div className="min-w-0 flex-1 pr-2">
                        <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-sky-700 sm:text-xs">
                            Read more
                        </p>
                        <h3
                            id="team-member-dialog-title"
                            className="mt-1 truncate font-display text-lg font-semibold tracking-tight text-slate-900 sm:text-xl"
                        >
                            {name}
                        </h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 active:bg-slate-100"
                        aria-label="Close"
                    >
                        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2.25" aria-hidden="true">
                            <path strokeLinecap="round" d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>

                <div
                    data-scroll-lock-scrollable
                    className="min-h-0 overflow-y-auto overscroll-contain px-4 pb-5 pt-4 sm:px-5 sm:pb-6 sm:pt-5"
                    style={{ paddingBottom: 'max(1.25rem, env(safe-area-inset-bottom, 0px))' }}
                >
                    {visibleSections.length === 0 ? (
                        <p className="text-sm text-slate-500">No extra details available yet.</p>
                    ) : (
                        <div className="space-y-4">
                            {visibleSections.map((section) => (
                                <div key={section.label}>
                                    <h4 className="text-xs font-semibold uppercase tracking-[0.12em] text-slate-400">
                                        {section.label}
                                    </h4>
                                    <p className="mt-1.5 text-sm leading-relaxed text-slate-700 whitespace-pre-line">
                                        {section.body}
                                    </p>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </div>,
        document.body,
    );
}
