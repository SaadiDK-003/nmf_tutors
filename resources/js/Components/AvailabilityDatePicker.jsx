import { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { DAY_LABELS, DAY_ORDER, isWeekdayAvailable } from '../lib/formatAvailability';
import { inputClass } from './ui';

const WEEKDAY_HEADERS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

function startOfDay(date) {
    const next = new Date(date);
    next.setHours(0, 0, 0, 0);
    return next;
}

function sameDay(a, b) {
    return (
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate()
    );
}

function formatDisplayDate(date) {
    return date.toLocaleDateString([], {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

function monthMatrix(viewMonth) {
    const year = viewMonth.getFullYear();
    const month = viewMonth.getMonth();
    const first = new Date(year, month, 1);
    const startOffset = (first.getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const cells = [];

    for (let i = 0; i < startOffset; i += 1) {
        cells.push(null);
    }

    for (let day = 1; day <= daysInMonth; day += 1) {
        cells.push(new Date(year, month, day));
    }

    while (cells.length % 7 !== 0) {
        cells.push(null);
    }

    return cells;
}

/**
 * Calendar that disables weekdays outside teacher availability slots.
 * Popover is portaled to document.body so it is never clipped by panels below.
 */
export default function AvailabilityDatePicker({
    value,
    onChange,
    availabilitySlots = [],
    allowPast = false,
    id,
}) {
    const selected = value ? new Date(value) : null;
    const validSelected = selected && !Number.isNaN(selected.getTime()) ? selected : null;
    const [open, setOpen] = useState(false);
    const [viewMonth, setViewMonth] = useState(() => startOfDay(validSelected || new Date()));
    const [menuStyle, setMenuStyle] = useState(null);
    const rootRef = useRef(null);
    const buttonRef = useRef(null);
    const menuRef = useRef(null);

    useEffect(() => {
        if (!validSelected) {
            return;
        }
        setViewMonth(startOfDay(new Date(validSelected.getFullYear(), validSelected.getMonth(), 1)));
    }, [value]);

    useLayoutEffect(() => {
        if (!open || !buttonRef.current) {
            return undefined;
        }

        function placeMenu() {
            const rect = buttonRef.current.getBoundingClientRect();
            const width = Math.min(Math.max(rect.width, 280), 320);
            const gap = 8;
            const viewportPadding = 12;
            const estimatedHeight = 340;
            const spaceBelow = window.innerHeight - rect.bottom - viewportPadding;
            const openUp = spaceBelow < estimatedHeight && rect.top > spaceBelow;

            let top = openUp ? rect.top - estimatedHeight - gap : rect.bottom + gap;
            top = Math.max(viewportPadding, Math.min(top, window.innerHeight - estimatedHeight - viewportPadding));

            let left = rect.left;
            left = Math.max(viewportPadding, Math.min(left, window.innerWidth - width - viewportPadding));

            setMenuStyle({
                position: 'fixed',
                top: `${top}px`,
                left: `${left}px`,
                width: `${width}px`,
                zIndex: 220,
            });
        }

        function onScroll(event) {
            if (menuRef.current && event.target instanceof Node && menuRef.current.contains(event.target)) {
                return;
            }

            placeMenu();
        }

        placeMenu();
        window.addEventListener('resize', placeMenu);
        window.addEventListener('scroll', onScroll, true);
        return () => {
            window.removeEventListener('resize', placeMenu);
            window.removeEventListener('scroll', onScroll, true);
        };
    }, [open, viewMonth]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        function onPointerDown(event) {
            const inButton = rootRef.current?.contains(event.target);
            const inMenu = menuRef.current?.contains(event.target);
            if (!inButton && !inMenu) {
                setOpen(false);
            }
        }

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        }

        document.addEventListener('mousedown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        return () => {
            document.removeEventListener('mousedown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    const today = startOfDay(new Date());
    const cells = useMemo(() => monthMatrix(viewMonth), [viewMonth]);
    const allowedLabels = DAY_ORDER.filter((day) =>
        availabilitySlots.some((slot) => slot?.day === day),
    )
        .map((day) => DAY_LABELS[day])
        .join(', ');

    function canSelect(date) {
        if (!date) {
            return false;
        }
        if (!allowPast && date < today) {
            return false;
        }
        if (availabilitySlots.length === 0) {
            return true;
        }
        return isWeekdayAvailable(date, availabilitySlots);
    }

    function pick(date) {
        if (!canSelect(date)) {
            return;
        }
        onChange(startOfDay(date));
        setOpen(false);
    }

    const menu =
        open && menuStyle
            ? createPortal(
                  <div
                      ref={menuRef}
                      role="dialog"
                      aria-label="Choose available date"
                      data-scroll-lock-scrollable
                      style={menuStyle}
                      className="overscroll-contain touch-pan-y rounded-2xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/20"
                  >
                      <div className="mb-3 flex items-center justify-between gap-2">
                          <button
                              type="button"
                              className="rounded-lg px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                              onClick={() =>
                                  setViewMonth(
                                      new Date(viewMonth.getFullYear(), viewMonth.getMonth() - 1, 1),
                                  )
                              }
                              aria-label="Previous month"
                          >
                              ‹
                          </button>
                          <div className="text-sm font-semibold text-slate-900">
                              {viewMonth.toLocaleDateString([], { month: 'long', year: 'numeric' })}
                          </div>
                          <button
                              type="button"
                              className="rounded-lg px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                              onClick={() =>
                                  setViewMonth(
                                      new Date(viewMonth.getFullYear(), viewMonth.getMonth() + 1, 1),
                                  )
                              }
                              aria-label="Next month"
                          >
                              ›
                          </button>
                      </div>

                      <div className="mb-1 grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                          {WEEKDAY_HEADERS.map((label) => (
                              <div key={label}>{label}</div>
                          ))}
                      </div>

                      <div className="grid grid-cols-7 gap-1">
                          {cells.map((date, index) => {
                              if (!date) {
                                  return <div key={`empty-${index}`} className="h-9" />;
                              }

                              const enabled = canSelect(date);
                              const selectedDay = validSelected && sameDay(date, validSelected);
                              const isToday = sameDay(date, today);

                              return (
                                  <button
                                      key={date.toISOString()}
                                      type="button"
                                      disabled={!enabled}
                                      onClick={() => pick(date)}
                                      className={`h-9 rounded-lg text-sm font-medium transition ${
                                          selectedDay
                                              ? 'bg-sky-600 text-white'
                                              : enabled
                                                ? 'text-slate-800 hover:bg-sky-50'
                                                : 'cursor-not-allowed text-slate-300 line-through decoration-slate-300'
                                      } ${isToday && !selectedDay && enabled ? 'ring-1 ring-sky-300' : ''}`}
                                      title={
                                          enabled
                                              ? formatDisplayDate(date)
                                              : 'Not in this teacher’s availability'
                                      }
                                  >
                                      {date.getDate()}
                                  </button>
                              );
                          })}
                      </div>

                      {allowedLabels && (
                          <p className="mt-3 border-t border-slate-100 pt-2 text-[11px] font-medium text-slate-500">
                              Available: {allowedLabels}
                          </p>
                      )}
                  </div>,
                  document.body,
              )
            : null;

    return (
        <div ref={rootRef} className="relative min-w-0">
            <button
                ref={buttonRef}
                type="button"
                id={id}
                className={`${inputClass} flex w-full min-w-0 items-center justify-between gap-2 text-left`}
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={() => setOpen((current) => !current)}
            >
                <span className={validSelected ? 'text-slate-900' : 'text-slate-400'}>
                    {validSelected ? formatDisplayDate(validSelected) : 'Choose an available day'}
                </span>
                <span className="text-slate-400" aria-hidden>
                    ▾
                </span>
            </button>
            {menu}
        </div>
    );
}
