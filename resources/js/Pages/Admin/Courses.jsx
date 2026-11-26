import { Form, Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import StudentMultiSelect from '../../Components/StudentMultiSelect';
import {
    Badge,
    buttonClass,
    Field,
    inputClass,
    readonlyInputClass,
    PageHeader,
    Panel,
    RowAction,
    secondaryButtonClass,
    selectClass,
    timeInputClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

const WEEK_DAYS = [
    { id: 'mon', label: 'Mon' },
    { id: 'tue', label: 'Tue' },
    { id: 'wed', label: 'Wed' },
    { id: 'thu', label: 'Thu' },
    { id: 'fri', label: 'Fri' },
    { id: 'sat', label: 'Sat' },
    { id: 'sun', label: 'Sun' },
];

const DEFAULT_DAY_START = '16:00';
const DEFAULT_DAY_END = '18:00';

/** Keep in sync with config('nmf.min_class_duration_minutes'). */
const MIN_CLASS_DURATION_MINUTES = 30;

/** Keep in sync with config('nmf.max_class_duration_minutes'). */
const MAX_CLASS_DURATION_MINUTES = 180;

function normalizeTime(value) {
    if (typeof value !== 'string' || value.length < 5) {
        return '';
    }

    return value.slice(0, 5);
}

function timeToMinutes(value) {
    const time = normalizeTime(value);
    if (!/^\d{2}:\d{2}$/.test(time)) {
        return null;
    }

    const [hours, minutes] = time.split(':').map(Number);

    return hours * 60 + minutes;
}

/** True when end is earlier on the clock than start (e.g. 23:00 → 00:30). */
function endsNextDay(start, end) {
    const startMinutes = timeToMinutes(start);
    const endMinutes = timeToMinutes(end);

    if (startMinutes === null || endMinutes === null) {
        return false;
    }

    return endMinutes < startMinutes;
}

function durationMinutes(start, end) {
    const startMinutes = timeToMinutes(start);
    const endMinutes = timeToMinutes(end);

    if (startMinutes === null || endMinutes === null) {
        return null;
    }

    if (endMinutes === startMinutes) {
        return 0;
    }

    if (endMinutes > startMinutes) {
        return endMinutes - startMinutes;
    }

    return 24 * 60 - startMinutes + endMinutes;
}

function slotDurationIssue(start, end) {
    const duration = durationMinutes(start, end);

    if (duration === null) {
        return null;
    }

    if (duration === 0) {
        return 'End time must be after the start time.';
    }

    if (duration < MIN_CLASS_DURATION_MINUTES) {
        return `Classes must run at least ${MIN_CLASS_DURATION_MINUTES} minutes.`;
    }

    if (duration > MAX_CLASS_DURATION_MINUTES) {
        const hours = MAX_CLASS_DURATION_MINUTES / 60;
        const hoursLabel = Number.isInteger(hours) ? String(hours) : String(hours);

        return `This window is too long (max ${hoursLabel} hours). Check whether start/end are swapped.`;
    }

    return null;
}

function dayLabel(dayId) {
    return dayId.charAt(0).toUpperCase() + dayId.slice(1);
}

function slotsFromSchedule(schedule) {
    if (schedule?.time_slots?.length) {
        return schedule.time_slots.map((slot) => ({
            day: slot.day,
            start: (slot.start || DEFAULT_DAY_START).slice(0, 5),
            end: (slot.end || DEFAULT_DAY_END).slice(0, 5),
        }));
    }

    const days = schedule?.days_of_week?.length ? schedule.days_of_week : ['mon', 'tue', 'wed'];
    const start = (schedule?.start_time || DEFAULT_DAY_START).slice(0, 5);
    const end = (schedule?.end_time || DEFAULT_DAY_END).slice(0, 5);

    return days.map((day) => ({ day, start, end }));
}

function formatScheduleBadge(schedule) {
    if (!schedule?.is_active) {
        return null;
    }

    const slots = slotsFromSchedule(schedule);
    if (slots.length === 0) {
        return null;
    }

    const windows = [...new Set(slots.map((slot) => `${slot.start}–${slot.end}`))];
    if (windows.length === 1) {
        const days = slots.map((slot) => dayLabel(slot.day)).join('·');
        return `${days} ${windows[0]}`;
    }

    return slots.map((slot) => `${dayLabel(slot.day)} ${slot.start}–${slot.end}`).join(' · ');
}

function orderDaySlots(slots) {
    const order = WEEK_DAYS.map((day) => day.id);
    return [...slots].sort((a, b) => order.indexOf(a.day) - order.indexOf(b.day));
}

function TimetableFields({
    errors,
    daySlots,
    setDaySlots,
    isActive,
    setIsActive,
    defaults = {},
    googleMeetReady = false,
    localMeetDemo = false,
    meetRequired = false,
}) {
    const selectedDays = daySlots.map((slot) => slot.day);

    const toggleDay = (dayId) => {
        const removing = selectedDays.includes(dayId);

        setDaySlots((current) => {
            if (removing) {
                return current.filter((slot) => slot.day !== dayId);
            }

            return orderDaySlots([
                ...current,
                { day: dayId, start: DEFAULT_DAY_START, end: DEFAULT_DAY_END },
            ]);
        });
    };

    const updateSlotTime = (dayId, field, value) => {
        const normalized = normalizeTime(value);
        setDaySlots((current) =>
            current.map((slot) => (slot.day === dayId ? { ...slot, [field]: normalized } : slot)),
        );
    };

    const meetOptional =
        googleMeetReady || localMeetDemo || Boolean(defaults.meet_link) || !meetRequired;
    const slotError =
        errors.time_slots ||
        errors['time_slots.0.start'] ||
        errors['time_slots.0.end'] ||
        errors.days_of_week;

    return (
        <>
            {slotError ? (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-800">
                    {typeof slotError === 'string' ? slotError : 'Check class days and times.'}
                </div>
            ) : null}
            <Field label="Class days" error={errors.days_of_week}>
                <div className="grid w-full grid-cols-7 gap-1.5 sm:gap-2">
                    {WEEK_DAYS.map((day) => {
                        const selected = selectedDays.includes(day.id);
                        return (
                            <button
                                key={day.id}
                                type="button"
                                onClick={() => toggleDay(day.id)}
                                className={`w-full min-w-0 rounded-xl border px-0.5 py-2 text-center text-[11px] font-semibold leading-tight transition sm:px-1.5 sm:py-2.5 sm:text-sm ${
                                    selected
                                        ? 'border-violet-500 bg-violet-600 text-white shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700 hover:border-violet-300 hover:bg-violet-50/60'
                                }`}
                            >
                                {day.label}
                            </button>
                        );
                    })}
                </div>
            </Field>

            {daySlots.length > 0 ? (
                <div className="space-y-2">
                    <div className="text-sm font-medium text-slate-700">Time for each day</div>
                    {daySlots.map((slot, index) => {
                        const durationIssue = slotDurationIssue(slot.start, slot.end);
                        const overnightValid = endsNextDay(slot.start, slot.end) && !durationIssue;
                        const endError = errors[`time_slots.${index}.end`] || durationIssue;

                        return (
                            <div
                                key={slot.day}
                                className="min-w-0 space-y-1.5 rounded-xl border border-slate-200 bg-slate-50/60 p-2.5"
                            >
                                <div className="grid min-w-0 grid-cols-1 gap-2 @md:grid-cols-[4rem_minmax(0,1fr)_minmax(0,1fr)] @md:items-end">
                                    <div className="text-xs font-semibold uppercase tracking-wide text-slate-600 @md:pb-2">
                                        {dayLabel(slot.day)}
                                    </div>
                                    <div className="grid grid-cols-2 gap-2 @md:contents">
                                        <Field label="Start" error={errors[`time_slots.${index}.start`]}>
                                            <input
                                                className={`${timeInputClass} mt-0 rounded-xl`}
                                                type="time"
                                                required
                                                value={slot.start}
                                                onChange={(event) =>
                                                    updateSlotTime(slot.day, 'start', event.target.value)
                                                }
                                            />
                                        </Field>
                                        <div className="relative min-w-0">
                                            {overnightValid ? (
                                                <Badge
                                                    variant="slate"
                                                    className="pointer-events-none absolute right-0 top-0 z-10 px-1.5 py-0 text-[10px] font-semibold uppercase tracking-wide"
                                                >
                                                    Next day
                                                </Badge>
                                            ) : null}
                                            <Field label="End">
                                                <input
                                                    className={`${timeInputClass} mt-0 rounded-xl`}
                                                    type="time"
                                                    required
                                                    value={slot.end}
                                                    onChange={(event) =>
                                                        updateSlotTime(slot.day, 'end', event.target.value)
                                                    }
                                                    aria-label={
                                                        overnightValid
                                                            ? `End time for ${dayLabel(slot.day)}, ends the next calendar day`
                                                            : undefined
                                                    }
                                                />
                                            </Field>
                                        </div>
                                    </div>
                                </div>
                                {endError ? (
                                    <div className="grid grid-cols-2 gap-2 @md:grid-cols-[4rem_minmax(0,1fr)_minmax(0,1fr)]">
                                        <span className="hidden @md:block" aria-hidden="true" />
                                        <span aria-hidden="true" />
                                        <p className="text-pretty text-right text-xs font-medium leading-snug text-rose-600">
                                            {endError}
                                        </p>
                                    </div>
                                ) : null}
                            </div>
                        );
                    })}
                </div>
            ) : null}

            <input type="hidden" name="time_slots" value={JSON.stringify(daySlots)} />

            <div className="grid gap-3 @md:grid-cols-2">
                <Field label="Effective from" error={errors.effective_from}>
                    <input
                        className={inputClass}
                        type="date"
                        name="effective_from"
                        required
                        defaultValue={defaults.effective_from || new Date().toISOString().slice(0, 10)}
                    />
                </Field>
                <Field label="Ends on (optional)" error={errors.effective_until}>
                    <input
                        className={inputClass}
                        type="date"
                        name="effective_until"
                        defaultValue={defaults.effective_until || ''}
                    />
                </Field>
            </div>
            <Field label="Next-class Meet link (auto-rotated)" error={errors.meet_link}>
                {defaults.meet_link ? (
                    <input
                        className={readonlyInputClass}
                        type="url"
                        value={defaults.meet_link}
                        readOnly
                        tabIndex={-1}
                        aria-readonly="true"
                    />
                ) : (
                    <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                        {localMeetDemo
                            ? 'On this local server a Meet link is created automatically when you save (real Google Meet if available, otherwise a demo link).'
                            : googleMeetReady || meetOptional
                              ? 'No link yet — saving an active timetable will auto-create a Google Meet room for this course.'
                              : 'Google Meet is not configured. Configure API credentials so the portal can create course rooms automatically.'}
                    </p>
                )}
                <p className="mt-1 text-xs text-slate-500">
                    After each class ends, the portal restricts the old room and attaches a fresh Meet link. Students and
                    teachers should always join from the portal button.
                </p>
            </Field>
            <label className="flex items-start gap-2 text-sm text-slate-700">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    checked={isActive}
                    onChange={(event) => setIsActive(event.target.checked)}
                    className="mt-1 rounded border-slate-300 text-violet-700 focus:ring-violet-500"
                />
                <span>
                    <span className="font-medium">Timetable active</span>
                    <span className="mt-0.5 block text-xs text-slate-500">
                        Turn off to stop generating future weeks and cancel upcoming generated classes.
                    </span>
                </span>
            </label>
            {!isActive && <input type="hidden" name="is_active" value="0" />}
        </>
    );
}

function CourseCard({
    course,
    isHighlighted = false,
    onSchedule,
    onSplit,
    onEdit,
    onDelete,
}) {
    const [infoOpen, setInfoOpen] = useState(false);
    const scheduleBadge = formatScheduleBadge(course.weekly_schedule);

    const actions = (
        <>
            <RowAction as={Link} href={`/admin/courses/${course.id}/sessions`} tone="neutral">
                Session history
            </RowAction>
            <RowAction
                tone="violet"
                onClick={() => onSchedule(course)}
                title="Set recurring weekly days and times"
            >
                Timetable
            </RowAction>
            <RowAction
                tone="emerald"
                onClick={() => onSplit(course)}
                title="Create another cohort for this subject with a different teacher"
            >
                Split
            </RowAction>
            <RowAction tone="sky" onClick={() => onEdit(course)}>
                Edit
            </RowAction>
            <RowAction tone="danger" onClick={() => onDelete(course)}>
                Delete
            </RowAction>
        </>
    );

    return (
        <li
            className={`rounded-xl border bg-slate-50/50 p-4 sm:p-5 transition hover:bg-white hover:shadow-xs ${
                isHighlighted
                    ? 'border-sky-400 ring-2 ring-sky-400/20 bg-sky-50/30'
                    : 'border-slate-200/90 hover:border-sky-300'
            }`}
        >
            <div className="flex flex-col gap-3 md:flex-row md:items-start md:justify-between md:gap-4">
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="break-words text-base font-bold text-slate-900 sm:text-lg">{course.title}</h3>
                        <span className="text-xs font-medium text-slate-500">
                            with {course.teacher?.name ?? 'Unassigned'}
                        </span>
                    </div>

                    <RowAction
                        tone="sky"
                        className="mt-2 md:hidden"
                        onClick={() => setInfoOpen((open) => !open)}
                        aria-expanded={infoOpen}
                    >
                        {infoOpen ? 'Hide info' : 'View info'}
                    </RowAction>

                    <div className={`${infoOpen ? 'mt-3 block' : 'hidden'} md:mt-3 md:block`}>
                        {course.description ? (
                            <p className="mt-0 text-xs text-slate-600 line-clamp-3 break-words [overflow-wrap:anywhere] md:mt-0">
                                {course.description}
                            </p>
                        ) : null}

                        <div className={`flex flex-col items-stretch gap-1.5 text-xs ${course.description ? 'mt-3' : ''}`}>
                            <Badge variant="cyan" className="w-full justify-start sm:w-auto">
                                <span className="font-normal text-cyan-900">Instructor:</span>
                                <span className="font-bold text-cyan-950">{course.teacher?.name ?? 'Unassigned'}</span>
                            </Badge>
                            <Badge variant="slate" className="w-full justify-start sm:w-auto">
                                {course.sessions_count} {course.sessions_count === 1 ? 'class' : 'classes'} scheduled
                            </Badge>
                            <Badge variant="sky" className="w-full justify-start sm:w-auto">
                                {course.students?.length ?? 0}{' '}
                                {course.students?.length === 1 ? 'student' : 'students'} enrolled
                            </Badge>
                            {scheduleBadge ? (
                                <Badge variant="emerald" className="w-full justify-start sm:w-auto">
                                    {scheduleBadge}
                                </Badge>
                            ) : (
                                <Badge variant="gold" className="w-full justify-start sm:w-auto">
                                    No weekly timetable
                                </Badge>
                            )}
                        </div>

                        {course.students?.length > 0 ? (
                            <div className="mt-3.5 border-t border-slate-200/70 pt-3">
                                <div className="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    Enrolled Students ({course.students.length})
                                </div>
                                <div className="flex flex-wrap gap-1.5">
                                    {course.students.map((student) => (
                                        <span
                                            key={student.id}
                                            className="inline-flex items-center rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-700 shadow-2xs"
                                        >
                                            {student.name}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        ) : (
                            <div className="mt-3 pt-2 text-xs italic text-slate-400">No students enrolled yet</div>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-2 md:hidden">{actions}</div>
                <div className="hidden shrink-0 flex-col gap-2 md:flex">{actions}</div>
            </div>
        </li>
    );
}

function WeeklyTimetableForm({ course, onClose, googleMeetReady = false, localMeetDemo = false }) {
    const existing = course.weekly_schedule;
    const [daySlots, setDaySlots] = useState(() => slotsFromSchedule(existing));
    const [isActive, setIsActive] = useState(existing?.is_active !== false);

    return (
        <Panel className="border-violet-400 ring-2 ring-violet-500/20 bg-violet-50/20 shadow-md">
            <div className="mb-4 flex items-center justify-between border-b border-violet-100 pb-3">
                <div>
                    <div className="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-violet-700 bg-violet-100 px-2 py-0.5 rounded-full mb-1">
                        Weekly timetable
                    </div>
                    <h2 className="text-lg font-bold tracking-tight text-slate-900">{course.title}</h2>
                    <p className="text-xs text-slate-500">
                        Recurring days and times fill the calendar automatically. Meet links rotate after each class ends.
                    </p>
                </div>
                <button
                    type="button"
                    className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                    onClick={onClose}
                    title="Close timetable form"
                >
                    ✕
                </button>
            </div>
            <Form
                action={`/admin/courses/${course.id}/weekly-schedule`}
                method="put"
                className="space-y-4"
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
                onSuccess={onClose}
            >
                {({ errors, processing }) => (
                    <>
                        <TimetableFields
                            errors={errors}
                            daySlots={daySlots}
                            setDaySlots={setDaySlots}
                            isActive={isActive}
                            setIsActive={setIsActive}
                            googleMeetReady={googleMeetReady}
                            localMeetDemo={localMeetDemo}
                            meetRequired={isActive}
                            defaults={{
                                effective_from: existing?.effective_from || new Date().toISOString().slice(0, 10),
                                effective_until: existing?.effective_until || '',
                                meet_link: course.default_meet_link || '',
                            }}
                        />
                        <div className="flex items-center gap-3 pt-2">
                            <button className={`${buttonClass} flex-1`} disabled={processing || daySlots.length === 0}>
                                {processing ? 'Saving…' : 'Save & generate calendar'}
                            </button>
                            <button type="button" className={secondaryButtonClass} onClick={onClose}>
                                Cancel
                            </button>
                        </div>
                    </>
                )}
            </Form>
        </Panel>
    );
}

export default function Courses({
    courses,
    teachers,
    students,
    studentSubjectTitles = {},
    googleMeetReady = false,
    localMeetDemo = false,
}) {
    const [editing, setEditing] = useState(null);
    const [splitting, setSplitting] = useState(null);
    const [scheduling, setScheduling] = useState(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [createTitle, setCreateTitle] = useState('');
    const [editTitle, setEditTitle] = useState('');
    const [createPickerKey, setCreatePickerKey] = useState(0);
    const [createDaySlots, setCreateDaySlots] = useState(() =>
        ['mon', 'tue', 'wed'].map((day) => ({
            day,
            start: DEFAULT_DAY_START,
            end: DEFAULT_DAY_END,
        })),
    );
    const [createActive, setCreateActive] = useState(true);
    const [query, setQuery] = useState('');
    const [filterCourseId, setFilterCourseId] = useState('');
    const [filterTeacherId, setFilterTeacherId] = useState('');
    const [filterStudentId, setFilterStudentId] = useState('');

    useEffect(() => {
        setEditTitle(editing?.title || '');
    }, [editing]);

    const courseOptions = useMemo(() => {
        return [...courses]
            .map((course) => ({
                id: course.id,
                label: course.teacher?.name
                    ? `${course.title} — ${course.teacher.name}`
                    : course.title || `Course #${course.id}`,
            }))
            .sort((a, b) => a.label.localeCompare(b.label));
    }, [courses]);

    const instructorOptions = useMemo(() => {
        const byId = new Map();

        courses.forEach((course) => {
            if (!course.teacher_id || byId.has(course.teacher_id)) {
                return;
            }

            byId.set(course.teacher_id, {
                id: course.teacher_id,
                name: course.teacher?.name || `Teacher #${course.teacher_id}`,
            });
        });

        return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name));
    }, [courses]);

    const studentOptions = useMemo(() => {
        const byId = new Map();

        courses.forEach((course) => {
            (course.students || []).forEach((student) => {
                if (!student?.id || byId.has(student.id)) {
                    return;
                }

                byId.set(student.id, {
                    id: student.id,
                    name: student.name || `Student #${student.id}`,
                });
            });
        });

        return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name));
    }, [courses]);

    const filtersActive = Boolean(query.trim() || filterCourseId || filterTeacherId || filterStudentId);

    const filteredCourses = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return courses.filter((course) => {
            if (filterCourseId && String(course.id) !== String(filterCourseId)) {
                return false;
            }

            if (filterTeacherId && String(course.teacher_id || '') !== String(filterTeacherId)) {
                return false;
            }

            if (
                filterStudentId &&
                !(course.students || []).some((student) => String(student.id) === String(filterStudentId))
            ) {
                return false;
            }

            if (!needle) {
                return true;
            }

            const studentNames = (course.students || []).map((student) => student.name || '').join(' ');
            const haystack = `${course.title || ''} ${course.teacher?.name || ''} ${studentNames}`.toLowerCase();

            return haystack.includes(needle);
        });
    }, [courses, query, filterCourseId, filterTeacherId, filterStudentId]);

    const clearFilters = () => {
        setQuery('');
        setFilterCourseId('');
        setFilterTeacherId('');
        setFilterStudentId('');
    };

    const openCreate = () => {
        setEditing(null);
        setSplitting(null);
        setScheduling(null);
        setCreateOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('course-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const closeCreate = () => {
        setCreateOpen(false);
    };

    const startEdit = (course) => {
        setCreateOpen(false);
        setSplitting(null);
        setScheduling(null);
        setEditing(course);
        window.requestAnimationFrame(() => {
            document.getElementById('course-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const startSplit = (course) => {
        setCreateOpen(false);
        setEditing(null);
        setScheduling(null);
        setSplitting(course);
        window.requestAnimationFrame(() => {
            document.getElementById('course-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const startSchedule = (course) => {
        setCreateOpen(false);
        setEditing(null);
        setSplitting(null);
        setScheduling(course);
        window.requestAnimationFrame(() => {
            document.getElementById('course-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const deleteCourse = async (course) => {
        const ok = await confirmDialog({
            title: `Delete ${course.title}?`,
            message: `This removes the course for ${course.teacher?.name ?? 'this teacher'} and its scheduled classes. This cannot be undone.`,
            confirmLabel: 'Delete course',
            cancelLabel: 'Keep course',
            tone: 'danger',
        });

        if (!ok) {
            return;
        }

        if (editing?.id === course.id) {
            setEditing(null);
        }
        if (splitting?.id === course.id) {
            setSplitting(null);
        }
        if (scheduling?.id === course.id) {
            setScheduling(null);
        }

        router.delete(`/admin/courses/${course.id}`);
    };

    const splitTeachers = teachers.filter((teacher) => teacher.id !== splitting?.teacher_id);

    return (
        <AppLayout title="Courses">
            <PageHeader
                title="Course assignments"
                description="Create a course with its weekly timetable in one step. Meet links are created and rotated automatically; update days and times anytime from each course card."
                actions={
                    <button type="button" className={`${buttonClass} 2xl:hidden`} onClick={openCreate}>
                        Create course
                    </button>
                }
            />
            <div className="grid grid-cols-1 items-start gap-6 2xl:grid-cols-12 2xl:gap-8">
                <div className="min-w-0 2xl:col-span-5">
                    <Panel>
                        <div className="mb-5 flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div className="min-w-0">
                                <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg">Active courses</h2>
                                <p className="mt-0.5 text-sm text-slate-500">
                                    Split adds another teacher’s cohort for the same title — existing students stay put.
                                </p>
                            </div>
                            <span className="shrink-0 rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-sky-700 ring-1 ring-inset ring-sky-200/80">
                                {filtersActive ? `${filteredCourses.length} / ${courses.length}` : courses.length}
                            </span>
                        </div>

                        <div className="mb-4 space-y-3">
                            <input
                                className={`${inputClass} min-w-0`}
                                type="search"
                                placeholder="Search course, instructor, or student…"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                aria-label="Search courses"
                            />
                            <div className="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                <select
                                    className={`${selectClass} min-w-0 text-sm sm:col-span-2`}
                                    value={filterCourseId}
                                    onChange={(event) => setFilterCourseId(event.target.value)}
                                    aria-label="Filter by course"
                                >
                                    <option value="">All courses</option>
                                    {courseOptions.map((course) => (
                                        <option key={course.id} value={course.id}>
                                            {course.label}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    className={`${selectClass} min-w-0 text-sm`}
                                    value={filterTeacherId}
                                    onChange={(event) => setFilterTeacherId(event.target.value)}
                                    aria-label="Filter by instructor"
                                >
                                    <option value="">All instructors</option>
                                    {instructorOptions.map((teacher) => (
                                        <option key={teacher.id} value={teacher.id}>
                                            {teacher.name}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    className={`${selectClass} min-w-0 text-sm`}
                                    value={filterStudentId}
                                    onChange={(event) => setFilterStudentId(event.target.value)}
                                    aria-label="Filter by student"
                                >
                                    <option value="">All students</option>
                                    {studentOptions.map((student) => (
                                        <option key={student.id} value={student.id}>
                                            {student.name}
                                        </option>
                                    ))}
                                </select>
                                {filtersActive ? (
                                    <button
                                        type="button"
                                        className={`${secondaryButtonClass} min-w-0 sm:col-span-2`}
                                        onClick={clearFilters}
                                    >
                                        Clear filters
                                    </button>
                                ) : null}
                            </div>
                        </div>

                        <ul className="space-y-4">
                            {courses.length === 0 && (
                                <li className="py-12 text-center text-sm text-slate-500">
                                    No courses created yet. Use Create course to add your first one.
                                </li>
                            )}
                            {courses.length > 0 && filteredCourses.length === 0 && (
                                <li className="py-12 text-center text-sm text-slate-500">
                                    No courses match these filters.{' '}
                                    <button
                                        type="button"
                                        className="font-semibold text-sky-600 hover:text-sky-700"
                                        onClick={clearFilters}
                                    >
                                        Clear filters
                                    </button>
                                </li>
                            )}
                            {filteredCourses.map((course) => (
                                <CourseCard
                                    key={course.id}
                                    course={course}
                                    isHighlighted={
                                        editing?.id === course.id ||
                                        splitting?.id === course.id ||
                                        scheduling?.id === course.id
                                    }
                                    onSchedule={startSchedule}
                                    onSplit={startSplit}
                                    onEdit={startEdit}
                                    onDelete={deleteCourse}
                                />
                            ))}
                        </ul>
                    </Panel>
                </div>

                <div id="course-form-panel" className="2xl:col-span-7 min-w-0 space-y-6">
                    {scheduling && (
                        <WeeklyTimetableForm
                            key={scheduling.id}
                            course={scheduling}
                            onClose={() => setScheduling(null)}
                            googleMeetReady={googleMeetReady}
                            localMeetDemo={localMeetDemo}
                        />
                    )}

                    {splitting && (
                        <Panel key={`split-${splitting.id}`} className="border-emerald-400 ring-2 ring-emerald-500/20 bg-emerald-50/20 shadow-md">
                            <div className="mb-4 flex items-center justify-between border-b border-emerald-100 pb-3">
                                <div>
                                    <div className="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full mb-1">
                                        Split cohort
                                    </div>
                                    <h2 className="text-lg font-bold tracking-tight text-slate-900">
                                        Split: {splitting.title}
                                    </h2>
                                    <p className="text-xs text-slate-500">
                                        {splitting.teacher?.name ?? 'Current teacher'}’s students stay. Assign students who
                                        are not yet on {splitting.title}.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                                    onClick={() => setSplitting(null)}
                                    title="Close split form"
                                >
                                    ✕
                                </button>
                            </div>
                            <Form
                                action={`/admin/courses/${splitting.id}/split`}
                                method="post"
                                className="space-y-4"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}
                                onSuccess={() => setSplitting(null)}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Course title">
                                            <input className={inputClass} value={splitting.title} disabled readOnly />
                                        </Field>
                                        <Field label="New teacher" error={errors.teacher_id}>
                                            <select
                                                className={inputClass}
                                                name="teacher_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Select another instructor
                                                </option>
                                                {splitTeachers.map((teacher) => (
                                                    <option key={teacher.id} value={teacher.id}>
                                                        {teacher.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <Field label="Students for the new teacher" error={errors.student_ids}>
                                            <StudentMultiSelect
                                                key={`split-students-${splitting.id}`}
                                                students={students}
                                                error={errors.student_ids}
                                                blockedTitle={splitting.title}
                                                studentSubjectTitles={studentSubjectTitles}
                                            />
                                            <p className="mt-1.5 text-xs text-slate-500">
                                                Students already on {splitting.title} stay with their current teacher and
                                                are locked here.
                                            </p>
                                        </Field>
                                        <div className="flex items-center gap-3 pt-2">
                                            <button className={`${buttonClass} flex-1`} disabled={processing}>
                                                {processing ? 'Splitting…' : 'Create cohort & assign students'}
                                            </button>
                                            <button
                                                type="button"
                                                className={secondaryButtonClass}
                                                onClick={() => setSplitting(null)}
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    )}

                    {editing && (
                        <Panel key={`edit-${editing.id}`} className="border-sky-400 ring-2 ring-sky-500/20 bg-sky-50/20 shadow-md">
                            <div className="mb-4 flex items-center justify-between border-b border-sky-100 pb-3">
                                <div>
                                    <div className="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-sky-600 bg-sky-100 px-2 py-0.5 rounded-full mb-1">
                                        Editing Mode
                                    </div>
                                    <h2 className="text-lg font-bold tracking-tight text-slate-900">
                                        Edit: {editing.title}
                                    </h2>
                                    <p className="text-xs text-slate-500">Modify course assignments or details</p>
                                </div>
                                <button
                                    type="button"
                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                                    onClick={() => setEditing(null)}
                                    title="Close edit form"
                                >
                                    ✕
                                </button>
                            </div>
                            <Form
                                action={`/admin/courses/${editing.id}`}
                                method="put"
                                className="space-y-4"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}
                                onSuccess={() => setEditing(null)}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Course Title" error={errors.title}>
                                            <input
                                                className={inputClass}
                                                name="title"
                                                value={editTitle}
                                                onChange={(event) => setEditTitle(event.target.value)}
                                                required
                                            />
                                        </Field>
                                        <Field label="Course Description" error={errors.description}>
                                            <textarea
                                                className={inputClass}
                                                name="description"
                                                rows="3"
                                                defaultValue={editing.description || ''}
                                            />
                                        </Field>
                                        <Field label="Assigned Teacher" error={errors.teacher_id}>
                                            <select
                                                className={inputClass}
                                                name="teacher_id"
                                                defaultValue={editing.teacher_id}
                                                required
                                            >
                                                {teachers.map((teacher) => (
                                                    <option key={teacher.id} value={teacher.id}>
                                                        {teacher.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <Field label="Enrolled Students" error={errors.student_ids}>
                                            <StudentMultiSelect
                                                key={`edit-students-${editing.id}`}
                                                students={students}
                                                defaultSelectedIds={(editing.students || []).map((s) => s.id)}
                                                error={errors.student_ids}
                                                blockedTitle={editTitle}
                                                studentSubjectTitles={studentSubjectTitles}
                                                allowStudentIds={(editing.students || []).map((s) => s.id)}
                                            />
                                        </Field>
                                        <div className="flex items-center gap-3 pt-2">
                                            <button className={`${buttonClass} flex-1`} disabled={processing}>
                                                {processing ? 'Saving…' : 'Update Course'}
                                            </button>
                                            <button
                                                type="button"
                                                className={secondaryButtonClass}
                                                onClick={() => setEditing(null)}
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    )}

                    <Panel className={createOpen ? '' : 'hidden 2xl:block'}>
                        <div className="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 className="text-lg font-bold tracking-tight text-slate-900">Create Course & Assign</h2>
                                <p className="text-xs text-slate-500">
                                    New subject, teacher, students, and weekly timetable together. Split an existing class
                                    with Split on that course card.
                                </p>
                            </div>
                            {createOpen ? (
                                <button
                                    type="button"
                                    className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 2xl:hidden"
                                    onClick={closeCreate}
                                    aria-label="Close create form"
                                >
                                    ✕
                                </button>
                            ) : null}
                        </div>
                        <Form
                            action="/admin/courses"
                            method="post"
                            className="space-y-4"
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}
                            onSuccess={() => {
                                setCreateTitle('');
                                setCreateDaySlots(
                                    ['mon', 'tue', 'wed'].map((day) => ({
                                        day,
                                        start: DEFAULT_DAY_START,
                                        end: DEFAULT_DAY_END,
                                    })),
                                );
                                setCreateActive(true);
                                setCreatePickerKey((current) => current + 1);
                                setCreateOpen(false);
                            }}
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field label="Course Title" error={errors.title}>
                                        <input
                                            className={inputClass}
                                            name="title"
                                            placeholder="e.g. English"
                                            value={createTitle}
                                            onChange={(event) => setCreateTitle(event.target.value)}
                                            required
                                        />
                                    </Field>
                                    <Field label="Course Description" error={errors.description}>
                                        <textarea
                                            className={inputClass}
                                            name="description"
                                            rows="3"
                                            placeholder="Overview of the curriculum, goals, prerequisites..."
                                        />
                                    </Field>
                                    <Field
                                        label="Assigned Teacher"
                                        error={errors.teacher_id}
                                        className="space-y-1.5"
                                    >
                                        <select
                                            className={inputClass}
                                            name="teacher_id"
                                            required
                                            defaultValue=""
                                        >
                                            <option value="" disabled>
                                                Select an instructor
                                            </option>
                                            {teachers.map((teacher) => (
                                                <option key={teacher.id} value={teacher.id}>
                                                    {teacher.name}
                                                </option>
                                            ))}
                                        </select>
                                        <p className="text-xs text-slate-500">
                                            This teacher cannot have two courses with the same title.
                                        </p>
                                    </Field>
                                    <Field label="Enrolled Students" error={errors.student_ids}>
                                        <StudentMultiSelect
                                            key={`create-students-${createPickerKey}`}
                                            students={students}
                                            error={errors.student_ids}
                                            blockedTitle={createTitle}
                                            studentSubjectTitles={studentSubjectTitles}
                                        />
                                    </Field>
                                    <div className="border-t border-slate-100 pt-4">
                                        <div className="mb-3">
                                            <div className="text-sm font-semibold text-slate-900">Weekly timetable</div>
                                            <p className="text-xs text-slate-500">
                                                Required at create. Edit anytime later from the Timetable button.
                                            </p>
                                        </div>
                                        <div className="space-y-4">
                                            <TimetableFields
                                                key={`create-timetable-${createPickerKey}`}
                                                errors={errors}
                                                daySlots={createDaySlots}
                                                setDaySlots={setCreateDaySlots}
                                                isActive={createActive}
                                                setIsActive={setCreateActive}
                                                googleMeetReady={googleMeetReady}
                                                localMeetDemo={localMeetDemo}
                                                meetRequired={createActive}
                                            />
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <button
                                            className={`${buttonClass} flex-1`}
                                            disabled={processing || createDaySlots.length === 0}
                                        >
                                            {processing ? 'Creating…' : 'Create course & generate calendar'}
                                        </button>
                                        {createOpen ? (
                                            <button
                                                type="button"
                                                className={`${secondaryButtonClass} 2xl:hidden`}
                                                onClick={closeCreate}
                                            >
                                                Cancel
                                            </button>
                                        ) : null}
                                    </div>
                                </>
                            )}
                        </Form>
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
