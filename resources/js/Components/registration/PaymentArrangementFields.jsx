import OptionSearchSelect from './OptionSearchSelect';
import { Field, inputClass } from '../ui';

const ARRANGEMENTS = [
    { value: 'per_hour', label: 'Per Hour' },
    { value: 'monthly', label: 'Monthly Compensation' },
];

export default function PaymentArrangementFields({
    arrangement = '',
    onArrangementChange,
    hourlyRate = '',
    onHourlyRateChange,
    monthly8 = '',
    onMonthly8Change,
    monthly12 = '',
    onMonthly12Change,
    errors = {},
    required = true,
}) {
    const has8 = String(monthly8 ?? '').trim() !== '';
    const has12 = String(monthly12 ?? '').trim() !== '';
    const require8 = !has12;
    const require12 = !has8;
    const label8 = has12
        ? 'Monthly Compensation – 8 Teaching Hours (PKR) (optional)'
        : 'Monthly Compensation – 8 Teaching Hours (PKR)';
    const label12 = has8
        ? 'Monthly Compensation – 12 Teaching Hours (PKR) (optional)'
        : 'Monthly Compensation – 12 Teaching Hours (PKR)';

    return (
        <div className="sm:col-span-2 space-y-4">
            <Field label="Preferred Payment Arrangement" error={errors.payment_arrangement}>
                <OptionSearchSelect
                    name="payment_arrangement"
                    options={ARRANGEMENTS}
                    value={arrangement}
                    onChange={onArrangementChange}
                    required={required}
                    placeholder="Search payment arrangement…"
                />
            </Field>

            {arrangement === 'per_hour' ? (
                <Field label="Expected hourly charges (PKR)" error={errors.hourly_rate_pkr}>
                    <div className="relative">
                        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-semibold text-slate-500">
                            PKR
                        </span>
                        <input
                            className={`${inputClass} pl-12`}
                            type="number"
                            name="hourly_rate_pkr"
                            min="1"
                            step="1"
                            required
                            value={hourlyRate}
                            onChange={(event) => onHourlyRateChange(event.target.value)}
                            placeholder="e.g. 2500"
                        />
                    </div>
                </Field>
            ) : null}

            {arrangement === 'monthly' ? (
                <div className="space-y-3">
                    <p className="text-xs text-slate-500">Fill at least one monthly amount (8 hours, 12 hours, or both).</p>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label={label8} error={errors.monthly_rate_8h_pkr}>
                            <div className="relative">
                                <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-semibold text-slate-500">
                                    PKR
                                </span>
                                <input
                                    className={`${inputClass} pl-12`}
                                    type="number"
                                    name="monthly_rate_8h_pkr"
                                    min="1"
                                    step="1"
                                    required={require8}
                                    value={monthly8}
                                    onChange={(event) => onMonthly8Change(event.target.value)}
                                    placeholder="Amount for 8 hours"
                                />
                            </div>
                        </Field>
                        <Field label={label12} error={errors.monthly_rate_12h_pkr}>
                            <div className="relative">
                                <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-semibold text-slate-500">
                                    PKR
                                </span>
                                <input
                                    className={`${inputClass} pl-12`}
                                    type="number"
                                    name="monthly_rate_12h_pkr"
                                    min="1"
                                    step="1"
                                    required={require12}
                                    value={monthly12}
                                    onChange={(event) => onMonthly12Change(event.target.value)}
                                    placeholder="Amount for 12 hours"
                                />
                            </div>
                        </Field>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
