import { usePage } from '@inertiajs/react';
import { sanitizePhoneInput } from '../../lib/inputFilters';
import { cvUploadHint, imageUploadHint } from '../../lib/uploadHints';
import OptionMultiSelect from '../registration/OptionMultiSelect';
import OptionSearchSelect from '../registration/OptionSearchSelect';
import PaymentArrangementFields from '../registration/PaymentArrangementFields';
import { Field, inputClass } from '../ui';

export default function TeacherAccountProfileFields({
    catalogs = {},
    values,
    onChange,
    errors = {},
}) {
    const { uploadLimits } = usePage().props;
    const subjects = values.subjects ?? [];
    const curriculum = values.curriculum_expertise ?? [];

    return (
        <div className="space-y-4 border-t border-slate-100 pt-4">
            <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Teacher profile</p>

            <Field label="Mobile Number" error={errors.phone}>
                <input
                    className={inputClass}
                    type="tel"
                    name="phone"
                    inputMode="tel"
                    value={values.phone ?? ''}
                    onChange={(event) => onChange('phone', sanitizePhoneInput(event.target.value))}
                    onBeforeInput={(event) => {
                        if (event.data && /[^\d+()\s.-]/.test(event.data)) {
                            event.preventDefault();
                        }
                    }}
                />
            </Field>
            <Field label="City" error={errors.city}>
                <input
                    className={inputClass}
                    name="city"
                    value={values.city ?? ''}
                    onChange={(event) => onChange('city', event.target.value)}
                />
            </Field>
            <Field label="Country" error={errors.country}>
                <input
                    className={inputClass}
                    name="country"
                    value={values.country ?? ''}
                    onChange={(event) => onChange('country', event.target.value)}
                />
            </Field>
            <Field label="Degree Title / Specialisation" error={errors.degree_title}>
                <input
                    className={inputClass}
                    name="degree_title"
                    value={values.degree_title ?? ''}
                    onChange={(event) => onChange('degree_title', event.target.value)}
                />
            </Field>

            <Field label="Teaching Subjects" error={errors.subjects || errors['subjects.0']}>
                <OptionMultiSelect
                    name="subjects"
                    options={catalogs.subjects ?? []}
                    value={subjects}
                    onChange={(next) => onChange('subjects', next)}
                    placeholder="Type to search subjects…"
                />
            </Field>
            {subjects.includes('other') ? (
                <Field label="Other subject" error={errors.subjects_other}>
                    <input
                        className={inputClass}
                        name="subjects_other"
                        value={values.subjects_other ?? ''}
                        onChange={(event) => onChange('subjects_other', event.target.value)}
                        required
                    />
                </Field>
            ) : null}

            <Field label="Highest Academic Qualification" error={errors.qualifications}>
                <OptionSearchSelect
                    name="qualifications"
                    options={catalogs.qualifications ?? []}
                    value={values.qualifications ?? ''}
                    onChange={(next) => onChange('qualifications', next)}
                    placeholder="Search qualification…"
                />
            </Field>

            <Field label="Curriculum Expertise" error={errors.curriculum_expertise || errors['curriculum_expertise.0']}>
                <OptionMultiSelect
                    name="curriculum_expertise"
                    options={catalogs.curriculum_expertise ?? []}
                    value={curriculum}
                    onChange={(next) => onChange('curriculum_expertise', next)}
                    placeholder="Type to search curricula…"
                />
            </Field>
            {curriculum.includes('other') ? (
                <Field label="Other curriculum" error={errors.curriculum_other}>
                    <input
                        className={inputClass}
                        name="curriculum_other"
                        value={values.curriculum_other ?? ''}
                        onChange={(event) => onChange('curriculum_other', event.target.value)}
                        required
                    />
                </Field>
            ) : null}

            <Field label="Grade / Teaching Level" error={errors.teaching_levels || errors['teaching_levels.0']}>
                <OptionMultiSelect
                    name="teaching_levels"
                    options={catalogs.teaching_levels ?? []}
                    value={values.teaching_levels ?? []}
                    onChange={(next) => onChange('teaching_levels', next)}
                    placeholder="Type to search teaching levels…"
                />
            </Field>

            <Field label="Teaching Experience" error={errors.experience}>
                <OptionSearchSelect
                    name="experience"
                    options={catalogs.experience ?? []}
                    value={values.experience ?? ''}
                    onChange={(next) => onChange('experience', next)}
                    placeholder="Search experience…"
                />
            </Field>

            <PaymentArrangementFields
                arrangement={values.payment_arrangement ?? ''}
                onArrangementChange={(next) => onChange('payment_arrangement', next)}
                hourlyRate={values.hourly_rate_pkr ?? ''}
                onHourlyRateChange={(next) => onChange('hourly_rate_pkr', next)}
                monthly8={values.monthly_rate_8h_pkr ?? ''}
                onMonthly8Change={(next) => onChange('monthly_rate_8h_pkr', next)}
                monthly12={values.monthly_rate_12h_pkr ?? ''}
                onMonthly12Change={(next) => onChange('monthly_rate_12h_pkr', next)}
                errors={errors}
                required={false}
            />

            <Field label="Replace CV (PDF/DOCX)" error={errors.cv}>
                {values.cv_url ? (
                    <a
                        href={values.cv_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="mb-2 inline-flex text-xs font-semibold text-sky-700 hover:text-sky-900"
                    >
                        View current CV
                    </a>
                ) : null}
                <input className={inputClass} type="file" name="cv" accept=".pdf,.doc,.docx,application/pdf" />
                <p className="mt-1 text-xs text-slate-500">{cvUploadHint(uploadLimits)}</p>
            </Field>

            <Field label="Replace Profile Photograph" error={errors.profile_photo}>
                {values.profile_photo_url ? (
                    <img
                        src={values.profile_photo_url}
                        alt=""
                        className="mb-2 size-16 rounded-xl object-cover ring-1 ring-slate-200"
                    />
                ) : null}
                <input
                    className={inputClass}
                    type="file"
                    name="profile_photo"
                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                />
                <p className="mt-1 text-xs text-slate-500">{imageUploadHint(uploadLimits)}</p>
            </Field>

            {(values.agreed_teacher_agreement_at ||
                values.agreed_no_private_solicitation_at ||
                values.agreed_info_accurate_at) && (
                <div className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    Agreements accepted at registration (read-only).
                </div>
            )}
        </div>
    );
}
