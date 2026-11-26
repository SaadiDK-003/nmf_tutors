import { Form, Link, usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import DaySessionPanel from '../../Components/DaySessionPanel';
import TimetableCalendar, {
    isSessionOngoing,
    JoinMeetControl,
    timetableFocusFromUrl,
} from '../../Components/TimetableCalendar';
import { Badge, EmptyState, PageHeader, Panel, PanelHeader, buttonClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function StudentSessionDetails({ session }) {
    const missed = Boolean(session.is_missed);

    return (
        <div className="space-y-3">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="min-w-0 space-y-1 text-sm text-slate-600">
                    <div>
                        Instructor: <span className="font-medium text-slate-800">{session.teacher?.name}</span>
                    </div>
                    {missed ? (
                        <Badge variant="rose">Missed class</Badge>
                    ) : (
                        !isSessionOngoing(session) && (
                            <Badge variant={session.status === 'completed' ? 'emerald' : 'sky'}>{session.status}</Badge>
                        )
                    )}
                </div>
                {!missed && (
                    <div className="shrink-0">
                        <JoinMeetControl session={session} />
                    </div>
                )}
            </div>

            {missed && (
                <div className="rounded-xl border border-rose-100 bg-rose-50/70 px-3 py-3 text-sm text-rose-950">
                    {session.makeup_requested ? (
                        <p className="font-medium">Makeup request sent — admin will schedule a new class time.</p>
                    ) : (
                        <Form
                            action={`/student/sessions/${session.id}/makeup-request`}
                            method="post"
                            className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}>
                            {({ processing }) => (
                                <>
                                    <p className="text-sm">
                                        Want to take this class again? Ask admin to schedule a makeup session.
                                    </p>
                                    <button
                                        type="submit"
                                        className={`${buttonClass} shrink-0 bg-rose-700 hover:bg-rose-800`}
                                        disabled={processing}
                                    >
                                        {processing ? 'Sending…' : 'Request makeup'}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </div>
            )}
        </div>
    );
}

export default function Schedule({ sessions }) {
    const { url, props } = usePage();
    const focus = useMemo(() => timetableFocusFromUrl(url), [url]);
    const earlyMinutes = Math.min(10, Math.max(1, Number(props.meetJoinEarlyMinutes) || 5));

    return (
        <AppLayout title="Class Schedule">
            <PageHeader
                title="Class timetable"
                description="Days with several subjects open a list — tap a class to expand. Missed classes can request a makeup."
            />

            <div className="mb-5">
                <Link href="/dashboard" className="text-sm font-semibold text-sky-600 transition hover:text-sky-700">
                    ← Back to dashboard
                </Link>
            </div>

            <Panel>
                <PanelHeader
                    title="Enrolled lessons"
                    description={`Past classes stay open so you can see missed lessons. Join Meet unlocks about ${earlyMinutes} minutes before start.`}
                    count={sessions.length}
                />
                {sessions.length === 0 ? (
                    <EmptyState
                        title="No scheduled classes yet"
                        description="Your instructor will schedule lessons soon."
                    />
                ) : (
                    <TimetableCalendar
                        sessions={sessions}
                        focusDay={focus.day}
                        focusSessionId={focus.sessionId}
                        emptyLabel="No classes in this month"
                        renderDayContent={(daySessions, _day, _close, options) => (
                            <DaySessionPanel
                                sessions={daySessions}
                                focusSessionId={options?.focusSessionId ?? focus.sessionId}
                                renderExpanded={(session) => <StudentSessionDetails session={session} />}
                            />
                        )}
                    />
                )}
            </Panel>
        </AppLayout>
    );
}
