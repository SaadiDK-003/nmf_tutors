import { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { lockBodyScroll } from '../lib/scrollLock';
import PhoneInputWithCountry from './PhoneInputWithCountry';
import OptionMultiSelect from './registration/OptionMultiSelect';
import OptionSearchSelect from './registration/OptionSearchSelect';
import { buttonClass, Field, inputClass, secondaryButtonClass } from './ui';

const WHATSAPP_NUMBER = '923143778662';
const OTHER_VALUE = 'other';

const blank = {
    name: '',
    curriculumId: '',
    curriculumOther: '',
    gradeId: '',
    gradeOther: '',
    subjects: [],
    subjectOther: '',
};

function withOtherOption(options) {
    const hasOther = options.some(
        (option) =>
            String(option.value).toLowerCase() === OTHER_VALUE ||
            String(option.label).toLowerCase() === 'other',
    );

    if (hasOther) {
        return options;
    }

    return [...options, { value: OTHER_VALUE, label: 'Other' }];
}

function isOtherSelection(value, options) {
    if (!value) {
        return false;
    }

    if (String(value).toLowerCase() === OTHER_VALUE) {
        return true;
    }

    const selected = options.find((option) => String(option.value) === String(value));

    return selected ? String(selected.label).toLowerCase() === 'other' : false;
}

function resolveLabel(value, options, otherText) {
    if (isOtherSelection(value, options)) {
        return otherText.trim();
    }

    return options.find((option) => String(option.value) === String(value))?.label ?? '';
}

function resolveSubjectLabels(values, options, otherText) {
    return values
        .map((value) => resolveLabel(value, options, otherText))
        .map((label) => label.trim())
        .filter(Boolean)
        .join(', ');
}

function buildWhatsAppUrl({ name, whatsapp, curriculum, grade, subject }) {
    const lines = [
        'Hello NMF Tutors — I would like to book a free demo class.',
        '',
        `Name: ${name.trim()}`,
        `WhatsApp: ${whatsapp.trim()}`,
        `Curriculum: ${curriculum.trim()}`,
        `Grade / Class: ${grade.trim()}`,
        `Subject: ${subject.trim()}`,
    ];

    return `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(lines.join('\n'))}`;
}

export default function BookDemoModal({
    open,
    onClose,
    catalogs = { taxonomy: [], subjects: [] },
}) {
    const closeButtonRef = useRef(null);
    const [form, setForm] = useState(blank);
    const [phoneKey, setPhoneKey] = useState(0);

    const taxonomy = catalogs.taxonomy ?? [];
    const globalSubjects = catalogs.subjects ?? [];

    const curriculumOptions = useMemo(
        () =>
            withOtherOption(
                taxonomy.map((programme) => ({
                    value: String(programme.id),
                    label: programme.name,
                })),
            ),
        [taxonomy],
    );

    const selectedProgramme = useMemo(
        () => taxonomy.find((item) => String(item.id) === String(form.curriculumId)),
        [taxonomy, form.curriculumId],
    );

    const gradeOptions = useMemo(() => {
        if (!form.curriculumId || isOtherSelection(form.curriculumId, curriculumOptions)) {
            return withOtherOption([]);
        }

        return withOtherOption(
            (selectedProgramme?.levels ?? []).map((level) => ({
                value: String(level.id),
                label: level.name,
            })),
        );
    }, [form.curriculumId, selectedProgramme, curriculumOptions]);

    const selectedLevel = useMemo(
        () => (selectedProgramme?.levels ?? []).find((level) => String(level.id) === String(form.gradeId)),
        [selectedProgramme, form.gradeId],
    );

    const subjectOptions = useMemo(() => {
        if (!form.gradeId || isOtherSelection(form.gradeId, gradeOptions)) {
            return withOtherOption(
                globalSubjects.map((subject) => ({
                    value: subject.value,
                    label: subject.label,
                })),
            );
        }

        const levelSubjects = selectedLevel?.subjects ?? [];

        if (levelSubjects.length > 0) {
            return withOtherOption(
                levelSubjects.map((subject) => ({
                    value: subject.value,
                    label: subject.label,
                })),
            );
        }

        return withOtherOption(
            globalSubjects.map((subject) => ({
                value: subject.value,
                label: subject.label,
            })),
        );
    }, [form.gradeId, gradeOptions, selectedLevel, globalSubjects]);

    const curriculumIsOther = isOtherSelection(form.curriculumId, curriculumOptions);
    const gradeIsOther = isOtherSelection(form.gradeId, gradeOptions);
    const subjectIsOther = form.subjects.some((value) => isOtherSelection(value, subjectOptions));

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const unlockScroll = lockBodyScroll();
        const onKey = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', onKey);
        queueMicrotask(() => closeButtonRef.current?.focus());

        return () => {
            unlockScroll();
            window.removeEventListener('keydown', onKey);
        };
    }, [open, onClose]);

    if (typeof document === 'undefined') {
        return null;
    }

    const patch = (updates) => {
        setForm((current) => ({ ...current, ...updates }));
    };

    const submit = (event) => {
        event.preventDefault();

        const whatsapp = String(new FormData(event.currentTarget).get('whatsapp') ?? '').trim();

        if (!whatsapp || form.subjects.length === 0) {
            return;
        }

        const curriculum = resolveLabel(form.curriculumId, curriculumOptions, form.curriculumOther);
        const grade = resolveLabel(form.gradeId, gradeOptions, form.gradeOther);
        const subject = resolveSubjectLabels(form.subjects, subjectOptions, form.subjectOther);

        if (!subject) {
            return;
        }

        window.open(
            buildWhatsAppUrl({
                name: form.name,
                whatsapp,
                curriculum,
                grade,
                subject,
            }),
            '_blank',
            'noopener,noreferrer',
        );
        setForm(blank);
        setPhoneKey((current) => current + 1);
        onClose();
    };

    return createPortal(
        <div
            className={`fixed inset-0 z-[310] flex items-center justify-center p-4 sm:p-6 ${open ? '' : 'hidden'}`}
            role="presentation"
            aria-hidden={!open}
        >
            <div className="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]" />

            <div
                role="dialog"
                aria-modal={open ? 'true' : undefined}
                aria-labelledby="book-demo-title"
                aria-describedby="book-demo-desc"
                data-scroll-lock-scrollable
                className="relative z-10 max-h-[min(90vh,44rem)] w-full max-w-md overflow-x-hidden overflow-y-auto overscroll-contain touch-pan-y rounded-2xl border border-slate-200 bg-white shadow-[0_32px_80px_-28px_rgba(15,23,42,0.55)] [scrollbar-gutter:stable]"
            >
                <div className="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-slate-100 bg-white px-5 py-4">
                    <div className="min-w-0 pt-0.5">
                        <h2 id="book-demo-title" className="font-display text-lg font-semibold tracking-tight text-slate-900">
                            Book a free Demo
                        </h2>
                        <p id="book-demo-desc" className="mt-1 text-sm leading-relaxed text-slate-600">
                            Tell us a little about the student and we&apos;ll continue on WhatsApp.
                        </p>
                    </div>
                    <button
                        ref={closeButtonRef}
                        type="button"
                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close dialog"
                        onClick={onClose}
                    >
                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor" aria-hidden>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onSubmit={submit} className="space-y-3.5 px-5 py-5">
                    <Field label="Name">
                        <input
                            className={inputClass}
                            name="name"
                            value={form.name}
                            onChange={(event) => patch({ name: event.target.value })}
                            placeholder="Student or parent name"
                            required
                            autoComplete="name"
                        />
                    </Field>

                    <Field label="WhatsApp Number" htmlFor="book-demo-whatsapp">
                        <PhoneInputWithCountry
                            key={phoneKey}
                            name="whatsapp"
                            id="book-demo-whatsapp"
                            required
                        />
                    </Field>

                    <Field label="Curriculum">
                        <OptionSearchSelect
                            name="curriculum_id"
                            options={curriculumOptions}
                            value={form.curriculumId}
                            onChange={(next) =>
                                patch({
                                    curriculumId: next,
                                    curriculumOther: '',
                                    gradeId: '',
                                    gradeOther: '',
                                    subjects: [],
                                    subjectOther: '',
                                })
                            }
                            required
                            placeholder="Search curriculum…"
                        />
                    </Field>
                    {curriculumIsOther ? (
                        <Field label="Other curriculum (please specify)">
                            <input
                                className={inputClass}
                                name="curriculum_other"
                                value={form.curriculumOther}
                                onChange={(event) => patch({ curriculumOther: event.target.value })}
                                placeholder="Describe the curriculum"
                                required
                            />
                        </Field>
                    ) : null}

                    <Field label="Grade / Class">
                        <OptionSearchSelect
                            name="grade_id"
                            options={gradeOptions}
                            value={form.gradeId}
                            onChange={(next) =>
                                patch({
                                    gradeId: next,
                                    gradeOther: '',
                                    subjects: [],
                                    subjectOther: '',
                                })
                            }
                            required
                            disabled={!form.curriculumId}
                            placeholder={
                                form.curriculumId ? 'Search grade / class…' : 'Select a curriculum first'
                            }
                        />
                    </Field>
                    {gradeIsOther ? (
                        <Field label="Other grade / class (please specify)">
                            <input
                                className={inputClass}
                                name="grade_other"
                                value={form.gradeOther}
                                onChange={(event) => patch({ gradeOther: event.target.value })}
                                placeholder="Describe the grade or class"
                                required
                            />
                        </Field>
                    ) : null}

                    <Field label="Subjects">
                        <OptionMultiSelect
                            name="subjects"
                            options={subjectOptions}
                            value={form.subjects}
                            onChange={(next) =>
                                setForm((current) => ({
                                    ...current,
                                    subjects: next,
                                    subjectOther: next.some((value) => isOtherSelection(value, subjectOptions))
                                        ? current.subjectOther
                                        : '',
                                }))
                            }
                            required
                            disabled={!form.gradeId}
                            placeholder={form.gradeId ? 'Search subjects…' : 'Select a grade / class first'}
                        />
                    </Field>
                    {subjectIsOther ? (
                        <Field label="Other subject (please specify)">
                            <input
                                className={inputClass}
                                name="subject_other"
                                value={form.subjectOther}
                                onChange={(event) => patch({ subjectOther: event.target.value })}
                                placeholder="Describe the subject"
                                required
                            />
                        </Field>
                    ) : null}

                    <div className="flex flex-wrap gap-2 pt-1">
                        <button type="submit" className={`${buttonClass} flex-1 justify-center py-3`}>
                            Continue on WhatsApp
                        </button>
                        <button type="button" className={secondaryButtonClass} onClick={onClose}>
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>,
        document.body,
    );
}
