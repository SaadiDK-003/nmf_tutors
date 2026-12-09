import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import DynamicCustomFields from './DynamicCustomFields';
import { cvUploadHint, imageUploadHint } from '../lib/uploadHints';
import OptionMultiSelect from './registration/OptionMultiSelect';
import OptionSearchSelect from './registration/OptionSearchSelect';
import PaymentArrangementFields from './registration/PaymentArrangementFields';
import CountryCityFields from './registration/CountryCityFields';
import StudentCascadeFields from './registration/StudentCascadeFields';
import TeacherAgreementsFields from './registration/TeacherAgreementsFields';
import TeacherAvailabilityPicker from './registration/TeacherAvailabilityPicker';
import { validateRequiredField } from '../lib/clearFormFieldError';
import { resolveTimezoneForCountry } from '../lib/countryTimezones';
import { isPhoneFieldName, sanitizeDigitsInput } from '../lib/inputFilters';
import PhoneInputWithCountry from './PhoneInputWithCountry';
import { Field, inputClass } from './ui';

/**
 * Renders public registration fields from the Super Admin form builder schema.
 */
export default function RegistrationFormFields({
    fields = [],
    errors = {},
    clearErrors,
    setError,
    liveValidation = false,
    catalogs = {
        subjects: [],
        qualifications: [],
        experience: [],
        curriculum_expertise: [],
        teaching_levels: [],
        tuition_support_types: [],
        timezones: [],
        taxonomy: [],
    },
    role = 'teacher',
    teacherAgreementPageUrl = '/teacher-agreement',
    teacherAgreementPdfUrl = '/docs/nmf-tutors-teacher-agreement.pdf',
    agreements = {
        agree_teacher_agreement: false,
        agree_no_private_solicitation: false,
        agree_info_accurate: false,
    },
    onAgreementsChange,
}) {
    const { uploadLimits } = usePage().props;
    const systemFields = fields.filter((field) => field.source === 'system');
    const customFields = fields.filter((field) => field.source === 'custom');

    const [subjects, setSubjects] = useState([]);
    const [subjectsOther, setSubjectsOther] = useState('');
    const [qualifications, setQualifications] = useState('');
    const [curriculum, setCurriculum] = useState([]);
    const [curriculumOther, setCurriculumOther] = useState('');
    const [teachingLevels, setTeachingLevels] = useState([]);
    const [experience, setExperience] = useState('');
    const [availability, setAvailability] = useState([]);
    const [paymentArrangement, setPaymentArrangement] = useState('');
    const [hourlyRate, setHourlyRate] = useState('');
    const [monthly8, setMonthly8] = useState('');
    const [monthly12, setMonthly12] = useState('');
    const [tuitionSupportTypes, setTuitionSupportTypes] = useState([]);
    const [preferredAvailability, setPreferredAvailability] = useState([]);
    const [timezone, setTimezone] = useState('');
    const [country, setCountry] = useState('');
    const [city, setCity] = useState('');
    const [localAgreements, setLocalAgreements] = useState({
        agree_teacher_agreement: false,
        agree_no_private_solicitation: false,
        agree_info_accurate: false,
    });

    const agreementValues = onAgreementsChange ? agreements : localAgreements;
    const handleAgreementChange =
        onAgreementsChange ??
        ((key, checked) => setLocalAgreements((current) => ({ ...current, [key]: checked })));

    const validator = { clearErrors, setError, errors, live: liveValidation };
    const touch = (name, value, options = {}) => validateRequiredField(validator, name, value, options);

    const programmeField = systemFields.find((field) => field.system_key === 'programme');
    const levelField = systemFields.find((field) => field.system_key === 'class_level');
    const studentSubjectsField = systemFields.find((field) => field.system_key === 'student_subjects');
    const countryField = systemFields.find((field) => field.system_key === 'country');
    const cityField = systemFields.find((field) => field.system_key === 'city');
    const locationAnchorKey = systemFields.find((field) => ['country', 'city'].includes(field.system_key))?.system_key;

    const cascadeKeys = new Set(['programme', 'class_level', 'student_subjects']);
    const otherSubjectSelected = subjects.includes('other');
    const otherCurriculumSelected = curriculum.includes('other');

    return (
        <>
            {role === 'student' && (programmeField || levelField || studentSubjectsField) ? (
                <StudentCascadeFields
                    taxonomy={catalogs.taxonomy ?? []}
                    subjectOptions={catalogs.subjects ?? []}
                    programmeField={programmeField}
                    levelField={levelField}
                    subjectsField={studentSubjectsField}
                    errors={errors}
                    clearErrors={clearErrors}
                    setError={setError}
                    liveValidation={liveValidation}
                />
            ) : null}

            {systemFields.map((field) => {
                const name = field.input_name || field.name;
                const required = field.is_required;
                const key = field.system_key || name;

                if (role === 'student' && cascadeKeys.has(key)) {
                    return null;
                }

                if (key === 'country' || key === 'city') {
                    if (!locationAnchorKey || key !== locationAnchorKey || (!countryField && !cityField)) {
                        return null;
                    }

                    return (
                        <CountryCityFields
                            key="country-city"
                            countryField={countryField}
                            cityField={cityField}
                            errors={errors}
                            country={country}
                            city={city}
                            onCountryChange={(next) => {
                                setCountry(next);
                                setCity('');
                                const nextTimezone = resolveTimezoneForCountry(next, '');
                                setTimezone(nextTimezone);
                                touch('country', next, {
                                    required: Boolean(countryField?.is_required),
                                    label: countryField?.label,
                                });
                                touch('city', '', {
                                    required: Boolean(cityField?.is_required),
                                    label: cityField?.label,
                                });
                                if (nextTimezone) {
                                    touch('timezone', nextTimezone, { required: true, label: 'Time Zone' });
                                }
                            }}
                            onCityChange={(next) => {
                                setCity(next);
                                const nextTimezone = resolveTimezoneForCountry(country, next);
                                setTimezone(nextTimezone);
                                touch('city', next, {
                                    required: Boolean(cityField?.is_required),
                                    label: cityField?.label,
                                });
                                if (nextTimezone) {
                                    touch('timezone', nextTimezone, { required: true, label: 'Time Zone' });
                                }
                            }}
                        />
                    );
                }

                if (key === 'subjects' && role === 'teacher') {
                    return (
                        <div key={field.form_field_id || name} className="sm:col-span-2 space-y-3">
                            <Field label={field.label} error={errors.subjects || errors['subjects.0']}>
                                <OptionMultiSelect
                                    name="subjects"
                                    options={catalogs.subjects ?? []}
                                    value={subjects}
                                    onChange={(next) => {
                                        setSubjects(next);
                                        touch('subjects', next, { required, label: field.label });
                                    }}
                                    required={required}
                                    placeholder="Type to search subjects…"
                                />
                            </Field>
                            {otherSubjectSelected ? (
                                <Field label="Other subject (please specify)" error={errors.subjects_other}>
                                    <input
                                        className={inputClass}
                                        type="text"
                                        name="subjects_other"
                                        value={subjectsOther}
                                        onChange={(event) => setSubjectsOther(event.target.value)}
                                        required
                                        placeholder="Describe the other subject"
                                    />
                                </Field>
                            ) : null}
                        </div>
                    );
                }

                if (key === 'qualifications') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.qualifications}
                            className="sm:col-span-2"
                        >
                            <OptionSearchSelect
                                name="qualifications"
                                options={catalogs.qualifications ?? []}
                                value={qualifications}
                                onChange={(next) => {
                                    setQualifications(next);
                                    touch('qualifications', next, { required, label: field.label });
                                }}
                                required={required}
                                placeholder="Search qualification…"
                            />
                        </Field>
                    );
                }

                if (key === 'curriculum_expertise') {
                    return (
                        <div key={field.form_field_id || name} className="sm:col-span-2 space-y-3">
                            <Field
                                label={field.label}
                                error={errors.curriculum_expertise || errors['curriculum_expertise.0']}
                            >
                                <OptionMultiSelect
                                    name="curriculum_expertise"
                                    options={catalogs.curriculum_expertise ?? []}
                                    value={curriculum}
                                    onChange={(next) => {
                                        setCurriculum(next);
                                        touch('curriculum_expertise', next, { required, label: field.label });
                                    }}
                                    required={required}
                                    placeholder="Type to search curricula…"
                                />
                            </Field>
                            {otherCurriculumSelected ? (
                                <Field label="Other curriculum (please specify)" error={errors.curriculum_other}>
                                    <input
                                        className={inputClass}
                                        type="text"
                                        name="curriculum_other"
                                        value={curriculumOther}
                                        onChange={(event) => setCurriculumOther(event.target.value)}
                                        required
                                        placeholder="Describe the other curriculum"
                                    />
                                </Field>
                            ) : null}
                        </div>
                    );
                }

                if (key === 'teaching_levels') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.teaching_levels || errors['teaching_levels.0']}
                            className="sm:col-span-2"
                        >
                            <OptionMultiSelect
                                name="teaching_levels"
                                options={catalogs.teaching_levels ?? []}
                                value={teachingLevels}
                                onChange={(next) => {
                                    setTeachingLevels(next);
                                    touch('teaching_levels', next, { required, label: field.label });
                                }}
                                required={required}
                                placeholder="Type to search teaching levels…"
                            />
                        </Field>
                    );
                }

                if (key === 'experience') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.experience}
                            className="sm:col-span-2"
                        >
                            <OptionSearchSelect
                                name="experience"
                                options={catalogs.experience ?? []}
                                value={experience}
                                onChange={(next) => {
                                    setExperience(next);
                                    touch('experience', next, { required, label: field.label });
                                }}
                                required={required}
                                placeholder="Search experience…"
                            />
                        </Field>
                    );
                }

                if (key === 'availability') {
                    // Nested slot errors (availability.N.end) render under each slot in the picker.
                    // Only show a Field-level message for the bag key itself (e.g. required).
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.availability || null}
                            className="sm:col-span-2"
                        >
                            <TeacherAvailabilityPicker
                                name="availability"
                                value={availability}
                                errors={errors}
                                onChange={(next) => {
                                    setAvailability(next);
                                    touch('availability', next, { required, label: field.label });
                                }}
                            />
                        </Field>
                    );
                }

                if (key === 'payment_arrangement') {
                    return (
                        <PaymentArrangementFields
                            key={field.form_field_id || name}
                            arrangement={paymentArrangement}
                            onArrangementChange={(next) => {
                                setPaymentArrangement(next);
                                touch('payment_arrangement', next, { required, label: 'payment arrangement' });
                            }}
                            hourlyRate={hourlyRate}
                            onHourlyRateChange={(next) => {
                                setHourlyRate(next);
                                touch('hourly_rate_pkr', next, { required: true, label: 'hourly rate pkr' });
                            }}
                            monthly8={monthly8}
                            onMonthly8Change={(next) => {
                                setMonthly8(next);
                                touch('monthly_rate_8h_pkr', next, {
                                    required: String(monthly12 ?? '').trim() === '',
                                    label: 'monthly rate 8h pkr',
                                });
                            }}
                            monthly12={monthly12}
                            onMonthly12Change={(next) => {
                                setMonthly12(next);
                                touch('monthly_rate_12h_pkr', next, {
                                    required: String(monthly8 ?? '').trim() === '',
                                    label: 'monthly rate 12h pkr',
                                });
                            }}
                            errors={errors}
                            required={required}
                        />
                    );
                }

                if (key === 'teacher_agreements') {
                    return (
                        <TeacherAgreementsFields
                            key={field.form_field_id || name}
                            agreementPageUrl={teacherAgreementPageUrl}
                            agreementPdfUrl={teacherAgreementPdfUrl}
                            values={agreementValues}
                            onChange={(keyName, checked) => {
                                handleAgreementChange(keyName, checked);
                                touch(keyName, checked, { required: true });
                            }}
                            errors={errors}
                        />
                    );
                }

                if (key === 'parent_name') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors[name]}
                            className="sm:col-span-2"
                        >
                            <input
                                className={inputClass}
                                type="text"
                                name={name}
                                required={required}
                                autoComplete="name"
                            />
                        </Field>
                    );
                }

                if (key === 'tuition_support_types') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.tuition_support_types || errors['tuition_support_types.0']}
                        >
                            <OptionMultiSelect
                                name="tuition_support_types"
                                options={catalogs.tuition_support_types ?? []}
                                value={tuitionSupportTypes}
                                onChange={(next) => {
                                    setTuitionSupportTypes(next);
                                    touch('tuition_support_types', next, { required, label: field.label });
                                }}
                                required={required}
                                placeholder="Type to search support types…"
                            />
                        </Field>
                    );
                }

                if (key === 'preferred_availability') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.preferred_availability || null}
                            className="sm:col-span-2"
                        >
                            <div className="pt-2">
                                <TeacherAvailabilityPicker
                                    name="preferred_availability"
                                    value={preferredAvailability}
                                    errors={errors}
                                    onChange={(next) => {
                                        setPreferredAvailability(next);
                                        touch('preferred_availability', next, { required, label: field.label });
                                    }}
                                />
                            </div>
                        </Field>
                    );
                }

                if (key === 'timezone') {
                    // Auto-filled from country/browser; keep submitting but hide from applicants.
                    return <input key={field.form_field_id || name} type="hidden" name="timezone" value={timezone} />;
                }

                if (key === 'additional_requirements') {
                    return (
                        <Field
                            key={field.form_field_id || name}
                            label={field.label}
                            error={errors.additional_requirements}
                            className="sm:col-span-2"
                        >
                            <textarea
                                className={inputClass}
                                name="additional_requirements"
                                rows={3}
                                required={required}
                            />
                        </Field>
                    );
                }

                if (key === 'cv') {
                    return (
                        <Field key={field.form_field_id || name} label={field.label} error={errors.cv}>
                            <input
                                className={inputClass}
                                type="file"
                                name="cv"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                required={required}
                            />
                            <p className="mt-1 text-xs text-slate-500">{cvUploadHint(uploadLimits)}</p>
                        </Field>
                    );
                }

                if (key === 'profile_photo') {
                    return (
                        <Field key={field.form_field_id || name} label={field.label} error={errors.profile_photo}>
                            <input
                                className={inputClass}
                                type="file"
                                name="profile_photo"
                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                required={required}
                            />
                            <p className="mt-1 text-xs text-slate-500">{imageUploadHint(uploadLimits)}</p>
                        </Field>
                    );
                }

                if (field.type === 'textarea') {
                    return (
                        <Field key={field.form_field_id || name} label={field.label} error={errors[name]}>
                            <textarea className={inputClass} name={name} rows={3} required={required} />
                        </Field>
                    );
                }

                const isAge = name === 'age' || field.type === 'number';
                const isPhone = field.type === 'tel' || isPhoneFieldName(name);

                if (isPhone) {
                    return (
                        <Field key={field.form_field_id || name} label={field.label} error={errors[name]} htmlFor={name}>
                            <PhoneInputWithCountry name={name} id={name} required={required} />
                        </Field>
                    );
                }

                return (
                    <Field key={field.form_field_id || name} label={field.label} error={errors[name]}>
                        <input
                            className={inputClass}
                            type={
                                field.type === 'password'
                                    ? 'password'
                                    : field.type === 'email'
                                      ? 'email'
                                      : isAge
                                        ? 'text'
                                        : 'text'
                            }
                            name={name}
                            required={required}
                            inputMode={isAge ? 'numeric' : undefined}
                            pattern={isAge ? '[0-9]*' : undefined}
                            maxLength={isAge && name === 'age' ? 3 : undefined}
                            autoComplete={
                                name === 'email'
                                    ? 'email'
                                    : name === 'password'
                                      ? 'new-password'
                                      : name === 'password_confirmation'
                                        ? 'new-password'
                                        : name === 'name'
                                          ? 'name'
                                          : name === 'city'
                                            ? 'address-level2'
                                            : name === 'country'
                                              ? 'country-name'
                                              : undefined
                            }
                            onBeforeInput={(event) => {
                                if (!event.data) {
                                    return;
                                }
                                if (isAge && /\D/.test(event.data)) {
                                    event.preventDefault();
                                }
                            }}
                            onInput={(event) => {
                                if (isAge) {
                                    event.target.value = sanitizeDigitsInput(event.target.value);
                                }
                            }}
                            onPaste={(event) => {
                                if (!isAge) {
                                    return;
                                }
                                event.preventDefault();
                                const pasted = event.clipboardData?.getData('text') ?? '';
                                const next = sanitizeDigitsInput(pasted);
                                const input = event.currentTarget;
                                const start = input.selectionStart ?? input.value.length;
                                const end = input.selectionEnd ?? input.value.length;
                                input.value = `${input.value.slice(0, start)}${next}${input.value.slice(end)}`;
                            }}
                        />
                    </Field>
                );
            })}

            <div className="sm:col-span-2">
                <DynamicCustomFields fields={customFields} errors={errors} />
            </div>
        </>
    );
}
