import { useEffect, useId, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { computeAnchoredMenuStyle, subscribeAnchoredMenuPosition } from '../../lib/anchoredMenuPosition';
import useTouchUi from '../../lib/useTouchUi';
import TouchPickerSheet from '../TouchPickerSheet';

/**
 * Select2-style searchable multi-select with inline tags + dropdown.
 * Desktop: portaled anchored menu. Touch: visualViewport bottom sheet (no keyboard until optional search).
 */
export default function OptionMultiSelect({
    name,
    options = [],
    value = [],
    onChange,
    allowCustom = false,
    required = false,
    disabled = false,
    placeholder = 'Search and select…',
}) {
    const touchUi = useTouchUi();
    const selected = Array.isArray(value) ? value : [];
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlight, setHighlight] = useState(0);
    const [menuStyle, setMenuStyle] = useState(null);
    const rootRef = useRef(null);
    const listRef = useRef(null);
    const inputRef = useRef(null);
    const listId = useId();

    const labelFor = (item) => options.find((option) => option.value === item)?.label ?? item;

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        return q ? options.filter((option) => option.label.toLowerCase().includes(q)) : options;
    }, [options, query]);

    const canAddCustom =
        allowCustom &&
        query.trim() !== '' &&
        !selected.includes(query.trim()) &&
        !options.some((option) => option.label.toLowerCase() === query.trim().toLowerCase());

    const menuItems = useMemo(() => {
        const items = filtered.map((option) => ({
            type: 'option',
            value: option.value,
            label: option.label,
            selected: selected.includes(option.value),
        }));

        if (canAddCustom) {
            items.unshift({
                type: 'custom',
                value: query.trim(),
                label: `Add “${query.trim()}”`,
                selected: false,
            });
        }

        return items;
    }, [filtered, canAddCustom, query, selected]);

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
    }, [open, disabled, menuItems.length, selected.length, query, touchUi]);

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

    function toggle(optionValue) {
        if (selected.includes(optionValue)) {
            onChange(selected.filter((item) => item !== optionValue));
            return;
        }
        onChange([...selected, optionValue]);
    }

    function remove(optionValue) {
        onChange(selected.filter((item) => item !== optionValue));
    }

    function isOtherOption(item) {
        return (
            String(item?.value ?? '').toLowerCase() === 'other' ||
            String(item?.label ?? '').toLowerCase() === 'other'
        );
    }

    function choose(item) {
        if (!item) {
            return;
        }
        if (item.type === 'custom') {
            onChange([...selected, item.value]);
            setQuery('');
            setHighlight(0);
            if (!touchUi) {
                inputRef.current?.focus();
            }
            return;
        }

        const selectingOther = isOtherOption(item) && !selected.includes(item.value);
        toggle(item.value);
        setQuery('');

        if (selectingOther) {
            closeMenu();
            return;
        }

        if (!touchUi) {
            inputRef.current?.focus();
        }
    }

    function onKeyDown(event) {
        if (event.key === 'Backspace' && query === '' && selected.length > 0 && !touchUi) {
            event.preventDefault();
            remove(selected[selected.length - 1]);
            return;
        }

        if (event.key === 'Escape') {
            closeMenu();
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setHighlight((current) => Math.min(current + 1, Math.max(menuItems.length - 1, 0)));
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
                setOpen(true);
                if (!touchUi) {
                    queueMicrotask(() => inputRef.current?.focus());
                }
                return;
            }
            choose(menuItems[highlight]);
        }
    }

    const optionButtons =
        menuItems.length === 0 ? (
            <p className="px-3 py-2.5 text-sm text-slate-500">
                {allowCustom && query.trim() ? 'Press Enter to add this value.' : 'No matching options.'}
            </p>
        ) : (
            menuItems.map((item, index) => {
                const active = index === highlight;
                return (
                    <button
                        key={`${item.type}-${item.value}`}
                        type="button"
                        role="option"
                        aria-selected={item.selected}
                        className={`flex min-h-11 w-full items-center justify-between gap-3 px-4 text-left text-sm transition ${
                            active ? 'bg-sky-50 text-sky-950' : 'text-slate-700 hover:bg-slate-50'
                        }`}
                        onMouseEnter={() => setHighlight(index)}
                        onMouseDown={(event) => {
                            event.preventDefault();
                            choose(item);
                        }}
                    >
                        <span className={item.type === 'custom' ? 'font-semibold text-sky-700' : ''}>
                            {item.label}
                        </span>
                        {item.selected ? (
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
                className="overflow-y-auto overscroll-contain touch-pan-y rounded-xl border border-slate-200 bg-white py-1 shadow-[0_18px_40px_-20px_rgba(15,23,42,0.35)]"
            >
                {optionButtons}
            </div>,
            document.body,
        )
    ) : null;

    return (
        <div ref={rootRef} className={`relative ${disabled ? 'opacity-60' : ''}`}>
            {selected.map((item) => (
                <input key={`hidden-${item}`} type="hidden" name={`${name}[]`} value={item} disabled={disabled} />
            ))}
            {required && selected.length === 0 ? (
                <input type="hidden" name={name} value="" required disabled={disabled} />
            ) : null}

            <div
                role="combobox"
                aria-expanded={open}
                aria-controls={listId}
                aria-haspopup="listbox"
                aria-disabled={disabled || undefined}
                className={`flex min-h-11 w-full flex-wrap items-center gap-1.5 rounded-xl border px-2.5 py-1.5 transition ${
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

                    setOpen(true);
                    inputRef.current?.focus();
                }}
            >
                {selected.map((item) => (
                    <span
                        key={`chip-${item}`}
                        className="inline-flex max-w-full items-center gap-1 rounded-lg bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-900"
                    >
                        <span className="truncate">{labelFor(item)}</span>
                        {!disabled ? (
                            <button
                                type="button"
                                aria-label={`Remove ${labelFor(item)}`}
                                className="rounded p-0.5 text-sky-700 hover:bg-sky-100 hover:text-sky-950"
                                onClick={(event) => {
                                    event.stopPropagation();
                                    remove(item);
                                }}
                            >
                                ×
                            </button>
                        ) : null}
                    </span>
                ))}

                {touchUi ? (
                    selected.length === 0 ? (
                        <span className="min-w-0 flex-1 truncate px-1 py-1.5 text-base text-slate-400">
                            {placeholder}
                        </span>
                    ) : null
                ) : (
                    <input
                        ref={inputRef}
                        type="text"
                        value={query}
                        autoComplete="off"
                        placeholder={selected.length === 0 ? placeholder : 'Search…'}
                        disabled={disabled}
                        className="min-w-[7rem] flex-1 border-0 bg-transparent px-1 py-1.5 text-base text-slate-800 outline-none placeholder:text-slate-400 disabled:cursor-not-allowed"
                        onChange={(event) => {
                            setQuery(event.target.value);
                            setOpen(true);
                        }}
                        onFocus={() => {
                            if (disabled) {
                                return;
                            }
                            setOpen(true);
                        }}
                        onKeyDown={onKeyDown}
                        aria-autocomplete="list"
                        aria-controls={listId}
                    />
                )}

                <span className="pointer-events-none ml-auto px-1 text-slate-400" aria-hidden>
                    ▾
                </span>
            </div>

            {menu}
        </div>
    );
}
