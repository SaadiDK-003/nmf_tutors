import { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { lockBodyScroll } from '../../lib/scrollLock';
import { buttonClass, secondaryButtonClass } from '../ui';

const PAD = 8;

function visibleTourTarget(selector) {
    if (!selector || typeof document === 'undefined') {
        return null;
    }

    const nodes = document.querySelectorAll(`[data-tour="${selector}"]`);
    for (const node of nodes) {
        const rect = node.getBoundingClientRect();
        if (rect.width >= 2 && rect.height >= 2) {
            return node;
        }
    }

    return null;
}

function measureTarget(selector) {
    let el = visibleTourTarget(selector);
    if (!el) {
        return null;
    }

    // Tip #1 "Your menu" should frame the full sidebar rail, not the inner nav
    // (nav can measure narrower than the w-64 / rem-scaled aside).
    let padX = PAD;
    let padY = PAD;
    if (selector === 'sidebar-nav') {
        el = el.closest('aside') || el;
        // Match the rail width exactly (e.g. ~271px under rem scaling).
        padX = 0;
    }

    const rect = el.getBoundingClientRect();
    if (rect.width < 2 && rect.height < 2) {
        return null;
    }

    // Clamp each edge so left-edge targets keep true width when pad would
    // otherwise go off-screen.
    const top = Math.max(0, rect.top - padY);
    const left = Math.max(0, rect.left - padX);
    const right = Math.min(window.innerWidth, rect.right + padX);
    const bottom = Math.min(window.innerHeight, rect.bottom + padY);

    return {
        top,
        left,
        width: Math.max(0, right - left),
        height: Math.max(0, bottom - top),
        bottom: rect.bottom,
        midY: rect.top + rect.height / 2,
    };
}

function cardPosition(hole) {
    const cardWidth = Math.min(360, window.innerWidth - 32);
    const preferBelow = !hole || hole.bottom < window.innerHeight * 0.55;
    const top = hole
        ? preferBelow
            ? Math.min(window.innerHeight - 220, hole.top + hole.height + 16)
            : Math.max(16, hole.top - 200)
        : Math.max(16, window.innerHeight / 2 - 100);
    const left = hole
        ? Math.min(Math.max(16, hole.left), window.innerWidth - cardWidth - 16)
        : Math.max(16, (window.innerWidth - cardWidth) / 2);

    return { top, left, width: cardWidth };
}

/**
 * Bring a tour target into view. Body scroll-lock (position:fixed) blocks
 * scrollIntoView, so unlock first, scroll, then re-lock at the new offset.
 */
function focusTourTarget(selector, unlockRef) {
    const el = visibleTourTarget(selector);
    if (!el) {
        return;
    }

    if (unlockRef.current) {
        unlockRef.current();
        unlockRef.current = null;
    }

    el.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' });
    unlockRef.current = lockBodyScroll();
}

export default function PortalTourOverlay({ steps, stepIndex, onBack, onNext, onSkip, onFinish }) {
    const step = steps[stepIndex] ?? null;
    const isLast = stepIndex >= steps.length - 1;
    const [hole, setHole] = useState(null);
    const unlockRef = useRef(null);

    useEffect(() => {
        return () => {
            if (unlockRef.current) {
                unlockRef.current();
                unlockRef.current = null;
            }
        };
    }, []);

    useLayoutEffect(() => {
        if (!step) {
            return undefined;
        }

        focusTourTarget(step.target, unlockRef);

        const update = () => setHole(measureTarget(step.target));
        update();
        requestAnimationFrame(update);

        window.addEventListener('resize', update);
        window.addEventListener('scroll', update, true);

        return () => {
            window.removeEventListener('resize', update);
            window.removeEventListener('scroll', update, true);
        };
    }, [step, stepIndex]);

    useEffect(() => {
        const onKey = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onSkip();
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [onSkip]);

    const card = useMemo(() => cardPosition(hole), [hole]);

    if (!step || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div className="fixed inset-0 z-[90]" role="dialog" aria-modal="true" aria-labelledby="portal-tour-title">
            <div className="absolute inset-0 bg-slate-950/55" onClick={onSkip} aria-hidden="true" />
            {hole ? (
                <div
                    className="pointer-events-none absolute rounded-2xl ring-2 ring-sky-300/90 ring-offset-2 ring-offset-transparent shadow-[0_0_0_9999px_rgba(2,6,23,0.55)]"
                    style={{
                        top: hole.top,
                        left: hole.left,
                        width: hole.width,
                        height: hole.height,
                    }}
                    aria-hidden="true"
                />
            ) : null}

            <div
                className="absolute z-[91] rounded-2xl border border-slate-200/90 bg-white p-4 shadow-[0_24px_60px_-28px_rgba(15,23,42,0.55)] sm:p-5"
                style={{ top: card.top, left: card.left, width: card.width }}
                data-scroll-lock-scrollable
            >
                <div className="mb-2 flex items-center justify-between gap-3">
                    <p className="text-xs font-semibold tabular-nums text-slate-500">
                        Tip {stepIndex + 1} of {steps.length}
                    </p>
                    <button
                        type="button"
                        onClick={onSkip}
                        className="text-xs font-semibold text-slate-500 hover:text-slate-800"
                    >
                        Skip
                    </button>
                </div>
                <h2 id="portal-tour-title" className="font-display text-lg font-semibold tracking-tight text-slate-900">
                    {step.title}
                </h2>
                <p className="mt-2 text-sm leading-relaxed text-slate-600">{step.body}</p>
                <div className="mt-4 flex flex-wrap items-center justify-end gap-2">
                    {stepIndex > 0 ? (
                        <button type="button" className={secondaryButtonClass} onClick={onBack}>
                            Back
                        </button>
                    ) : null}
                    {isLast ? (
                        <button type="button" className={buttonClass} onClick={onFinish}>
                            Got it
                        </button>
                    ) : (
                        <button type="button" className={buttonClass} onClick={onNext}>
                            Next
                        </button>
                    )}
                </div>
            </div>
        </div>,
        document.body,
    );
}
