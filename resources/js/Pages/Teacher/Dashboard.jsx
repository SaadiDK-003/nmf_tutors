import { Link, usePoll } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { formatSessionWhen, isSessionOngoing, JoinMeetControl, LiveNowBadge } from '../../Components/TimetableCalendar';
import { EmptyState, ListRow, MetaChip, PageHeader, Panel, PanelHeader, buttonClass } from '../../Components/ui';

function studentsLabel(course) {
    const students = course.students || [];
    const count = course.students_count ?? students.length;

    if (count === 0) {
        return 'None enrolled yet';
    }

    if (students.length > 0) {
        const names = students.map((student) => student.name).filter(Boolean);
        if (names.length > 0) {
            return names.join(', ');
        }
    }

    return count === 1 ? '1 student enrolled' : `${count} students enrolled`;
}

export default function TeacherDashboard({ courses, upcomingSessions }) {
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
        <AppLayout title="Instructor portal">
            <PageHeader
                title="Instructor portal"
                description="Your assigned courses and live classes happening now."
                actions={
                    <Link href="/teacher/sessions" className={buttonClass}>
                        Open timetable calendar
                    </Link>
                }
            />

            <div className="grid gap-6 xl:grid-cols-2">
                <div data-tour="dashboard-courses">
                    <Panel>
                        <PanelHeader title="Assigned courses" count={courses.length} />
                        {courses.length === 0 ? (
                            <EmptyState title="No courses yet" description="An admin will assign courses to your account." />
                        ) : (
                            <ul className="space-y-3">
                                {courses.map((course) => (
                                    <ListRow
                                        key={course.id}
                                        accent="sky"
                                        title={course.title}
                                        meta={
                                            <>
                                                {course.description ? (
                                                    <p className="w-full text-sm text-slate-600">{course.description}</p>
                                                ) : null}
                                                <MetaChip label="Students" value={studentsLabel(course)} />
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
                            <Link href="/teacher/sessions" className="text-sm font-semibold text-sky-600 hover:text-sky-700">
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
                                const enrolled = session.course?.students || [];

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
                                                    label="Students"
                                                    value={
                                                        enrolled.length
                                                            ? enrolled.map((s) => s.name).join(', ')
                                                            : 'None enrolled'
                                                    }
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
