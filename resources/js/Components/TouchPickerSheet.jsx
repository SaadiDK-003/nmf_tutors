import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';

function readVisualViewportBox() {
    const visualViewport = window.visualViewport;

    return {
        top: visualViewport?.offsetTop ?? 0,
        left: visualViewport?.offsetLeft ?? 0,
        width: visualViewport?.width ?? window.innerWidth,
        height: visualViewport?.height ?? window.innerHeight,
    };
}

/**
 * Full visual-viewport bottom sheet for touch pickers (iOS Safari safe).
 * Search is optional and never autofocused.
 */
export default function TouchPickerSheet({
    open,
    onClose,
    title,
    listId,
    listRef,
    searchValue = '',
    onSearchChange,
    searchPlaceholder = 'Search…',
    children,
}) {
    const [box, setBox] = useState(() =>
        typeof window === 'undefined'
            ? { top: 0, left: 0, width: 0, height: 0 }
            : readVisualViewportBox(),
    );

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        function sync() {
            setBox(readVisualViewportBox());
        }

        sync();

        const visualViewport = window.visualViewport;
        window.addEventListener('resize', sync);
        visualViewport?.addEventListener('resize', sync);
        visualViewport?.addEventListener('scroll', sync);

        return () => {
            window.removeEventListener('resize', sync);
            visualViewport?.removeEventListener('resize', sync);
            visualViewport?.removeEventListener('scroll', sync);
        };
    }, [open]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [open, onClose]);

    if (!open || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div
            className="fixed z-[420] flex flex-col justify-end"
            style={{
                top: box.top,
                left: box.left,
                width: box.width,
                height: box.height,
            }}
            role="presentation"
        >
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/45"
                aria-label="Close picker"
                onClick={onClose}
            />

            <div
                className="relative z-10 flex max-h-[70%] min-h-0 w-full flex-col rounded-t-2xl border border-slate-200 bg-white shadow-[0_-18px_40px_-20px_rgba(15,23,42,0.45)]"
                role="dialog"
                aria-modal="true"
                aria-label={title || 'Choose an option'}
            >
                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <p className="min-w-0 truncate text-sm font-semibold text-slate-900">{title || 'Choose'}</p>
                    <button
                        type="button"
                        className="rounded-lg px-2 py-1 text-sm font-medium text-sky-700 hover:bg-sky-50"
                        onClick={onClose}
                    >
                        Done
                    </button>
                </div>

                {typeof onSearchChange === 'function' ? (
                    <div className="border-b border-slate-100 px-3 py-2">
                        <input
                            type="search"
                            value={searchValue}
                            placeholder={searchPlaceholder}
                            autoComplete="off"
                            enterKeyHint="search"
                            className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2.5 text-base text-slate-800 outline-none placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-500/15"
                            onChange={(event) => onSearchChange(event.target.value)}
                        />
                    </div>
                ) : null}

                <div
                    ref={listRef}
                    id={listId}
                    role="listbox"
                    data-scroll-lock-scrollable
                    className="min-h-0 flex-1 overflow-y-auto overscroll-contain touch-pan-y py-1"
                >
                    {children}
                </div>
            </div>
        </div>,
        document.body,
    );
}
