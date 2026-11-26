import { useEffect, useId, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { computeAnchoredMenuStyle, subscribeAnchoredMenuPosition } from '../../lib/anchoredMenuPosition';
import useTouchUi from '../../lib/useTouchUi';
import TouchPickerSheet from '../TouchPickerSheet';

/**
 * Searchable single-select dropdown (Select2-style).
 * Desktop: portaled anchored menu. Touch: visualViewport bottom sheet (no keyboard until optional search).
 */
export default function OptionSearchSelect({
    name,
    options = [],
    value = '',
    onChange,
    required = false,
    disabled = false,
    placeholder = 'Search and select…',
}) {
    const touchUi = useTouchUi();
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlight, setHighlight] = useState(0);
    const [menuStyle, setMenuStyle] = useState(null);
    const rootRef = useRef(null);
    const listRef = useRef(null);
    const inputRef = useRef(null);
    const listId = useId();

    const selectedLabel = options.find((option) => option.value === value)?.label ?? '';

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        return q ? options.filter((option) => option.label.toLowerCase().includes(q)) : options;
    }, [options, query]);

    useEffect(() => {
        setHighlight(0);
    }, [query, open]);

    useLayoutEffect(() => {
        if (!open || disabled || touchUi) {
            setMenuStyle(null);
            return undefined;
        }

        function updatePosition() {
            const trigger = rootRef.current;
            if (!trigger) {
                return;
            }

            setMenuStyle(computeAnchoredMenuStyle(trigger.getBoundingClientRect()));
        }

        rootRef.current?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        updatePosition();

        return subscribeAnchoredMenuPosition(updatePosition, {
            shouldIgnoreScrollTarget: (target) =>
                Boolean(listRef.current && target instanceof Node && listRef.current.contains(target)),
        });
    }, [open, disabled, filtered.length, query, touchUi]);

    useEffect(() => {
        if (!open || touchUi) {
            return undefined;
        }

        function onPointerDown(event) {
            const target = event.target;
            const inRoot = rootRef.current?.contains(target);
            const inList = listRef.current?.contains(target);

            if (!inRoot && !inList) {
                setOpen(false);
                setQuery('');
            }
        }

        document.addEventListener('pointerdown', onPointerDown);
        return () => document.removeEventListener('pointerdown', onPointerDown);
    }, [open, touchUi]);

    function closeMenu() {
        setOpen(false);
        setQuery('');
    }

    function choose(option) {
        if (!option) {
            return;
        }
        onChange(option.value);
        closeMenu();
    }

    function openMenu({ focusSearch = false } = {}) {
        if (disabled) {
            return;
        }

        setOpen(true);
        setQuery('');

        if (focusSearch && !touchUi) {
            queueMicrotask(() => inputRef.current?.focus());
        }
    }

    function onKeyDown(event) {
        if (event.key === 'Escape') {
            closeMenu();
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setHighlight((current) => Math.min(current + 1, Math.max(filtered.length - 1, 0)));
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setHighlight((current) => Math.max(current - 1, 0));
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            if (!open) {
                openMenu({ focusSearch: !touchUi });
                return;
            }
            choose(filtered[highlight]);
        }
    }

    const optionButtons =
        filtered.length === 0 ? (
            <p className="px-3 py-2.5 text-sm text-slate-500">No matching options.</p>
        ) : (
            filtered.map((option, index) => {
                const active = index === highlight;
                const selected = option.value === value;
                return (
                    <button
                        key={option.value}
                        type="button"
                        role="option"
                        aria-selected={selected}
                        className={`flex min-h-11 w-full items-center justify-between gap-3 px-4 text-left text-sm transition ${
                            active ? 'bg-sky-50 text-sky-950' : 'text-slate-700 hover:bg-slate-50'
                        }`}
                        onMouseEnter={() => setHighlight(index)}
                        onMouseDown={(event) => {
                            event.preventDefault();
                            choose(option);
                        }}
                    >
                        <span>{option.label}</span>
                        {selected ? (
                            <span className="text-xs font-semibold text-sky-600">Selected</span>
                        ) : null}
                    </button>
                );
            })
        );

    const menu = touchUi ? (
        <TouchPickerSheet
            open={open && !disabled}
            onClose={closeMenu}
            title={placeholder}
            listId={listId}
            listRef={listRef}
            searchValue={query}
            onSearchChange={setQuery}
            searchPlaceholder="Search…"
        >
            {optionButtons}
        </TouchPickerSheet>
    ) : open && !disabled && menuStyle && typeof document !== 'undefined' ? (
        createPortal(
            <div
                ref={listRef}
                id={listId}
                role="listbox"
                data-scroll-lock-scrollable
                style={menuStyle}
                className="overflow-y-auto overscroll-contain touch-pan-y rounded-xl border border-slate-200 bg-white py-1 shadow-[0_18px_40px_-20px_rgba(15,23,42,0.45)]"
            >
                {optionButtons}
            </div>,
            document.body,
        )
    ) : null;

    return (
        <div ref={rootRef} className={`relative ${disabled ? 'opacity-60' : ''}`}>
            {name ? (
                <input type="hidden" name={name} value={value ?? ''} required={required && !value} disabled={disabled} />
            ) : null}

            <div
                role="combobox"
                aria-expanded={open}
                aria-controls={listId}
                aria-haspopup="listbox"
                aria-disabled={disabled || undefined}
                className={`flex min-h-11 w-full items-center gap-1.5 rounded-xl border px-2.5 py-1.5 transition ${
                    disabled
                        ? 'cursor-not-allowed border-slate-200 bg-slate-50'
                        : open
                          ? 'border-sky-400 bg-white ring-4 ring-sky-500/10'
                          : 'border-slate-200 bg-white hover:border-slate-300'
                } ${touchUi ? 'cursor-pointer' : 'cursor-text'}`}
                onClick={() => {
                    if (disabled) {
                        return;
                    }

                    if (touchUi) {
                        setOpen((current) => {
                            if (current) {
                                setQuery('');
                                return false;
                            }
                            setQuery('');
                            return true;
                        });
                        return;
                    }

                    openMenu({ focusSearch: true });
                }}
            >
                {touchUi ? (
                    <span
                        className={`min-w-0 flex-1 truncate px-1 py-1.5 text-base ${
                            selectedLabel ? 'text-slate-800' : 'text-slate-400'
                        }`}
                    >
                        {selectedLabel || placeholder}
                    </span>
                ) : (
                    <input
                        ref={inputRef}
                        type="text"
                        value={open ? query : selectedLabel}
                        autoComplete="off"
                        placeholder={placeholder}
                        disabled={disabled}
                        className="min-w-0 flex-1 border-0 bg-transparent px-1 py-1.5 text-base text-slate-800 outline-none placeholder:text-slate-400 disabled:cursor-not-allowed"
                        onChange={(event) => {
                            setQuery(event.target.value);
                            setOpen(true);
                            if (value) {
                                onChange('');
                            }
                        }}
                        onFocus={() => {
                            if (disabled) {
                                return;
                            }
                            setOpen(true);
                            setQuery('');
                        }}
                        onKeyDown={onKeyDown}
                        aria-autocomplete="list"
                        aria-controls={listId}
                    />
                )}
                {value && !disabled ? (
                    <button
                        type="button"
                        className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Clear selection"
                        onClick={(event) => {
                            event.stopPropagation();
                            onChange('');
                            setQuery('');
                            if (!touchUi) {
                                inputRef.current?.focus();
                            }
                        }}
                    >
                        ×
                    </button>
                ) : (
                    <span className="pointer-events-none px-1 text-slate-400" aria-hidden>
                        ▾
                    </span>
                )}
            </div>

            {menu}
        </div>
    );
}
