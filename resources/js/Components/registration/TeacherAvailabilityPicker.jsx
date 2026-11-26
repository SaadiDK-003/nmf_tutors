import { DAY_LABELS, DAY_ORDER, formatAvailabilityRanges } from '../../lib/formatAvailability';
import { timeInputClass } from '../ui';

const emptySlot = { start: '16:00', end: '19:00' };

export default function TeacherAvailabilityPicker({
    name = 'availability',
    value = [],
    onChange,
    errors = {},
}) {
    const slots = Array.isArray(value) ? value : [];
    const selectedDays = new Set(slots.map((slot) => slot.day));
    const preview = formatAvailabilityRanges(slots);

    function slotError(index) {
        return (
            errors[`${name}.${index}.end`] ||
            errors[`${name}.${index}.start`] ||
            errors[`${name}.${index}.day`] ||
            null
        );
    }

    function slotsFor(day) {
        return slots
            .map((slot, index) => ({ ...slot, index }))
            .filter((slot) => slot.day === day);
    }

    function toggleDay(day) {
        if (selectedDays.has(day)) {
            onChange(slots.filter((slot) => slot.day !== day));
            return;
        }
        onChange([...slots, { day, ...emptySlot }]);
    }

    function updateSlot(index, key, nextValue) {
        onChange(slots.map((slot, slotIndex) => (slotIndex === index ? { ...slot, [key]: nextValue } : slot)));
    }

    function addSlot(day) {
        onChange([...slots, { day, ...emptySlot }]);
    }

    function removeSlot(index) {
        const next = slots.filter((_, slotIndex) => slotIndex !== index);
        onChange(next);
    }

    return (
        <div className="w-full min-w-0 space-y-4">
            <input type="hidden" name={name} value={JSON.stringify(slots)} />

            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                {DAY_ORDER.map((day) => {
                    const active = selectedDays.has(day);
                    return (
                        <button
                            key={day}
                            type="button"
                            onClick={() => toggleDay(day)}
                            className={`min-h-11 rounded-xl border px-3 py-2 text-sm font-semibold transition ${
                                active
                                    ? 'border-sky-400 bg-sky-50 text-sky-900'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            }`}
                        >
                            {DAY_LABELS[day]}
                        </button>
                    );
                })}
            </div>

            <div className="min-w-0 space-y-3">
                {DAY_ORDER.filter((day) => selectedDays.has(day)).map((day) => {
                    const daySlots = slotsFor(day);
                    return (
                        <div
                            key={`times-${day}`}
                            className="min-w-0 space-y-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-3"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <div className="text-sm font-semibold text-slate-800">{DAY_LABELS[day]}</div>
                                <button
                                    type="button"
                                    onClick={() => addSlot(day)}
                                    className="shrink-0 text-xs font-semibold text-sky-700 hover:text-sky-900"
                                >
                                    + Add time slot
                                </button>
                            </div>

                            {daySlots.map((slot) => {
                                const error = slotError(slot.index);

                                return (
                                    <div
                                        key={`${day}-${slot.index}`}
                                        className="min-w-0 space-y-2"
                                        data-field-error={error ? 'true' : undefined}
                                    >
                                        <div className="grid min-w-0 grid-cols-2 gap-2">
                                            <label className="block min-w-0 overflow-hidden text-xs font-medium text-slate-600">
                                                From
                                                <input
                                                    type="time"
                                                    value={slot.start ?? '16:00'}
                                                    onChange={(event) =>
                                                        updateSlot(slot.index, 'start', event.target.value)
                                                    }
                                                    className={timeInputClass}
                                                />
                                            </label>
                                            <label className="block min-w-0 overflow-hidden text-xs font-medium text-slate-600">
                                                To
                                                <input
                                                    type="time"
                                                    value={slot.end ?? '19:00'}
                                                    onChange={(event) =>
                                                        updateSlot(slot.index, 'end', event.target.value)
                                                    }
                                                    className={timeInputClass}
                                                />
                                            </label>
                                        </div>
                                        {error ? (
                                            <p className="text-xs font-medium text-rose-600">{error}</p>
                                        ) : null}
                                        {daySlots.length > 1 ? (
                                            <button
                                                type="button"
                                                onClick={() => removeSlot(slot.index)}
                                                className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 sm:w-auto"
                                            >
                                                Remove
                                            </button>
                                        ) : null}
                                    </div>
                                );
                            })}
                        </div>
                    );
                })}
            </div>

            {!preview ? (
                <p className="text-sm text-slate-500">
                    Select days, set start/end times, and add multiple slots per day if needed.
                </p>
            ) : null}
        </div>
    );
}
