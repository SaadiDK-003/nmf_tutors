const DAYS = [
    { value: 'monday', label: 'Monday' },
    { value: 'tuesday', label: 'Tuesday' },
    { value: 'wednesday', label: 'Wednesday' },
    { value: 'thursday', label: 'Thursday' },
    { value: 'friday', label: 'Friday' },
    { value: 'saturday', label: 'Saturday' },
    { value: 'sunday', label: 'Sunday' },
];

export default function PreferredDaysFields({
    name = 'preferred_days',
    value = [],
    onChange,
    required = false,
}) {
    const selected = Array.isArray(value) ? value : [];

    function toggle(day) {
        if (selected.includes(day)) {
            onChange(selected.filter((item) => item !== day));
            return;
        }
        onChange([...selected, day]);
    }

    return (
        <div className="space-y-2">
            {selected.map((day) => (
                <input key={day} type="hidden" name={`${name}[]`} value={day} />
            ))}
            {required && selected.length === 0 ? <input type="hidden" name={name} value="" required /> : null}

            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                {DAYS.map((day) => {
                    const active = selected.includes(day.value);
                    return (
                        <button
                            key={day.value}
                            type="button"
                            onClick={() => toggle(day.value)}
                            className={`min-h-11 rounded-xl border px-3 py-2 text-sm font-semibold transition ${
                                active
                                    ? 'border-sky-400 bg-sky-50 text-sky-900'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            }`}
                        >
                            {day.label}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
