import { useEffect, useRef, useState } from 'react';

const BLOCK_OPTIONS = [
    { type: 'heading', label: 'Heading' },
    { type: 'paragraph', label: 'Paragraph' },
    { type: 'image', label: 'Image' },
];

export default function ColumnElementPicker({ onAdd, empty = false }) {
    const [open, setOpen] = useState(false);
    const wrapRef = useRef(null);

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

    function pick(type) {
        onAdd(type);
        setOpen(false);
    }

    const menu = open ? (
        <div
            className={`absolute left-1/2 z-[210] w-48 -translate-x-1/2 rounded-2xl border border-slate-200 bg-white p-2 shadow-[0_20px_50px_-24px_rgba(15,23,42,0.55)] ${
                empty ? 'bottom-[calc(50%+1.75rem)]' : 'top-9'
            }`}
        >
            {BLOCK_OPTIONS.map((item) => (
                <button
                    key={item.type}
                    type="button"
                    onClick={() => pick(item.type)}
                    className="block w-full rounded-xl px-3 py-2 text-left text-sm font-medium text-slate-800 transition hover:bg-sky-50"
                >
                    {item.label}
                </button>
            ))}
        </div>
    ) : null;

    if (empty) {
        return (
            <div
                ref={wrapRef}
                className="group/col relative flex min-h-[8rem] flex-1 items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 transition hover:border-sky-300 hover:bg-sky-50/50"
            >
                <button
                    type="button"
                    onClick={() => setOpen((value) => !value)}
                    className="flex h-9 w-9 items-center justify-center rounded-full border border-sky-300 bg-white text-sky-600 shadow-sm transition hover:bg-sky-50"
                    aria-label="Add block"
                    title="Add block"
                >
                    <PlusIcon />
                </button>
                {menu}
            </div>
        );
    }

    return (
        <div ref={wrapRef} className="group/col relative flex h-10 items-center justify-center">
            <div className="pointer-events-none absolute inset-x-2 top-1/2 h-px -translate-y-1/2 bg-transparent transition group-hover/col:bg-sky-200" />
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                className="relative flex h-7 w-7 items-center justify-center rounded-full border border-sky-300 bg-white text-sky-600 opacity-0 shadow-sm transition group-hover/col:opacity-100 hover:bg-sky-50 focus:opacity-100"
                aria-label="Add block"
                title="Add block"
            >
                <PlusIcon />
            </button>
            {menu}
        </div>
    );
}

function PlusIcon() {
    return (
        <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth="2.2" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
    );
}
