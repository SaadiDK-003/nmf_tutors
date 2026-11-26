import { useEffect, useRef, useState } from 'react';

export default function SectionInsertZone({ editMode, onAddColumns }) {
    const [open, setOpen] = useState(false);
    const wrapRef = useRef(null);

    useEffect(() => {
        if (!editMode) {
            setOpen(false);
        }
    }, [editMode]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        function onPointerDown(event) {
            if (wrapRef.current && !wrapRef.current.contains(event.target)) {
                setOpen(false);
            }
        }

        document.addEventListener('mousedown', onPointerDown);
        return () => document.removeEventListener('mousedown', onPointerDown);
    }, [open]);

    if (!editMode) {
        return null;
    }

    return (
        <div
            ref={wrapRef}
            className="group relative z-[40] -my-1 flex h-8 items-center justify-center"
        >
            <div className="pointer-events-none absolute inset-x-10 top-1/2 h-px -translate-y-1/2 bg-transparent transition group-hover:bg-sky-300" />
            <div className="relative">
                <button
                    type="button"
                    onClick={() => setOpen((value) => !value)}
                    className="flex h-7 w-7 items-center justify-center rounded-full border border-sky-300 bg-white text-sky-600 opacity-0 shadow-sm transition group-hover:opacity-100 hover:border-sky-500 hover:bg-sky-50 focus:opacity-100"
                    aria-label="Add section"
                    title="Add section"
                >
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth="2.2" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </button>

                {open && (
                    <div className="absolute left-1/2 top-9 z-[210] w-56 -translate-x-1/2 rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_20px_50px_-24px_rgba(15,23,42,0.55)]">
                        <div className="text-xs font-semibold uppercase tracking-wide text-slate-500">Add layout</div>
                        <div className="mt-2 grid gap-2">
                            {[1, 2, 3].map((count) => (
                                <button
                                    key={count}
                                    type="button"
                                    onClick={() => {
                                        onAddColumns(count);
                                        setOpen(false);
                                    }}
                                    className="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm font-medium text-slate-800 transition hover:border-sky-300 hover:bg-sky-50"
                                >
                                    <span className="flex gap-1">
                                        {Array.from({ length: count }).map((_, index) => (
                                            <span key={index} className="h-6 w-3 rounded-sm bg-slate-900/80" />
                                        ))}
                                    </span>
                                    {count} column{count > 1 ? 's' : ''}
                                </button>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
