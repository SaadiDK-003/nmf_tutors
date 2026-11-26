import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import PortalTourOverlay from './PortalTourOverlay';
import { getTourSteps, resolveTourPageKey } from './tourDefinitions';
import { PORTAL_TOUR_START_EVENT } from './tourEvents';

function resolveStepsForTarget(role, pathname) {
    const pageKey = resolveTourPageKey(pathname);
    const defined = getTourSteps(role, pageKey);
    if (defined.length === 0) {
        return [];
    }

    return defined.filter((step) => {
        if (typeof document === 'undefined') {
            return true;
        }

        return Boolean(document.querySelector(`[data-tour="${step.target}"]`));
    });
}

export default function PortalTourHost() {
    const { auth } = usePage().props;
    const pageUrl = usePage().url;
    const role = auth.user?.role;
    const completed = Boolean(auth.user?.portal_tour_completed);
    const pathname = String(pageUrl || '').split('?')[0];

    const [activeSteps, setActiveSteps] = useState([]);
    const [stepIndex, setStepIndex] = useState(0);
    const [open, setOpen] = useState(false);
    const [persistOnClose, setPersistOnClose] = useState(true);
    const [notice, setNotice] = useState('');
    const autoStartedRef = useRef(false);
    const completingRef = useRef(false);

    const canTour = role === 'teacher' || role === 'student';

    const closeTour = useCallback(() => {
        setOpen(false);
        setActiveSteps([]);
        setStepIndex(0);
    }, []);

    const finishTour = useCallback(() => {
        if (!persistOnClose || completed || completingRef.current || !canTour) {
            closeTour();

            return;
        }

        completingRef.current = true;
        router.post(
            '/portal-tour/complete',
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    completingRef.current = false;
                    closeTour();
                },
            },
        );
    }, [canTour, closeTour, completed, persistOnClose]);

    const startTour = useCallback(
        (path = pathname, { force = false, persist = true } = {}) => {
            if (!canTour) {
                return;
            }

            const steps = resolveStepsForTarget(role, path);
            if (steps.length === 0) {
                if (force) {
                    setNotice('No tips for this page yet.');
                }

                return;
            }

            setNotice('');
            setPersistOnClose(persist && !completed);
            setActiveSteps(steps);
            setStepIndex(0);
            setOpen(true);
        },
        [canTour, completed, pathname, role],
    );

    useEffect(() => {
        if (!canTour || completed || autoStartedRef.current) {
            return undefined;
        }

        if (pathname !== '/dashboard') {
            return undefined;
        }

        autoStartedRef.current = true;
        const timer = window.setTimeout(() => startTour('/dashboard', { persist: true }), 450);

        return () => window.clearTimeout(timer);
    }, [canTour, completed, pathname, startTour]);

    useEffect(() => {
        if (!canTour) {
            return undefined;
        }

        const onStart = () => startTour(pathname, { force: true, persist: !completed });
        window.addEventListener(PORTAL_TOUR_START_EVENT, onStart);

        return () => window.removeEventListener(PORTAL_TOUR_START_EVENT, onStart);
    }, [canTour, completed, pathname, startTour]);

    useEffect(() => {
        if (!notice) {
            return undefined;
        }

        const timer = window.setTimeout(() => setNotice(''), 3200);

        return () => window.clearTimeout(timer);
    }, [notice]);

    if (!canTour) {
        return null;
    }

    return (
        <>
            {open && activeSteps.length > 0 ? (
                <PortalTourOverlay
                    steps={activeSteps}
                    stepIndex={stepIndex}
                    onBack={() => setStepIndex((index) => Math.max(0, index - 1))}
                    onNext={() => setStepIndex((index) => Math.min(activeSteps.length - 1, index + 1))}
                    onSkip={finishTour}
                    onFinish={finishTour}
                />
            ) : null}

            {notice ? (
                <div className="pointer-events-none fixed bottom-6 left-1/2 z-[95] w-[min(92vw,24rem)] -translate-x-1/2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-medium text-slate-700 shadow-lg">
                    {notice}
                </div>
            ) : null}
        </>
    );
}
