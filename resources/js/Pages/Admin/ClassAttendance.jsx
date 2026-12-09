import { Form, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { isSessionOngoing, LiveNowBadge } from '../../Components/TimetableCalendar';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    Stat,
    buttonClass,
    inputClass,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function formatWhen(value) {
    if (!value) {
        return '—';
    }

    try {
        return new Date(value).toLocaleString(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    } catch {
        return value;
    }
}

function sessionHeading(session) {
    const sessionTitle = String(session.title || '').trim();
    const courseTitle = String(session.course?.title || '').trim();

    if (!courseTitle) {
        return sessionTitle || 'Class';
    }

    if (!sessionTitle) {
        return courseTitle;
    }

    if (courseTitle.toLowerCase() === sessionTitle.toLowerCase()) {
        return sessionTitle;
    }

    return `${courseTitle} · ${sessionTitle}`;
}

function teacherBadge(status) {
    if (status === 'present') {
        return <Badge variant="emerald">Teacher joined</Badge>;
    }

    if (status === 'upcoming') {
        return <Badge variant="slate">Not started yet</Badge>;
    }

    if (status === 'pending') {
        return <Badge variant="gold">Waiting — class still going</Badge>;
    }

    return <Badge variant="rose">Teacher did not join</Badge>;
}

function teacherStatusHelp(session) {
    if (session.teacher_joined_at) {
        return `Teacher clicked Join Meet at ${formatWhen(session.teacher_joined_at)}`;
    }

    if (session.teacher_attendance_status === 'present') {
        return 'Marked as joined by an admin (no Join Meet click was recorded).';
    }

    if (session.teacher_attendance_status === 'upcoming') {
        return 'This class has not started. Join status will appear once it begins.';
    }

    if (session.teacher_attendance_status === 'pending') {
        return 'Class is still in progress. This updates when the teacher clicks Join Meet, or shows as did not join after the class ends.';
    }

    return 'The teacher did not click Join Meet for this class on this website.';
}

function studentBadge(status) {
    if (!status) {
        return <Badge variant="slate">Not marked yet</Badge>;
    }

    if (status === 'present') {
        return <Badge variant="emerald">Student attended</Badge>;
    }

    if (status === 'late') {
        return <Badge variant="amber">Student was late</Badge>;
    }

    if (status === 'absent') {
        return <Badge variant="rose">Student missed</Badge>;
    }

    return <Badge variant="slate">{status}</Badge>;
}

export default function ClassAttendance({
    filters,
    teachers = [],
    students = [],
    courses = [],
    teacherSummary,
    studentSummary = null,
    sessions = [],
}) {
    const today = useMemo(() => new Date().toISOString().slice(0, 10), []);
    const [from, setFrom] = useState(filters.from || '');
    const [to, setTo] = useState(filters.to || '');
    const [teacherId, setTeacherId] = useState(filters.teacher_id ? String(filters.teacher_id) : '');
    const [studentId, setStudentId] = useState(filters.student_id ? String(filters.student_id) : '');
    const [courseId, setCourseId] = useState(filters.course_id ? String(filters.course_id) : '');
    const [q, setQ] = useState(filters.q || '');

    const applyFilters = (event) => {
        event.preventDefault();
        router.get(
            '/admin/class-attendance',
            {
                from,
                to,
                teacher_id: teacherId || undefined,
                student_id: studentId || undefined,
                course_id: courseId || undefined,
                q: q.trim() || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const clearFilters = () => {
        const nextFrom = new Date(Date.now() - 29 * 86400000).toISOString().slice(0, 10);
        setFrom(nextFrom);
        setTo(today);
        setTeacherId('');
        setStudentId('');
        setCourseId('');
        setQ('');
        router.get(
            '/admin/class-attendance',
            { from: nextFrom, to: today },
            { preserveState: true, preserveScroll: true },
        );
    };

    const selectedStudent = students.find((student) => String(student.id) === String(filters.student_id));

    return (
        <AppLayout title="Class attendance">
            <PageHeader
                title="Class attendance"
                description="Join Meet clicks on this website set attendance automatically. After a class ends, anyone who never joined is marked missed. Joining Meet outside the portal is not counted."
            />

            <Panel className="mb-6">
                <PanelHeader
                    title="Find classes"
                    description="Choose dates, then optionally search or pick a teacher, student, or course."
                />
                <form onSubmit={applyFilters} className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3" noValidate>
                    <Field label="From">
                        <input
                            className={inputClass}
                            type="date"
                            value={from}
                            max={to && to < today ? to : today}
                            onChange={(event) => setFrom(event.target.value)}
                            required
                        />
                    </Field>
                    <Field label="To">
                        <input
                            className={inputClass}
                            type="date"
                            value={to}
                            min={from || undefined}
                            max={today}
                            onChange={(event) => setTo(event.target.value)}
                            required
                        />
                    </Field>
                    <Field label="Search">
                        <input
                            className={inputClass}
                            type="search"
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            placeholder="Class ID, course, teacher, or student"
                            maxLength={100}
                        />
                    </Field>
                    <Field label="Teacher">
                        <select
                            className={selectClass}
                            value={teacherId}
                            onChange={(event) => setTeacherId(event.target.value)}
                        >
                            <option value="">All teachers</option>
                            {teachers.map((teacher) => (
                                <option key={teacher.id} value={teacher.id}>
                                    {teacher.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Student">
                        <select
                            className={selectClass}
                            value={studentId}
                            onChange={(event) => setStudentId(event.target.value)}
                        >
                            <option value="">All students</option>
                            {students.map((student) => (
                                <option key={student.id} value={student.id}>
                                    {student.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Course">
                        <select
                            className={selectClass}
                            value={courseId}
                            onChange={(event) => setCourseId(event.target.value)}
                        >
                            <option value="">All courses</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <div className="flex flex-wrap items-end gap-2">
                        <button type="submit" className={`${buttonClass} flex-1`}>
                            Show classes
                        </button>
                        <button type="button" className={`${secondaryButtonClass} flex-1`} onClick={clearFilters}>
                            Reset filters
                        </button>
                    </div>
                </form>
            </Panel>

            <div className="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-7">
                <Stat label="Classes" value={teacherSummary?.scheduled ?? 0} hint="Active classes in these dates" />
                <Stat
                    label="Teacher joined"
                    value={teacherSummary?.teacher_present ?? 0}
                    hint="Clicked Join Meet here"
                />
                <Stat
                    label="Not started yet"
                    value={teacherSummary?.teacher_upcoming ?? 0}
                    hint="Class time has not begun"
                />
                <Stat
                    label="Waiting"
                    value={teacherSummary?.teacher_pending ?? 0}
                    hint="Live now; not joined yet"
                />
                <Stat
                    label="Teacher did not join"
                    value={teacherSummary?.teacher_absent ?? 0}
                    hint="Class ended with no Join Meet click"
                />
                <Stat
                    label="Students attended"
                    value={teacherSummary?.students_present ?? 0}
                    hint="Joined Meet, or marked present/late"
                />
                <Stat
                    label="Students missed"
                    value={teacherSummary?.students_absent ?? 0}
                    hint="No Join Meet click after class ended"
                />
            </div>

            {studentSummary && selectedStudent ? (
                <Panel className="mb-6">
                    <PanelHeader
                        title={`About ${selectedStudent.name}`}
                        description="Quick view of this student’s classes, and whether the teacher joined too."
                    />
                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <Stat label="Attended" value={studentSummary.present} />
                        <Stat label="Missed" value={studentSummary.absent} />
                        <Stat label="Late" value={studentSummary.late} />
                        <Stat
                            label="Student joined, teacher did not"
                            value={studentSummary.teacher_no_shows_while_present}
                            hint="Student waited; teacher never joined from here"
                        />
                    </div>
                </Panel>
            ) : null}

            <Panel>
                <PanelHeader
                    title="Classes"
                    description="Change a teacher’s mark only if something went wrong. By default we use whether they clicked Join Meet on this website."
                    count={sessions.length}
                />
                {sessions.length === 0 ? (
                    <EmptyState
                        title="No classes found"
                        description="Try a wider date range, or clear the teacher / student / course filters."
                    />
                ) : (
                    <ul className="space-y-4">
                        {sessions.map((session) => {
                            const live = isSessionOngoing(session);

                            return (
                            <li
                                key={session.id}
                                className={`rounded-2xl border bg-white/90 p-4 shadow-xs ${
                                    live
                                        ? 'border-emerald-300 bg-emerald-50/40'
                                        : 'border-slate-200/80'
                                }`}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <div className="font-semibold text-slate-900">
                                                {sessionHeading(session)}
                                            </div>
                                            {live ? <LiveNowBadge /> : null}
                                            {session.source === 'manual' ? (
                                                <Badge variant="slate">Makeup / one-off</Badge>
                                            ) : null}
                                        </div>
                                        <div className="mt-1 text-sm text-slate-500">
                                            Class starts at {formatWhen(session.starts_at)}
                                            {session.teacher?.name
                                                ? ` · Instructor: ${session.teacher.name}`
                                                : ''}
                                            <span className="text-slate-400"> · ID {session.id}</span>
                                        </div>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {teacherBadge(session.teacher_attendance_status)}
                                            <Badge variant="sky">
                                                Students: {session.students_present} attended ·{' '}
                                                {session.students_absent} missed
                                            </Badge>
                                            {filters.student_id ? studentBadge(session.student_status) : null}
                                        </div>
                                        <p className="mt-2 text-xs text-slate-500">{teacherStatusHelp(session)}</p>
                                        {session.teacher_attendance_note ? (
                                            <p className="mt-1 text-xs text-slate-500">
                                                Note: {session.teacher_attendance_note}
                                            </p>
                                        ) : null}
                                    </div>
                                </div>

                                <Form
                                    action={`/admin/class-attendance/sessions/${session.id}/teacher`}
                                    method="put"
                                    className="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_1.4fr_auto]"
                                    options={{ preserveScroll: true }}
                                    onError={() => queueMicrotask(focusFirstFieldError)}
                                >
                                    {({ processing }) => (
                                        <>
                                            <Field label="Change teacher mark (if needed)">
                                                <select
                                                    className={selectClass}
                                                    name="teacher_attendance_override"
                                                    defaultValue={session.teacher_attendance_override || 'clear'}
                                                >
                                                    <option value="clear">Keep automatic mark</option>
                                                    <option value="present">Mark as joined</option>
                                                    <option value="absent">Mark as did not join</option>
                                                </select>
                                            </Field>
                                            <Field label="Note (optional)">
                                                <input
                                                    className={inputClass}
                                                    name="teacher_attendance_note"
                                                    defaultValue={session.teacher_attendance_note || ''}
                                                    placeholder="Why you changed this mark"
                                                    maxLength={500}
                                                />
                                            </Field>
                                            <div className="flex items-end">
                                                <button type="submit" className={secondaryButtonClass} disabled={processing}>
                                                    {processing ? 'Saving…' : 'Save change'}
                                                </button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            </li>
                            );
                        })}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
