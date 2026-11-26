import { useMemo, useState } from 'react';
import { clearErrorsFor, validateRequiredField } from '../../lib/clearFormFieldError';
import { Field, inputClass } from '../ui';
import OptionMultiSelect from './OptionMultiSelect';
import OptionSearchSelect from './OptionSearchSelect';

const OTHER_LEVEL_VALUE = '__other__';

export default function StudentCascadeFields({
    taxonomy = [],
    subjectOptions = [],
    programmeField,
    levelField,
    subjectsField,
    errors = {},
    clearErrors,
    setError,
    liveValidation = false,
}) {
    const [programmeId, setProgrammeId] = useState('');
    const [levelId, setLevelId] = useState('');
    const [levelOther, setLevelOther] = useState('');
    const [subjects, setSubjects] = useState([]);
    const [subjectsOther, setSubjectsOther] = useState('');
    const [curriculumOther, setCurriculumOther] = useState('');

    const programmes = taxonomy.map((programme) => ({
        value: String(programme.id),
        label: programme.name,
    }));

    const selectedProgramme = useMemo(
        () => taxonomy.find((item) => String(item.id) === String(programmeId)),
        [taxonomy, programmeId],
    );

    const levelOptions = useMemo(() => {
        const options = (selectedProgramme?.levels ?? []).map((level) => ({
            value: String(level.id),
            label: level.name,
        }));

        if (options.length === 0 && !programmeId) {
            return options;
        }

        if (!options.some((option) => option.label.toLowerCase() === 'other')) {
            options.push({ value: OTHER_LEVEL_VALUE, label: 'Other' });
        }

        return options;
    }, [selectedProgramme, programmeId]);

    const isOtherCurriculum = selectedProgramme?.name?.toLowerCase() === 'other';
    const isOtherLevel = levelId === OTHER_LEVEL_VALUE;
    const otherSubjectSelected = subjects.includes('other');
    const validator = { clearErrors, setError, errors, live: liveValidation };
    const touch = (name, value, options = {}) => validateRequiredField(validator, name, value, options);

    return (
        <div className="contents">
            {programmeField ? (
                <Field label={programmeField.label} error={errors.programme_id || errors.programme}>
                    <OptionSearchSelect
                        name="programme_id"
                        options={programmes}
                        value={programmeId}
                        onChange={(next) => {
                            setProgrammeId(next);
                            setLevelId('');
                            setLevelOther('');
                            setCurriculumOther('');
                            touch('programme_id', next, {
                                required: programmeField.is_required,
                                label: programmeField.label,
                            });
                            clearErrorsFor(
                                clearErrors,
                                errors,
                                'programme',
                                'level_id',
                                'class_level',
                                'level_other',
                                'curriculum_other',
                            );
                        }}
                        required={programmeField.is_required}
                        placeholder="Search curriculum / programme…"
                    />
                </Field>
            ) : null}

            {isOtherCurriculum ? (
                <Field label="Other curriculum (please specify)" error={errors.curriculum_other} className="sm:col-span-2">
                    <input
                        className={inputClass}
                        type="text"
                        name="curriculum_other"
                        value={curriculumOther}
                        onChange={(event) => setCurriculumOther(event.target.value)}
                        required
                        placeholder="Describe the curriculum"
                    />
                </Field>
            ) : null}

            {levelField ? (
                <Field label={levelField.label} error={errors.level_id || errors.class_level || errors.level_other}>
                    <OptionSearchSelect
                        name={isOtherLevel ? undefined : 'level_id'}
                        options={levelOptions}
                        value={levelId}
                        onChange={(next) => {
                            setLevelId(next);
                            if (next !== OTHER_LEVEL_VALUE) {
                                setLevelOther('');
                            }
                            touch('level_id', next === OTHER_LEVEL_VALUE ? 'other' : next, {
                                required: levelField.is_required,
                                label: levelField.label,
                            });
                            clearErrorsFor(clearErrors, errors, 'level_other');
                        }}
                        required={levelField.is_required}
                        disabled={!programmeId}
                        placeholder={programmeId ? 'Search class / level…' : 'Select a curriculum first'}
                    />
                    {isOtherLevel ? <input type="hidden" name="level_other_selected" value="1" /> : null}
                </Field>
            ) : null}

            {isOtherLevel ? (
                <Field label="Other class / level (please specify)" error={errors.level_other} className="sm:col-span-2">
                    <input
                        className={inputClass}
                        type="text"
                        name="level_other"
                        value={levelOther}
                        onChange={(event) => {
                            setLevelOther(event.target.value);
                            touch('level_other', event.target.value, {
                                required: true,
                                label: 'Other class / level',
                            });
                        }}
                        required
                        placeholder="Describe the class or level"
                    />
                </Field>
            ) : null}

            {subjectsField ? (
                <div className="sm:col-span-2 space-y-3">
                    <Field label={subjectsField.label} error={errors.subjects || errors['subjects.0']}>
                        <OptionMultiSelect
                            name="subjects"
                            options={subjectOptions}
                            value={subjects}
                            onChange={(next) => {
                                setSubjects(next);
                                touch('subjects', next, {
                                    required: subjectsField.is_required,
                                    label: subjectsField.label,
                                });
                            }}
                            required={subjectsField.is_required}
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
            ) : null}
        </div>
    );
}
