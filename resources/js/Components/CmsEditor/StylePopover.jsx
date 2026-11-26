import { useEffect, useRef, useState } from 'react';
import { COLORS, FONT_FAMILIES, FONT_SIZES, TEXT_ALIGNS, storedFontFamily } from './editorOptions';

/** Native <input type="color"> only accepts #rrggbb. */
function toColorInputValue(color) {
    if (typeof color !== 'string') {
        return '#000000';
    }

    const trimmed = color.trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(trimmed)) {
        return trimmed;
    }

    if (/^#[0-9A-Fa-f]{3}$/.test(trimmed)) {
        const [, r, g, b] = trimmed;
        return `#${r}${r}${g}${g}${b}${b}`;
    }

    return '#000000';
}

/**
 * Keep drag updates local. React's onChange for type="color" maps to continuous `input`
 * events; pushing each tick into CMS page state can freeze or crash the tab.
 * Commit only on the native `change` event (picker closed / value finalized).
 */
function ColorBar({ color, onCommit }) {
    const committed = toColorInputValue(color);
    const [draft, setDraft] = useState(committed);
    const inputRef = useRef(null);
    const onCommitRef = useRef(onCommit);
    const committedRef = useRef(committed);

    useEffect(() => {
        onCommitRef.current = onCommit;
    }, [onCommit]);

    useEffect(() => {
        committedRef.current = committed;
        setDraft(committed);
    }, [committed]);

    useEffect(() => {
        const input = inputRef.current;
        if (!input) {
            return undefined;
        }

        function handleNativeChange(event) {
            const safe = toColorInputValue(event.target.value);
            setDraft(safe);
            if (safe !== committedRef.current) {
                onCommitRef.current(safe);
            }
        }

        input.addEventListener('change', handleNativeChange);
        return () => input.removeEventListener('change', handleNativeChange);
    }, []);

    return (
        <input
            ref={inputRef}
            type="color"
            className="mt-3 h-9 w-full cursor-pointer rounded-lg border border-slate-200 bg-white"
            value={draft}
            onChange={(event) => setDraft(event.target.value)}
            onBlur={(event) => {
                const safe = toColorInputValue(event.currentTarget.value);
                setDraft(safe);
                if (safe !== committedRef.current) {
                    onCommitRef.current(safe);
                }
            }}
        />
    );
}

export default function StylePopover({ style, onChange, onClose, anchorLabel = 'Text style' }) {
    const textAlign = style.textAlign || 'left';

    return (
        <div
            className="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.55)]"
            onClick={(event) => event.stopPropagation()}
            onMouseDown={(event) => event.stopPropagation()}
        >
            <div className="flex items-center justify-between gap-2">
                <div className="text-xs font-semibold uppercase tracking-wide text-slate-500">{anchorLabel}</div>
                <button
                    type="button"
                    onClick={onClose}
                    className="rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:bg-slate-100"
                >
                    Close
                </button>
            </div>

            <div className="mt-3">
                <div className="text-xs font-medium text-slate-600">Align</div>
                <div className="mt-2 grid grid-cols-3 gap-2">
                    {TEXT_ALIGNS.map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            onClick={() => onChange({ ...style, textAlign: item.value })}
                            className={`rounded-xl border px-2 py-2 text-xs font-semibold transition ${
                                textAlign === item.value
                                    ? 'border-sky-400 bg-sky-50 text-sky-800'
                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            <label className="mt-3 block text-xs font-medium text-slate-600">
                Font family
                <select
                    className="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900"
                    value={storedFontFamily(style.fontFamily)}
                    onChange={(event) => onChange({ ...style, fontFamily: event.target.value })}
                >
                    {FONT_FAMILIES.map((item) => (
                        <option key={item.label} value={item.label}>
                            {item.label}
                        </option>
                    ))}
                </select>
            </label>

            <label className="mt-3 block text-xs font-medium text-slate-600">
                Font size
                <select
                    className="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900"
                    value={style.fontSize}
                    onChange={(event) => onChange({ ...style, fontSize: event.target.value })}
                >
                    {FONT_SIZES.map((item) => (
                        <option key={item.value} value={item.value}>
                            {item.label} ({item.value})
                        </option>
                    ))}
                </select>
            </label>

            <div className="mt-3">
                <div className="text-xs font-medium text-slate-600">Color</div>
                <div className="mt-2 flex flex-wrap gap-2">
                    {COLORS.map((color) => (
                        <button
                            key={color}
                            type="button"
                            title={color}
                            onClick={() => onChange({ ...style, color })}
                            className={`h-7 w-7 rounded-full border-2 transition ${
                                style.color === color ? 'border-sky-500 scale-110' : 'border-slate-200'
                            }`}
                            style={{ backgroundColor: color }}
                        />
                    ))}
                </div>
                <ColorBar color={style.color} onCommit={(color) => onChange({ ...style, color })} />
            </div>
        </div>
    );
}
