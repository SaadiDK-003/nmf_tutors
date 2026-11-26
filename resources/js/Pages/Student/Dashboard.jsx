import { Link, usePoll } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { formatSessionWhen, isSessionOngoing, JoinMeetControl, LiveNowBadge } from '../../Components/TimetableCalendar';
import { EmptyState, ListRow, MetaChip, PageHeader, Panel, PanelHeader, buttonClass } from '../../Components/ui';

export default function StudentDashboard({ courses, upcomingSessions }) {
    usePoll(
        15_000,
        {
            only: ['upcomingSessions'],
            preserveScroll: true,
        },
        {
            keepAlive: true,
        },
    );

    return (
        <AppLayout title="Student portal">
            <PageHeader
                title="Student learning portal"
                description="Your enrolled courses and live classes happening now."
                actions={
                    <Link href="/student/schedule" className={buttonClass}>
                        Open timetable calendar
                    </Link>
                }
            />

            <div className="grid gap-6 xl:grid-cols-2">
                <div data-tour="dashboard-courses">
                    <Panel>
                        <PanelHeader title="Enrolled courses" count={courses.length} />
                        {courses.length === 0 ? (
                            <EmptyState
                                title="No enrollments yet"
                                description="Once an admin assigns you to a course, it will show here."
                            />
                        ) : (
                            <ul className="space-y-3">
                                {courses.map((course) => (
                                    <ListRow
                                        key={course.id}
                                        accent="cyan"
                                        title={course.title}
                                        meta={
                                            <>
                                                {course.description ? (
                                                    <p className="w-full text-sm text-slate-600">{course.description}</p>
                                                ) : null}
                                                <MetaChip
                                                    label="Instructor"
                                                    value={course.teacher?.name || 'Not assigned'}
                                                />
                                            </>
                                        }
                                    />
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <div data-tour="dashboard-live">
                    <Panel>
                    <PanelHeader
                        title="Live classes"
                        count={upcomingSessions.length}
                        action={
                            <Link href="/student/schedule" className="text-sm font-semibold text-sky-600 hover:text-sky-700">
                                Calendar →
                            </Link>
                        }
                    />
                    {upcomingSessions.length === 0 ? (
                        <EmptyState
                            title="No live classes"
                            description="When a class is live or join opens, it will show here. Open the calendar for your full timetable."
                        />
                    ) : (
                        <ul className="space-y-3">
                            {upcomingSessions.map((session) => {
                                const live = isSessionOngoing(session);

                                return (
                                    <ListRow
                                        key={session.id}
                                        accent={live ? 'emerald' : 'sky'}
                                        highlighted={live}
                                        title={
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold text-slate-900">{session.title}</span>
                                                {live && <LiveNowBadge />}
                                            </div>
                                        }
                                        meta={
                                            <>
                                                <span
                                                    className={`w-full text-sm font-medium ${live ? 'text-emerald-800' : 'text-slate-600'}`}
                                                >
                                                    {formatSessionWhen(session.starts_at, session.ends_at)}
                                                </span>
                                                <MetaChip
                                                    label="Course"
                                                    value={session.course?.title || '—'}
                                                    tone={live ? 'success' : 'default'}
                                                />
                                                <MetaChip
                                                    label="Instructor"
                                                    value={session.teacher?.name || '—'}
                                                    tone={live ? 'success' : 'default'}
                                                />
                                            </>
                                        }
                                        actions={<JoinMeetControl session={session} />}
                                    />
                                );
                            })}
                        </ul>
                    )}
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
