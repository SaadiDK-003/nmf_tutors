import { useEffect, useRef, useState } from 'react';
import AvailabilityDatePicker from './AvailabilityDatePicker';
import {
    availabilityCovers,
    nextAvailabilityWindow,
    slotForDate,
} from '../lib/formatAvailability';
import { Field, inputClass, timeInputClass } from './ui';
import { toDatetimeLocalValue } from './TimetableCalendar';

/** Keep in sync with config('nmf.min_class_duration_minutes'). */
export const MIN_CLASS_DURATION_MINUTES = 30;

function addMinutes(value, minutes) {
    const date = value ? new Date(value) : new Date();
    if (Number.isNaN(date.getTime())) {
        return toDatetimeLocalValue(new Date(Date.now() + minutes * 60_000));
    }
    return toDatetimeLocalValue(new Date(date.getTime() + minutes * 60_000));
}

function nowLocal() {
    return toDatetimeLocalValue(new Date());
}

function slotsSignature(slots) {
    if (!Array.isArray(slots) || slots.length === 0) {
        return '';
    }

    return slots
        .map((slot) => `${slot.day}|${slot.start}|${slot.end}`)
        .sort()
        .join(';');
}

function pad(n) {
    return String(n).padStart(2, '0');
}

function clockFromDate(date) {
    return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function combineDateAndTime(dayDate, clock) {
    const [hour, minute] = String(clock || '00:00')
        .split(':')
        .map((part) => Number(part) || 0);
    const next = new Date(dayDate);
    next.setHours(hour, minute, 0, 0);
    return next;
}

function parseLocalValue(value) {
    if (!value) {
        return null;
    }
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
}

/**
 * Starts/ends datetime fields.
 * When availability slots exist, uses a calendar that disables unavailable weekdays
 * and time inputs constrained to that day's window.
 */
export default function ScheduleDateTimeFields({
    errors = {},
    defaultStartsAt = '',
    defaultEndsAt = '',
    startsName = 'starts_at',
    endsName = 'ends_at',
    mode = 'create',
    availabilitySlots = null,
    availabilityLabel = null,
    hintClassName = 'sm:col-span-2 lg:col-span-3',
}) {
    const slots = Array.isArray(availabilitySlots) ? availabilitySlots : [];
    const constrainDays = slots.length > 0;
    const signature = slotsSignature(slots);
    const lastSignature = useRef(null);

    const initialFromAvailability =
        mode === 'create' && !defaultStartsAt && constrainDays
            ? nextAvailabilityWindow(slots)
            : null;

    const [startsAt, setStartsAt] = useState(() => {
        if (defaultStartsAt) {
            return defaultStartsAt;
        }
        return initialFromAvailability ? toDatetimeLocalValue(initialFromAvailability.startsAt) : '';
    });
    const [endsAt, setEndsAt] = useState(() => {
        if (defaultEndsAt) {
            return defaultEndsAt;
        }
        return initialFromAvailability ? toDatetimeLocalValue(initialFromAvailability.endsAt) : '';
    });

    const existingStart = defaultStartsAt ? new Date(defaultStartsAt) : null;
    const keepPastStart =
        mode === 'edit' &&
        existingStart &&
        !Number.isNaN(existingStart.getTime()) &&
        existingStart.getTime() < Date.now();

    const startMin = keepPastStart ? undefined : nowLocal();
    const endMin = startsAt
        ? addMinutes(startsAt, MIN_CLASS_DURATION_MINUTES)
        : addMinutes(nowLocal(), MIN_CLASS_DURATION_MINUTES);

    const showAvailability = availabilitySlots !== null || availabilityLabel !== null;
    const outside =
        showAvailability &&
        constrainDays &&
        startsAt &&
        endsAt &&
        !availabilityCovers(startsAt, endsAt, slots);

    const startDate = parseLocalValue(startsAt);
    const daySlot = startDate ? slotForDate(startDate, slots) : null;

    useEffect(() => {
        if (mode !== 'create') {
            return;
        }

        if (signature === lastSignature.current) {
            return;
        }
        lastSignature.current = signature;

        if (!signature) {
            return;
        }

        const next = nextAvailabilityWindow(slots);
        if (!next) {
            return;
        }

        setStartsAt(toDatetimeLocalValue(next.startsAt));
        setEndsAt(toDatetimeLocalValue(next.endsAt));
    }, [mode, signature, slots]);

    useEffect(() => {
        if (!startsAt || constrainDays) {
            return;
        }
        const start = new Date(startsAt);
        if (Number.isNaN(start.getTime())) {
            return;
        }
        const minEnd = new Date(start.getTime() + MIN_CLASS_DURATION_MINUTES * 60_000);
        if (!endsAt) {
            setEndsAt(toDatetimeLocalValue(minEnd));
            return;
        }
        const end = new Date(endsAt);
        if (Number.isNaN(end.getTime()) || end < minEnd) {
            setEndsAt(toDatetimeLocalValue(minEnd));
        }
    }, [startsAt, constrainDays]);

    function applyDay(dayDate) {
        const slot = slotForDate(dayDate, slots);
        if (!slot) {
            return;
        }

        const nextStart = combineDateAndTime(dayDate, slot.start);
        const nextEnd = combineDateAndTime(dayDate, slot.end);
        setStartsAt(toDatetimeLocalValue(nextStart));
        setEndsAt(toDatetimeLocalValue(nextEnd));
    }

    function updateStartTime(clock) {
        if (!startDate || !daySlot) {
            return;
        }

        let nextStart = combineDateAndTime(startDate, clock);
        const slotStart = combineDateAndTime(startDate, daySlot.start);
        const slotEnd = combineDateAndTime(startDate, daySlot.end);
        const latestStart = new Date(slotEnd.getTime() - MIN_CLASS_DURATION_MINUTES * 60_000);

        if (nextStart < slotStart) {
            nextStart = slotStart;
        }
        if (nextStart > latestStart) {
            nextStart = latestStart;
        }

        setStartsAt(toDatetimeLocalValue(nextStart));

        const minEnd = new Date(nextStart.getTime() + MIN_CLASS_DURATION_MINUTES * 60_000);
        const currentEnd = parseLocalValue(endsAt) || slotEnd;
        let nextEnd = currentEnd;
        if (nextEnd < minEnd) {
            nextEnd = minEnd;
        }
        if (nextEnd > slotEnd) {
            nextEnd = slotEnd;
        }
        setEndsAt(toDatetimeLocalValue(nextEnd));
    }

    function updateEndTime(clock) {
        if (!startDate || !daySlot) {
            return;
        }

        const currentStart = parseLocalValue(startsAt) || combineDateAndTime(startDate, daySlot.start);
        let nextEnd = combineDateAndTime(startDate, clock);
        const slotEnd = combineDateAndTime(startDate, daySlot.end);
        const minEnd = new Date(currentStart.getTime() + MIN_CLASS_DURATION_MINUTES * 60_000);

        if (nextEnd < minEnd) {
            nextEnd = minEnd;
        }
        if (nextEnd > slotEnd) {
            nextEnd = slotEnd;
        }

        setEndsAt(toDatetimeLocalValue(nextEnd));
    }

    if (constrainDays) {
        return (
            <>
                {showAvailability && (
                    <div
                        className={`rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2.5 text-sm text-slate-700 ${hintClassName}`}
                    >
                        <span className="font-semibold text-slate-900">Teacher available:</span>{' '}
                        {availabilityLabel || 'See selected days'}
                        <span className="mt-1 block text-xs text-slate-500">
                            Only available weekdays can be selected in the calendar.
                        </span>
                    </div>
                )}

                <Field label="Class day" error={errors.starts_at} className={hintClassName}>
                    <AvailabilityDatePicker
                        value={startDate}
                        onChange={applyDay}
                        availabilitySlots={slots}
                        allowPast={Boolean(keepPastStart)}
                    />
                </Field>

                <Field label="Starts at">
                    <input
                        className={`${timeInputClass} mt-0 rounded-xl`}
                        type="time"
                        value={startDate ? clockFromDate(startDate) : daySlot?.start || ''}
                        min={daySlot?.start}
                        max={daySlot?.end}
                        required
                        disabled={!daySlot}
                        onChange={(event) => updateStartTime(event.target.value)}
                    />
                </Field>

                <Field label="Ends at" error={errors.ends_at}>
                    <input
                        className={`${timeInputClass} mt-0 rounded-xl`}
                        type="time"
                        value={(() => {
                            const endDate = parseLocalValue(endsAt);
                            return endDate ? clockFromDate(endDate) : daySlot?.end || '';
                        })()}
                        min={daySlot?.start}
                        max={daySlot?.end}
                        required
                        disabled={!daySlot}
                        onChange={(event) => updateEndTime(event.target.value)}
                    />
                    <span className="mt-1 block text-[11px] font-medium text-slate-400">
                        Within availability · at least {MIN_CLASS_DURATION_MINUTES} minutes
                    </span>
                </Field>

                <input type="hidden" name={startsName} value={startsAt} />
                <input type="hidden" name={endsName} value={endsAt} />

                {outside && (
                    <div
                        className={`rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm font-medium text-amber-950 ${hintClassName}`}
                    >
                        Outside this teacher’s registered availability — pick an available day and time
                        window.
                    </div>
                )}
            </>
        );
    }

    return (
        <>
            {showAvailability && (
                <div
                    className={`rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2.5 text-sm text-slate-700 ${hintClassName}`}
                >
                    <span className="font-semibold text-slate-900">Teacher available:</span>{' '}
                    {availabilityLabel || 'No availability on file'}
                </div>
            )}
            <Field label="Starts at" error={errors.starts_at}>
                <input
                    className={`${inputClass} min-w-0`}
                    type="datetime-local"
                    name={startsName}
                    value={startsAt}
                    min={startMin}
                    required
                    onChange={(event) => setStartsAt(event.target.value)}
                />
            </Field>
            <Field label="Ends at" error={errors.ends_at}>
                <input
                    className={`${inputClass} min-w-0`}
                    type="datetime-local"
                    name={endsName}
                    value={endsAt}
                    min={endMin}
                    required
                    onChange={(event) => setEndsAt(event.target.value)}
                />
                <span className="mt-1 block text-[11px] font-medium text-slate-400">
                    At least {MIN_CLASS_DURATION_MINUTES} minutes after start
                </span>
            </Field>
        </>
    );
}
