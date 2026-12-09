import { Form, Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import DaySessionPanel from '../../Components/DaySessionPanel';
import ScheduleDateTimeFields from '../../Components/ScheduleDateTimeFields';
import ExportToolbar from '../../Components/ExportToolbar';
import { EnrolledStudentsPreview } from '../../Components/SessionKindFields';
import TimetableCalendar, {
    JoinMeetControl,
    timetableFocusFromUrl,
    toDatetimeLocalValue,
} from '../../Components/TimetableCalendar';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    buttonClass,
    inputClass,
    readonlyInputClass,
} from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function AdminSessionDetails({ session, onClose }) {
    const courseMeet = session.course?.default_meet_link || session.meet_link || '';
    const isScheduled = session.source === 'schedule';

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span>Instructor: {session.teacher?.name}</span>
                <Badge
                    variant={
                        session.status === 'completed' ? 'emerald' : session.status === 'cancelled' ? 'rose' : 'cyan'
                    }
                >
                    {session.status}
                </Badge>
                {isScheduled ? (
                    <Badge variant={session.is_time_override ? 'gold' : 'sky'}>
                        {session.is_time_override ? 'Time override' : 'From weekly timetable'}
                    </Badge>
                ) : (
                    <Badge variant="slate">Makeup / one-off</Badge>
                )}
                <span>
                    Students:{' '}
                    {session.course?.students?.length
                        ? session.course.students.map((s) => s.name).join(', ')
                        : 'None enrolled'}
                </span>
            </div>
            <JoinMeetControl session={session} alwaysAllow />
            {courseMeet && (
                <p className="text-xs text-slate-500">
                    Course Meet (fixed):{' '}
                    <a href={courseMeet} className="font-medium text-sky-700 underline" target="_blank" rel="noreferrer">
                        {courseMeet}
                    </a>
                </p>
            )}
            <Form
                action={`/admin/sessions/${session.id}`}
                method="put"
                className="space-y-3 border-t border-slate-200/70 pt-3"
                onSuccess={() => onClose?.()}
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Notes" error={errors.notes}>
                            <textarea className={inputClass} name="notes" rows="2" defaultValue={session.notes || ''} />
                        </Field>
                        <div className="grid gap-3 @md:grid-cols-2">
                            <ScheduleDateTimeFields
                                mode="edit"
                                errors={errors}
                                defaultStartsAt={toDatetimeLocalValue(session.starts_at)}
                                defaultEndsAt={toDatetimeLocalValue(session.ends_at)}
                                hintClassName="@md:col-span-2"
                            />
                        </div>
                        <p className="text-xs text-slate-500 @md:col-span-2">
                            Change start/end freely. For timetable classes this becomes a one-day override; other weeks
                            keep the weekly rule.
                        </p>
                        <input type="hidden" name="meet_link" value={courseMeet} />
                        <Field label="Status" error={errors.status}>
                            <select className={inputClass} name="status" defaultValue={session.status}>
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </Field>
                        <button className={`${buttonClass} w-full py-2 text-xs sm:w-auto`} disabled={processing}>
                            {processing ? 'Saving…' : isScheduled ? 'Adjust this day' : 'Update schedule'}
                        </button>
                    </>
                )}
            </Form>
        </div>
    );
}

export default function Sessions({ courses, sessions }) {
    const { url } = usePage();
    const focus = useMemo(() => timetableFocusFromUrl(url), [url]);
    const [scheduleFormKey, setScheduleFormKey] = useState(0);
    const [selectedCourseId, setSelectedCourseId] = useState('');
    const [showMakeup, setShowMakeup] = useState(false);
    const selectedCourse = courses.find((course) => String(course.id) === String(selectedCourseId));

    return (
        <AppLayout title="Scheduling">
            <PageHeader
                title="Class calendar"
                description="Weekly timetables are set on Courses. Use this calendar to adjust a single day or add a makeup class."
                actions={<ExportToolbar resource="sessions" />}
            />

            <div className="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-violet-200 bg-violet-50/90 p-4 text-sm text-violet-950">
                <div className="flex-1">
                    <div className="font-semibold">Recurring classes live on Courses → Timetable</div>
                    <p className="mt-0.5 text-sm opacity-90">
                        Set weekly days and times on each course. Future weeks fill in automatically, and Meet links
                        rotate after each class ends.
                    </p>
                </div>
                <Link href="/admin/courses" className={`${buttonClass} shrink-0`}>
                    Manage course timetables
                </Link>
            </div>

            <div className="space-y-6">
                <Panel>
                    <PanelHeader
                        title="Scheduled sessions"
                        description="Tap a busy day, then expand the class you want to adjust"
                        count={sessions.length}
                    />
                    {sessions.length === 0 ? (
                        <EmptyState
                            title="No classes yet"
                            description="Open Courses, set a weekly timetable, and the calendar will fill itself."
                        />
                    ) : (
                        <TimetableCalendar
                            sessions={sessions}
                            focusDay={focus.day}
                            focusSessionId={focus.sessionId}
                            renderDayContent={(daySessions, _day, closeDay, options) => (
                                <DaySessionPanel
                                    sessions={daySessions}
                                    focusSessionId={options?.focusSessionId ?? focus.sessionId}
                                    renderExpanded={(session) => (
                                        <AdminSessionDetails session={session} onClose={closeDay} />
                                    )}
                                />
                            )}
                        />
                    )}
                </Panel>

                <Panel>
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900">
                                Makeup / one-off class
                            </h2>
                            <p className="mt-0.5 text-sm text-slate-500">
                                For a single class outside the weekly timetable (optional).
                            </p>
                        </div>
                        <button
                            type="button"
                            className="text-xs font-semibold text-sky-700 hover:text-sky-900"
                            onClick={() => setShowMakeup((open) => !open)}
                        >
                            {showMakeup ? 'Hide form' : 'Add makeup class'}
                        </button>
                    </div>
                    {showMakeup && (
                        <Form
                            action="/admin/sessions"
                            method="post"
                            className="grid gap-4 @md:grid-cols-2"
                            resetOnSuccess
                            onSuccess={() => setScheduleFormKey((key) => key + 1)}
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}>
                            {({ errors, processing }) => (
                                <>
                                    <Field label="Course" error={errors.course_id} className="@md:col-span-2">
                                        <select
                                            className={inputClass}
                                            name="course_id"
                                            required
                                            value={selectedCourseId}
                                            onChange={(event) => setSelectedCourseId(event.target.value)}
                                        >
                                            <option value="" disabled>
                                                Choose course
                                            </option>
                                            {courses.map((course) => (
                                                <option key={course.id} value={course.id}>
                                                    {course.title} · {course.teacher?.name}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field label="Notes (optional)" error={errors.notes} className="@md:col-span-2">
                                        <textarea className={inputClass} name="notes" rows="3" />
                                    </Field>
                                    {selectedCourseId ? (
                                        <>
                                            <div className="@md:col-span-2">
                                                <EnrolledStudentsPreview students={selectedCourse?.students || []} />
                                            </div>
                                            <ScheduleDateTimeFields
                                                key={`${scheduleFormKey}-${selectedCourseId}`}
                                                mode="create"
                                                errors={errors}
                                                hintClassName="@md:col-span-2"
                                            />
                                            <input type="hidden" name="reuse_meet_link" value="1" />
                                            <div className="@md:col-span-2 rounded-xl border border-amber-200 bg-amber-50/80 px-3 py-3">
                                                <label className="flex items-start gap-2 text-sm text-amber-950">
                                                    <input
                                                        type="checkbox"
                                                        name="confirm_same_day_makeup"
                                                        value="1"
                                                        className="mt-1 size-4 rounded border-amber-300 text-amber-700 focus:ring-amber-500"
                                                    />
                                                    <span>
                                                        <span className="font-semibold">Add another class the same day</span>
                                                        <span className="mt-0.5 block text-xs text-amber-900/80">
                                                            Required only if this course already has a class that day (for
                                                            example a weekly timetable slot). Leave unchecked to avoid
                                                            accidental duplicates.
                                                        </span>
                                                    </span>
                                                </label>
                                                {errors.confirm_same_day_makeup ? (
                                                    <p className="mt-2 text-xs font-medium text-rose-700">
                                                        {errors.confirm_same_day_makeup}
                                                    </p>
                                                ) : null}
                                            </div>
                                            <div className="@md:col-span-2">
                                                <Field label="Course Meet link (auto-rotated)" error={errors.meet_link}>
                                                    {selectedCourse?.default_meet_link ? (
                                                        <>
                                                            <input
                                                                type="hidden"
                                                                name="meet_link"
                                                                value={selectedCourse.default_meet_link}
                                                            />
                                                            <input
                                                                className={readonlyInputClass}
                                                                type="url"
                                                                value={selectedCourse.default_meet_link}
                                                                readOnly
                                                                tabIndex={-1}
                                                                aria-readonly="true"
                                                                key={`meet-${scheduleFormKey}-${selectedCourseId}`}
                                                            />
                                                        </>
                                                    ) : (
                                                        <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                                            No course Meet link yet — one will be created automatically when
                                                            Google Meet is configured, or set via the course timetable.
                                                        </p>
                                                    )}
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        Join from the portal button. Links rotate after each class ends.
                                                    </p>
                                                </Field>
                                            </div>
                                            <div className="flex items-end @md:col-span-2 sm:justify-end">
                                                <button
                                                    className={`${buttonClass} w-full sm:w-auto sm:min-w-48`}
                                                    disabled={processing || courses.length === 0}
                                                >
                                                    {processing ? 'Scheduling…' : 'Schedule makeup & notify'}
                                                </button>
                                            </div>
                                        </>
                                    ) : (
                                        <p className="@md:col-span-2 text-sm text-slate-500">
                                            Choose a course to set the makeup day and time.
                                        </p>
                                    )}
                                </>
                            )}
                        </Form>
                    )}
                </Panel>
            </div>
        </AppLayout>
    );
}
