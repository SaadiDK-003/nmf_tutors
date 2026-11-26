import { useMemo, useState } from 'react';
import { timeInputClass } from '../ui';

function composeTiming(start, end) {
    if (!start || !end) {
        return '';
    }

    return `${start} - ${end}`;
}

export default function PreferredTimingFields({
    name = 'preferred_timing',
    value = '',
    onChange,
    required = false,
}) {
    const initial = useMemo(() => {
        const match = String(value || '')
            .trim()
            .match(/^(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})$/);
        return {
            start: match?.[1] ?? '16:00',
            end: match?.[2] ?? '19:00',
        };
    }, [value]);

    const [start, setStart] = useState(initial.start);
    const [end, setEnd] = useState(initial.end);

    function emit(nextStart, nextEnd) {
        onChange?.(composeTiming(nextStart, nextEnd));
    }

    const composed = composeTiming(start, end);

    return (
        <div className="min-w-0 w-full space-y-2">
            <input type="hidden" name={name} value={composed} required={required && !composed} />

            <div className="grid min-w-0 grid-cols-2 gap-2">
                <label className="block min-w-0 overflow-hidden text-xs font-medium text-slate-600">
                    From
                    <input
                        type="time"
                        data-live-validate="false"
                        value={start}
                        onChange={(event) => {
                            const next = event.target.value;
                            setStart(next);
                            emit(next, end);
                        }}
                        className={timeInputClass}
                    />
                </label>
                <label className="block min-w-0 overflow-hidden text-xs font-medium text-slate-600">
                    To
                    <input
                        type="time"
                        data-live-validate="false"
                        value={end}
                        onChange={(event) => {
                            const next = event.target.value;
                            setEnd(next);
                            emit(start, next);
                        }}
                        className={timeInputClass}
                    />
                </label>
            </div>
            <p className="text-xs text-slate-500">Choose your preferred class window (24-hour time).</p>
        </div>
    );
}
