import { Form, usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import DaySessionPanel from '../../Components/DaySessionPanel';
import TimetableCalendar, {
    JoinMeetControl,
    timetableFocusFromUrl,
} from '../../Components/TimetableCalendar';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { Badge, EmptyState, Field, PageHeader, Panel, PanelHeader, buttonClass, inputClass } from '../../Components/ui';

function TeacherSessionDetails({ session, onClose }) {
    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <Badge variant={session.meet_is_demo ? 'gold' : 'emerald'}>
                    {session.meet_is_demo ? 'Demo Meet link' : 'Meet ready'}
                </Badge>
                {session.source === 'schedule' && (
                    <Badge variant={session.is_time_override ? 'gold' : 'sky'}>
                        {session.is_time_override ? 'Time adjusted by admin' : 'Weekly timetable'}
                    </Badge>
                )}
                <span>
                    Students:{' '}
                    {session.course?.students?.length
                        ? session.course.students.map((s) => s.name).join(', ')
                        : 'None enrolled'}
                </span>
            </div>
            <JoinMeetControl session={session} />
            <Form
                action={`/teacher/sessions/${session.id}`}
                method="put"
                className="space-y-3 border-t border-slate-200/70 pt-3"
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
                onSuccess={() => onClose?.()}
            >
                {({ errors, processing }) => (
                    <>
                        <Field label="Notes" error={errors.notes}>
                            <textarea className={inputClass} name="notes" rows="2" defaultValue={session.notes || ''} />
                        </Field>
                        <Field label="Topic covered" error={errors.topic_covered}>
                            <input
                                className={inputClass}
                                name="topic_covered"
                                defaultValue={session.topic_covered || ''}
                            />
                        </Field>
                        <Field label="Lesson summary" error={errors.lesson_summary}>
                            <textarea
                                className={inputClass}
                                name="lesson_summary"
                                rows="3"
                                defaultValue={session.lesson_summary || ''}
                            />
                        </Field>
                        <Field label="Tutor feedback" error={errors.tutor_feedback}>
                            <textarea
                                className={inputClass}
                                name="tutor_feedback"
                                rows="2"
                                defaultValue={session.tutor_feedback || ''}
                            />
                        </Field>
                        <Field label="Status" error={errors.status}>
                            <select className={inputClass} name="status" defaultValue={session.status}>
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                            </select>
                        </Field>
                        <button className={`${buttonClass} w-full py-2 text-xs sm:w-auto`} disabled={processing}>
                            {processing ? 'Saving…' : 'Save lesson notes'}
                        </button>
                    </>
                )}
            </Form>
        </div>
    );
}

export default function Sessions({ sessions }) {
    const { url } = usePage();
    const focus = useMemo(() => timetableFocusFromUrl(url), [url]);

    return (
        <AppLayout title="Timetable">
            <PageHeader
                title="Teaching timetable"
                description="Your weekly classes are set by admin. Use Join Meet from here when class is open; attendance is tracked automatically."
            />

            <div className="mb-6 rounded-2xl border border-slate-200 bg-slate-50/90 p-4 text-sm text-slate-700">
                Scheduling and time changes are handled by admin. If you need a different time for a day, contact
                admin — they can adjust that single class without changing the rest of the term.
            </div>

            <Panel>
                <PanelHeader
                    title="My timetable"
                    description="Same-day classes open as an expandable list"
                    count={sessions.length}
                />
                {sessions.length === 0 ? (
                    <EmptyState
                        title="No sessions yet"
                        description="When admin sets your course timetable, classes appear here automatically."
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
                                    <TeacherSessionDetails session={session} onClose={closeDay} />
                                )}
                            />
                        )}
                    />
                )}
            </Panel>
        </AppLayout>
    );
}
