import { router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import ExportToolbar from '../../Components/ExportToolbar';
import {
    Badge,
    EmptyState,
    Field,
    ListRow,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    Stat,
    buttonClass,
    inputClass,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';

function formatDay(value) {
    if (!value) {
        return '—';
    }

    try {
        return new Date(`${value}T12:00:00`).toLocaleDateString(undefined, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
        });
    } catch {
        return value;
    }
}

function formatRangeLabel(range) {
    if (!range?.from || !range?.to) {
        return 'Last 30 days';
    }

    try {
        const from = new Date(`${range.from}T12:00:00`).toLocaleDateString(undefined, {
            month: 'short',
            day: 'numeric',
        });
        const to = new Date(`${range.to}T12:00:00`).toLocaleDateString(undefined, {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });

        return `${from} – ${to}`;
    } catch {
        return `${range.from} → ${range.to}`;
    }
}

function formatSessionWhen(value) {
    if (!value) {
        return '—';
    }

    try {
        return new Date(value).toLocaleString(undefined, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return value;
    }
}

function defaultFrom() {
    const date = new Date();
    date.setDate(date.getDate() - 29);
    return date.toISOString().slice(0, 10);
}

function defaultTo() {
    return new Date().toISOString().slice(0, 10);
}

function percentBar({ present = 0, late = 0, absent = 0, excused = 0, total = 0 }) {
    if (total <= 0) {
        return null;
    }

    const share = (value) => `${Math.max(0, (value / total) * 100)}%`;

    return (
        <div
            className="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
            title={`Present ${present} · Late ${late} · Absent ${absent} · Excused ${excused}`}
        >
            <span className="bg-emerald-500" style={{ width: share(present) }} />
            <span className="bg-amber-400" style={{ width: share(late) }} />
            <span className="bg-rose-500" style={{ width: share(absent) }} />
            <span className="bg-slate-400" style={{ width: share(excused) }} />
        </div>
    );
}

function Insight({ children }) {
    return (
        <p className="rounded-xl border border-sky-100 bg-sky-50/80 px-4 py-3 text-sm leading-relaxed text-sky-950">
            {children}
        </p>
    );
}

function attendanceBadgeVariant(status) {
    if (status === 'present') {
        return 'emerald';
    }
    if (status === 'late') {
        return 'gold';
    }
    if (status === 'absent') {
        return 'rose';
    }

    return 'slate';
}

export default function Reports({
    filters = {},
    range,
    students = [],
    courses = [],
    attendanceTrends = [],
    tutorWorkload = [],
    engagement = {},
    studentAttendance = null,
}) {
    const { errors: serverErrors = {} } = usePage().props;
    const [from, setFrom] = useState(filters.from || range?.from || defaultFrom());
    const [to, setTo] = useState(filters.to || range?.to || defaultTo());
    const [studentId, setStudentId] = useState(filters.student_id ? String(filters.student_id) : '');
    const [courseId, setCourseId] = useState(filters.course_id ? String(filters.course_id) : '');
    const [localErrors, setLocalErrors] = useState({});

    useEffect(() => {
        setFrom(filters.from || range?.from || defaultFrom());
        setTo(filters.to || range?.to || defaultTo());
        setStudentId(filters.student_id ? String(filters.student_id) : '');
        setCourseId(filters.course_id ? String(filters.course_id) : '');
        setLocalErrors({});
    }, [filters.from, filters.to, filters.student_id, filters.course_id, range?.from, range?.to]);

    const today = defaultTo();
    const completionPct = engagement.sessions_completion_pct ?? 0;
    const presentPct = engagement.attendance_present_pct ?? 0;
    const homeworkPct = engagement.homework_turn_in_pct ?? 0;
    const busyTutors = tutorWorkload.filter((row) => row.sessions > 0).length;
    const filtersDirty =
        from !== (range?.from || '') ||
        to !== (range?.to || '') ||
        studentId !== (filters.student_id ? String(filters.student_id) : '') ||
        courseId !== (filters.course_id ? String(filters.course_id) : '');

    const fieldErrors = useMemo(
        () => ({
            from: localErrors.from || serverErrors.from || null,
            to: localErrors.to || serverErrors.to || null,
            student_id: localErrors.student_id || serverErrors.student_id || null,
            course_id: localErrors.course_id || serverErrors.course_id || null,
        }),
        [localErrors, serverErrors.from, serverErrors.to, serverErrors.student_id, serverErrors.course_id],
    );

    const validateDates = () => {
        const next = {};

        if (!from) {
            next.from = 'Choose a start date.';
        }

        if (!to) {
            next.to = 'Choose an end date.';
        }

        if (from && to && from > to) {
            next.to = 'End date must be on or after the start date.';
        }

        if (to && to > today) {
            next.to = 'End date cannot be in the future.';
        }

        if (from && to && from <= to) {
            const start = new Date(`${from}T12:00:00`);
            const end = new Date(`${to}T12:00:00`);
            const daySpan = Math.round((end.getTime() - start.getTime()) / 86400000);

            if (daySpan > 366) {
                next.to = 'Choose a date range of at most 366 days.';
            }
        }

        setLocalErrors(next);

        return Object.keys(next).length === 0;
    };

    const applyFilters = (event) => {
        event?.preventDefault?.();

        if (!validateDates()) {
            return;
        }

        router.get(
            '/admin/reports',
            {
                from,
                to,
                student_id: studentId || undefined,
                course_id: courseId || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const clearFilters = () => {
        const nextFrom = defaultFrom();
        const nextTo = defaultTo();
        setFrom(nextFrom);
        setTo(nextTo);
        setStudentId('');
        setCourseId('');
        setLocalErrors({});
        router.get(
            '/admin/reports',
            { from: nextFrom, to: nextTo },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <AppLayout title="Reports">
            <PageHeader
                title="Reports & analytics"
                description={`Classes, attendance, and homework for ${formatRangeLabel(range)}.`}
                actions={
                    <ExportToolbar
                        resource="reports"
                        filters={{
                            from: range?.from,
                            to: range?.to,
                            student_id: filters.student_id || undefined,
                            course_id: filters.course_id || undefined,
                        }}
                    />
                }
            />

            <Panel className="mb-6">
                <PanelHeader
                    title="Filters"
                    description="Use student, class, or both. One filter works alone; both together narrows to that student in that class."
                />
                <form
                    onSubmit={applyFilters}
                    className="grid min-w-0 items-end gap-3 sm:grid-cols-2 xl:grid-cols-5"
                    noValidate
                >
                    <Field label="From" error={fieldErrors.from}>
                        <input
                            className={`${inputClass} min-w-0 ${fieldErrors.from ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-500/10' : ''}`}
                            type="date"
                            value={from}
                            max={to && to < today ? to : today}
                            onChange={(event) => {
                                setFrom(event.target.value);
                                setLocalErrors((prev) => ({ ...prev, from: null, to: null }));
                            }}
                            aria-invalid={Boolean(fieldErrors.from)}
                            required
                        />
                    </Field>
                    <Field label="To" error={fieldErrors.to}>
                        <input
                            className={`${inputClass} min-w-0 ${fieldErrors.to ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-500/10' : ''}`}
                            type="date"
                            value={to}
                            min={from || undefined}
                            max={today}
                            onChange={(event) => {
                                setTo(event.target.value);
                                setLocalErrors((prev) => ({ ...prev, from: null, to: null }));
                            }}
                            aria-invalid={Boolean(fieldErrors.to)}
                            required
                        />
                    </Field>
                    <Field label="Student" error={fieldErrors.student_id}>
                        <select
                            className={`${selectClass} min-w-0 text-sm`}
                            value={studentId}
                            onChange={(event) => setStudentId(event.target.value)}
                            aria-label="Filter by student"
                        >
                            <option value="">All students</option>
                            {students.map((student) => (
                                <option key={student.id} value={student.id}>
                                    {student.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Class / course" error={fieldErrors.course_id}>
                        <select
                            className={`${selectClass} min-w-0 text-sm`}
                            value={courseId}
                            onChange={(event) => setCourseId(event.target.value)}
                            aria-label="Filter by class or course"
                        >
                            <option value="">All classes</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <div className="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-1">
                        <button type="submit" className={`${buttonClass} min-w-0 flex-1`}>
                            Apply
                        </button>
                        <button
                            type="button"
                            className={`${secondaryButtonClass} min-w-0 flex-1`}
                            onClick={clearFilters}
                            disabled={!filtersDirty && !filters.student_id && !filters.course_id}
                        >
                            Clear
                        </button>
                    </div>
                </form>
            </Panel>

            {studentAttendance ? (
                <Panel className="mb-6 border-emerald-200/80 bg-gradient-to-br from-emerald-50/50 to-white">
                    <PanelHeader
                        title={`Attendance record · ${studentAttendance.label || studentAttendance.student?.name || 'Selection'}`}
                        description={
                            studentAttendance.student && studentAttendance.course
                                ? 'This student in this class for the selected dates.'
                                : studentAttendance.course
                                  ? 'All students marked in this class for the selected dates.'
                                  : 'Clear present / absent history for this period — useful to share with parents.'
                        }
                        count={studentAttendance.total}
                    />
                    <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                        <Stat label="Present" value={studentAttendance.present} hint="On time / attended" />
                        <Stat label="Absent" value={studentAttendance.absent} hint="Missed class" />
                        <Stat label="Late" value={studentAttendance.late} hint="Arrived late" />
                        <Stat label="Excused" value={studentAttendance.excused} hint="Approved absence" />
                        <Stat
                            label="Present rate"
                            value={`${studentAttendance.present_pct}%`}
                            hint={
                                studentAttendance.total
                                    ? `${studentAttendance.total} classes marked`
                                    : 'No marks in range'
                            }
                        />
                    </div>
                    {studentAttendance.rows.length === 0 ? (
                        <EmptyState
                            title="No attendance marked in this range"
                            description="Try a wider date range, or pick a different student or class."
                        />
                    ) : (
                        <ul className="space-y-3">
                            {studentAttendance.rows.map((row, index) => (
                                <ListRow
                                    key={`${row.session_id}-${row.student_name || 's'}-${row.status}-${index}`}
                                    accent={
                                        row.status === 'present'
                                            ? 'emerald'
                                            : row.status === 'absent'
                                              ? 'rose'
                                              : row.status === 'late'
                                                ? 'amber'
                                                : 'slate'
                                    }
                                    title={
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold text-slate-900">{row.title}</span>
                                            <Badge variant={attendanceBadgeVariant(row.status)}>{row.status}</Badge>
                                        </div>
                                    }
                                    meta={
                                        <span className="text-sm text-slate-600">
                                            {!studentAttendance.student && row.student_name
                                                ? `${row.student_name} · `
                                                : ''}
                                            {row.course_title || 'Course'} · {formatSessionWhen(row.starts_at)}
                                            {row.teacher_name ? ` · ${row.teacher_name}` : ''}
                                        </span>
                                    }
                                />
                            ))}
                        </ul>
                    )}
                </Panel>
            ) : null}

            <Insight>
                {engagement.sessions_total > 0 ? (
                    <>
                        <strong>{completionPct}%</strong> of scheduled classes were marked completed
                        {engagement.attendance_marks > 0 ? (
                            <>
                                , and <strong>{presentPct}%</strong> of attendance marks were present
                            </>
                        ) : null}
                        . {busyTutors > 0 ? `${busyTutors} tutor${busyTutors === 1 ? '' : 's'} ran classes in this period.` : null}
                    </>
                ) : (
                    <>No classes were scheduled in this period yet. Numbers below will fill in as the team teaches.</>
                )}
            </Insight>

            <div className="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Stat
                    label="Classes scheduled"
                    value={engagement.sessions_total ?? 0}
                    hint="Live sessions planned in this period"
                />
                <Stat
                    label="Classes completed"
                    value={engagement.sessions_completed ?? 0}
                    hint={`${completionPct}% finished`}
                />
                <Stat
                    label="Students marked present"
                    value={engagement.attendance_present ?? 0}
                    hint={
                        engagement.attendance_marks
                            ? `${presentPct}% of ${engagement.attendance_marks} attendance marks`
                            : 'No attendance marked yet'
                    }
                />
                <Stat
                    label="Homework submitted"
                    value={engagement.submissions ?? 0}
                    hint={
                        engagement.assignments
                            ? `${homeworkPct}% vs ${engagement.assignments} assignments set`
                            : 'No assignments set yet'
                    }
                />
            </div>

            <div className="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Stat label="Assignments set" value={engagement.assignments ?? 0} hint="New homework created" />
                <Stat
                    label="Open support tickets"
                    value={engagement.open_tickets ?? 0}
                    hint="Waiting on admin or support"
                />
                <Stat label="Active tutors" value={engagement.active_teachers ?? 0} hint="Approved and active" />
                <Stat label="Active students" value={engagement.active_students ?? 0} hint="Approved and active" />
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                <Panel>
                    <PanelHeader
                        title="Attendance by day"
                        description="Green = present, amber = late, rose = absent, grey = excused."
                        count={attendanceTrends.length}
                    />
                    {attendanceTrends.length === 0 ? (
                        <EmptyState
                            title="No attendance yet"
                            description="Totals appear after classes end — from portal Join Meet tracking, or when attendance is updated in Progress."
                        />
                    ) : (
                        <ul className="space-y-4">
                            {attendanceTrends.map((row) => {
                                const presentShare =
                                    row.total > 0 ? Math.round((row.present / row.total) * 100) : 0;

                                return (
                                    <li key={row.date} className="space-y-2">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="font-medium text-slate-900">{formatDay(row.date)}</div>
                                            <div className="flex flex-wrap gap-1.5">
                                                <Badge variant="emerald">{presentShare}% present</Badge>
                                                <span className="text-xs font-semibold tabular-nums text-slate-500">
                                                    {row.total} marked
                                                </span>
                                            </div>
                                        </div>
                                        {percentBar(row)}
                                        <div className="flex flex-wrap gap-2">
                                            <MetaChip label="Present" value={String(row.present)} tone="success" />
                                            <MetaChip label="Late" value={String(row.late)} tone="caution" />
                                            <MetaChip label="Absent" value={String(row.absent)} tone="danger" />
                                            <MetaChip label="Excused" value={String(row.excused)} />
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader
                        title="Tutor workload"
                        description="Who taught the most classes, and how much was completed."
                        count={tutorWorkload.length}
                    />
                    {tutorWorkload.length === 0 ? (
                        <EmptyState title="No tutors yet" description="Active teachers will appear here with their class load." />
                    ) : (
                        <ul className="space-y-3">
                            {tutorWorkload.map((row) => (
                                <ListRow
                                    key={row.teacher_id}
                                    accent={row.sessions > 0 ? 'sky' : 'slate'}
                                    title={row.name}
                                    badges={
                                        row.sessions > 0 ? (
                                            <Badge variant={row.completion_pct >= 70 ? 'emerald' : 'gold'}>
                                                {row.completion_pct}% completed
                                            </Badge>
                                        ) : (
                                            <Badge variant="slate">No classes this period</Badge>
                                        )
                                    }
                                    meta={
                                        <>
                                            <MetaChip label="Classes" value={String(row.sessions)} />
                                            <MetaChip label="Finished" value={String(row.completed)} />
                                            <MetaChip label="Students marked" value={String(row.students_marked)} />
                                        </>
                                    }
                                />
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </AppLayout>
    );
}
