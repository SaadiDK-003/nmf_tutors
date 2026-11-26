import { useEffect, useId, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { computeAnchoredMenuStyle, subscribeAnchoredMenuPosition } from '../lib/anchoredMenuPosition';
import useTouchUi from '../lib/useTouchUi';
import {
    COUNTRY_DIAL_CODES,
    DEFAULT_DIAL,
    DEFAULT_ISO2,
    clampNationalInput,
    composeE164,
    countryOptionValue,
    flagEmoji,
    nationalDigitLimit,
    nationalPlaceholder,
    normalizeNationalNumber,
    parseStoredPhone,
} from '../lib/countryDialCodes';
import TouchPickerSheet from './TouchPickerSheet';

/**
 * Compact flag+chevron dial picker + national number (ReUI-style flow).
 * Submits one E.164-style value via a hidden input.
 * Touch: country list opens in a visualViewport bottom sheet without autofocus search.
 */
export default function PhoneInputWithCountry({
    name,
    id,
    required = false,
    defaultValue = '',
    placeholder,
    autoComplete = 'tel-national',
    className = '',
}) {
    const touchUi = useTouchUi();
    const generatedId = useId();
    const nationalId = id ?? `${name || 'phone'}-${generatedId}`;
    const listId = `${nationalId}-countries`;

    const initial = useMemo(() => parseStoredPhone(defaultValue), [defaultValue]);
    const [iso2, setIso2] = useState(initial.iso2 || DEFAULT_ISO2);
    const [dial, setDial] = useState(initial.dial || DEFAULT_DIAL);
    const [national, setNational] = useState(() => {
        const limit = nationalDigitLimit(initial.iso2 || DEFAULT_ISO2, initial.dial || DEFAULT_DIAL);
        return clampNationalInput(initial.national || '', limit);
    });
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlight, setHighlight] = useState(0);
    const [menuStyle, setMenuStyle] = useState(null);

    const rootRef = useRef(null);
    const listRef = useRef(null);
    const searchRef = useRef(null);
    const nationalRef = useRef(null);

    const maxDigits = nationalDigitLimit(iso2, dial);
    const composed = composeE164(dial, national);
    const selectedKey = countryOptionValue({ iso2, dial });
    const resolvedPlaceholder = placeholder ?? nationalPlaceholder(iso2);
    const significant = normalizeNationalNumber(national);
    const inputMaxLength = national.startsWith('0') ? maxDigits + 1 : maxDigits;
    const lengthPattern = national ? `0?\\d{${maxDigits}}` : undefined;

    const sortedCountries = useMemo(() => {
        const rest = COUNTRY_DIAL_CODES.filter((country) => country.iso2 !== DEFAULT_ISO2).sort((a, b) =>
            a.name.localeCompare(b.name),
        );
        const pakistan = COUNTRY_DIAL_CODES.find((country) => country.iso2 === DEFAULT_ISO2);
        return pakistan ? [pakistan, ...rest] : rest;
    }, []);

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) {
            return sortedCountries;
        }

        const dialQuery = q.replace(/\D/g, '');

        return sortedCountries.filter((country) => {
            if (country.name.toLowerCase().includes(q)) {
                return true;
            }
            if (country.iso2.toLowerCase().includes(q)) {
                return true;
            }
            if (dialQuery && country.dial.includes(dialQuery)) {
                return true;
            }
            if (`+${country.dial}`.includes(q)) {
                return true;
            }
            return false;
        });
    }, [sortedCountries, query]);

    useEffect(() => {
        setHighlight(0);
    }, [query, open]);

    useEffect(() => {
        if (!open || touchUi) {
            return undefined;
        }

        const frame = window.requestAnimationFrame(() => {
            searchRef.current?.focus();
        });

        return () => window.cancelAnimationFrame(frame);
    }, [open, touchUi]);

    useEffect(() => {
        const input = nationalRef.current;
        if (!input) {
            return;
        }

        if (national && significant.length !== maxDigits) {
            input.setCustomValidity(`Enter a ${maxDigits}-digit phone number for the selected country.`);
        } else {
            input.setCustomValidity('');
        }
    }, [national, significant, maxDigits]);

    useLayoutEffect(() => {
        if (!open || touchUi) {
            setMenuStyle(null);
            return undefined;
        }

        function updatePosition() {
            const trigger = rootRef.current;
            if (!trigger) {
                return;
            }

            setMenuStyle(
                computeAnchoredMenuStyle(trigger.getBoundingClientRect(), {
                    minWidth: 260,
                }),
            );
        }

        rootRef.current?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        updatePosition();

        return subscribeAnchoredMenuPosition(updatePosition, {
            shouldIgnoreScrollTarget: (target) =>
                Boolean(listRef.current && target instanceof Node && listRef.current.contains(target)),
        });
    }, [open, filtered.length, touchUi]);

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

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                setOpen(false);
                setQuery('');
            }
        }

        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open, touchUi]);

    function closeMenu() {
        setOpen(false);
        setQuery('');
    }

    function choose(country) {
        if (!country) {
            return;
        }

        const nextLimit = nationalDigitLimit(country.iso2, country.dial);
        setIso2(country.iso2);
        setDial(country.dial);
        setNational((current) => clampNationalInput(current, nextLimit));
        closeMenu();
    }

    function onSearchKeyDown(event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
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
            choose(filtered[highlight]);
        }
    }

    const countryButtons =
        filtered.length === 0 ? (
            <p className="px-3 py-2.5 text-sm text-slate-500">No matching countries.</p>
        ) : (
            filtered.map((country, index) => {
                const key = countryOptionValue(country);
                const selected = key === selectedKey;
                const active = index === highlight;

                return (
                    <button
                        key={key}
                        type="button"
                        role="option"
                        aria-selected={selected}
                        className={`flex min-h-11 w-full items-center gap-2.5 px-4 text-left text-sm transition ${
                            active ? 'bg-sky-50 text-sky-950' : 'text-slate-700 hover:bg-slate-50'
                        }`}
                        onMouseEnter={() => setHighlight(index)}
                        onMouseDown={(event) => {
                            event.preventDefault();
                            choose(country);
                        }}
                    >
                        <span className="text-base leading-none" aria-hidden>
                            {flagEmoji(country.iso2)}
                        </span>
                        <span className="min-w-0 flex-1 truncate font-medium">{country.name}</span>
                        <span className="shrink-0 tabular-nums text-slate-500">+{country.dial}</span>
                        {selected ? (
                            <span className="shrink-0 text-sky-600" aria-hidden>
                                ✓
                            </span>
                        ) : (
                            <span className="w-3 shrink-0" aria-hidden />
                        )}
                    </button>
                );
            })
        );

    const menu = touchUi ? (
        <TouchPickerSheet
            open={open}
            onClose={closeMenu}
            title="Country code"
            listId={listId}
            listRef={listRef}
            searchValue={query}
            onSearchChange={setQuery}
            searchPlaceholder="Search country…"
        >
            {countryButtons}
        </TouchPickerSheet>
    ) : open && menuStyle && typeof document !== 'undefined' ? (
        createPortal(
            <div
                ref={listRef}
                id={listId}
                role="listbox"
                data-scroll-lock-scrollable
                style={menuStyle}
                className="overflow-y-auto overscroll-contain touch-pan-y rounded-xl border border-slate-200 bg-white shadow-[0_18px_40px_-20px_rgba(15,23,42,0.45)]"
            >
                <div className="sticky top-0 z-10 border-b border-slate-100 bg-white p-2">
                    <input
                        ref={searchRef}
                        type="search"
                        value={query}
                        placeholder="Search country…"
                        autoComplete="off"
                        className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-500/15"
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={onSearchKeyDown}
                        aria-autocomplete="list"
                        aria-controls={listId}
                    />
                </div>
                <div className="py-1">{countryButtons}</div>
            </div>,
            document.body,
        )
    ) : null;

    return (
        <div
            ref={rootRef}
            className={`flex min-w-0 items-stretch overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[inset_0_1px_2px_rgba(15,23,42,0.03)] transition focus-within:border-sky-400 focus-within:ring-4 focus-within:ring-sky-500/10 ${className}`}
        >
            <button
                type="button"
                className="inline-flex w-12 shrink-0 items-center justify-center gap-0.5 border-r border-slate-200 bg-transparent px-1.5 text-base outline-none transition hover:bg-slate-50 focus-visible:bg-sky-50 sm:w-14"
                aria-label="Select country calling code"
                aria-expanded={open}
                aria-haspopup="listbox"
                aria-controls={listId}
                onClick={() => {
                    setOpen((current) => !current);
                    if (open) {
                        setQuery('');
                    }
                }}
            >
                <span className="leading-none" aria-hidden>
                    {flagEmoji(iso2)}
                </span>
                <svg
                    className={`h-3.5 w-3.5 text-slate-400 transition ${open ? 'rotate-180' : ''}`}
                    viewBox="0 0 20 20"
                    fill="none"
                    aria-hidden
                >
                    <path
                        d="m6 8 4 4 4-4"
                        stroke="currentColor"
                        strokeWidth="1.5"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                </svg>
            </button>

            <input
                ref={nationalRef}
                id={nationalId}
                type="tel"
                inputMode="tel"
                autoComplete={autoComplete}
                required={required}
                maxLength={inputMaxLength}
                minLength={national ? (national.startsWith('0') ? maxDigits + 1 : maxDigits) : undefined}
                pattern={lengthPattern}
                title={`Enter a ${maxDigits}-digit phone number`}
                placeholder={resolvedPlaceholder}
                value={national}
                onBeforeInput={(event) => {
                    if (event.data && /\D/.test(event.data)) {
                        event.preventDefault();
                    }
                }}
                onChange={(event) => {
                    setNational(clampNationalInput(event.target.value, maxDigits));
                }}
                onPaste={(event) => {
                    event.preventDefault();
                    const pasted = event.clipboardData?.getData('text') ?? '';
                    const input = event.currentTarget;
                    const start = input.selectionStart ?? national.length;
                    const end = input.selectionEnd ?? national.length;
                    setNational(clampNationalInput(`${national.slice(0, start)}${pasted}${national.slice(end)}`, maxDigits));
                }}
                className="min-w-0 flex-1 border-0 bg-transparent px-3 py-2.5 text-base text-slate-900 outline-none placeholder:text-slate-400"
                aria-label="Phone number"
            />

            <input type="hidden" name={name} value={composed} />
            {menu}
        </div>
    );
}
