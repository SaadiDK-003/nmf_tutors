import { usePage } from '@inertiajs/react';
import { sanitizePhoneInput } from '../lib/inputFilters';
import { customFileUploadHint } from '../lib/uploadHints';
import { Field, inputClass } from './ui';

export default function DynamicCustomFields({ fields = [], values = {}, errors = {} }) {
    const { uploadLimits } = usePage().props;

    if (!fields.length) {
        return null;
    }

    return (
        <div className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/50 p-4">
            <div>
                <div className="text-sm font-semibold text-slate-900">Additional fields</div>
                <p className="text-xs text-slate-500">Configured by admin for this account type</p>
            </div>

            {fields.map((field) => {
                const name = `custom_fields[${field.name}]`;
                const error = errors[`custom_fields.${field.name}`];
                const value = values[field.name] ?? '';

                if (field.type === 'textarea') {
                    return (
                        <Field key={field.id} label={field.label + (field.is_required ? ' *' : '')} error={error}>
                            <textarea
                                className={inputClass}
                                name={name}
                                rows="3"
                                defaultValue={value}
                                placeholder={field.placeholder || ''}
                                required={field.is_required}
                            />
                            {field.help_text && <p className="text-xs text-slate-500">{field.help_text}</p>}
                        </Field>
                    );
                }

                if (field.type === 'checkbox') {
                    return (
                        <label key={field.id} className="flex items-start gap-2 text-sm text-slate-700">
                            <input type="hidden" name={name} value="0" />
                            <input
                                type="checkbox"
                                name={name}
                                value="1"
                                defaultChecked={value === '1' || value === true}
                                className="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                            />
                            <span>
                                <span className="font-medium">{field.label}</span>
                                {field.is_required ? ' *' : ''}
                                {field.help_text && <span className="mt-0.5 block text-xs text-slate-500">{field.help_text}</span>}
                                {error && <span className="mt-0.5 block text-xs text-rose-600">{error}</span>}
                            </span>
                        </label>
                    );
                }

                if (field.type === 'radio') {
                    return (
                        <fieldset key={field.id} className="space-y-2">
                            <legend className="text-sm font-medium text-slate-700">
                                {field.label}
                                {field.is_required ? ' *' : ''}
                            </legend>
                            <div className="space-y-1.5">
                                {(field.options || []).map((option) => (
                                    <label key={option} className="flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            type="radio"
                                            name={name}
                                            value={option}
                                            defaultChecked={value === option}
                                            required={field.is_required}
                                            className="border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                        />
                                        {option}
                                    </label>
                                ))}
                            </div>
                            {field.help_text && <p className="text-xs text-slate-500">{field.help_text}</p>}
                            {error && <p className="text-xs text-rose-600">{error}</p>}
                        </fieldset>
                    );
                }

                if (field.type === 'dropdown') {
                    return (
                        <Field key={field.id} label={field.label + (field.is_required ? ' *' : '')} error={error}>
                            <select className={inputClass} name={name} defaultValue={value} required={field.is_required}>
                                <option value="">Select…</option>
                                {(field.options || []).map((option) => (
                                    <option key={option} value={option}>
                                        {option}
                                    </option>
                                ))}
                            </select>
                            {field.help_text && <p className="text-xs text-slate-500">{field.help_text}</p>}
                        </Field>
                    );
                }

                if (field.type === 'file') {
                    return (
                        <Field key={field.id} label={field.label + (field.is_required ? ' *' : '')} error={error}>
                            {value && (
                                <a
                                    href={value}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="mb-2 inline-flex text-xs font-semibold text-sky-600 hover:text-sky-700"
                                >
                                    View current file ↗
                                </a>
                            )}
                            <input
                                className={inputClass}
                                type="file"
                                name={name}
                                required={field.is_required && !value}
                            />
                            <p className="mt-1 text-xs text-slate-500">
                                {field.help_text || customFileUploadHint(uploadLimits)}
                            </p>
                        </Field>
                    );
                }

                const isPhone = field.type === 'phone';
                const inputType = field.type === 'email' ? 'email' : isPhone ? 'tel' : 'text';

                return (
                    <Field key={field.id} label={field.label + (field.is_required ? ' *' : '')} error={error}>
                        <input
                            className={inputClass}
                            type={inputType}
                            name={name}
                            defaultValue={value}
                            placeholder={field.placeholder || ''}
                            required={field.is_required}
                            inputMode={isPhone ? 'tel' : undefined}
                            onBeforeInput={(event) => {
                                if (isPhone && event.data && /[^\d+()\s.-]/.test(event.data)) {
                                    event.preventDefault();
                                }
                            }}
                            onInput={(event) => {
                                if (isPhone) {
                                    event.target.value = sanitizePhoneInput(event.target.value);
                                }
                            }}
                        />
                        {field.help_text && <p className="text-xs text-slate-500">{field.help_text}</p>}
                    </Field>
                );
            })}
        </div>
    );
}
