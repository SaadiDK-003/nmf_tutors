import { Link, router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';
import { lockBodyScroll } from '../lib/scrollLock';
import { buttonClass, secondaryButtonClass } from './ui';

/**
 * Guest signup chooser — Student vs Teacher registration.
 */
export default function SignupChoiceModal({
    open,
    onClose,
    studentHref = '/register/student',
    teacherHref = '/register/teacher',
}) {
    const closeButtonRef = useRef(null);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const unlockScroll = lockBodyScroll();
        const onKey = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', onKey);
        queueMicrotask(() => closeButtonRef.current?.focus());

        // Warm both registration pages while the guest reads the chooser.
        router.prefetch(studentHref, { method: 'get' }, { cacheFor: '1m' });
        router.prefetch(teacherHref, { method: 'get' }, { cacheFor: '1m' });

        return () => {
            unlockScroll();
            window.removeEventListener('keydown', onKey);
        };
    }, [open, onClose, studentHref, teacherHref]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div className="fixed inset-0 z-[310] flex items-center justify-center p-4 sm:p-6" role="presentation">
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]"
                aria-label="Close"
                onClick={onClose}
            />

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="signup-choice-title"
                aria-describedby="signup-choice-desc"
                className="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_32px_80px_-28px_rgba(15,23,42,0.55)]"
            >
                <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div className="min-w-0 pt-0.5">
                        <h2 id="signup-choice-title" className="font-display text-lg font-semibold tracking-tight text-slate-900">
                            Create an account
                        </h2>
                        <p id="signup-choice-desc" className="mt-1 text-sm leading-relaxed text-slate-600">
                            Choose how you want to join NMF Tutors.
                        </p>
                    </div>
                    <button
                        ref={closeButtonRef}
                        type="button"
                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close dialog"
                        onClick={onClose}
                    >
                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div className="grid gap-3 px-5 py-5">
                    <Link
                        href={studentHref}
                        prefetch
                        cacheFor="1m"
                        className={`${buttonClass} w-full justify-center py-3.5`}
                        onClick={onClose}
                    >
                        Student Registration
                    </Link>
                    <Link
                        href={teacherHref}
                        prefetch
                        cacheFor="1m"
                        className={`${secondaryButtonClass} w-full justify-center py-3.5`}
                        onClick={onClose}
                    >
                        Teacher Registration
                    </Link>
                </div>
            </div>
        </div>,
        document.body,
    );
}
