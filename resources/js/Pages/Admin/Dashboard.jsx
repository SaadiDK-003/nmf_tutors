import { Link, usePoll } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { formatSessionWhen, isSessionOngoing, JoinMeetControl, LiveNowBadge } from '../../Components/TimetableCalendar';
import {
    EmptyState,
    ListRow,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    Stat,
    buttonClass,
    secondaryButtonClass,
} from '../../Components/ui';

export default function AdminDashboard({ stats, upcomingSessions }) {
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
        <AppLayout title="Administrator overview">
            <PageHeader
                title="Administrator overview"
                description="Manage accounts, course timetables, and live classes. Meet links and attendance track from the portal."
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Link href="/admin/users" className={buttonClass}>
                            Manage accounts
                            <span className="ml-2 rounded-full bg-white/20 px-2 py-0.5 text-xs tabular-nums">{stats.users}</span>
                        </Link>
                        <Link href="/admin/courses" className={secondaryButtonClass}>
                            Course assignments
                        </Link>
                        <Link href="/admin/sessions" className={secondaryButtonClass}>
                            Timetable calendar
                        </Link>
                    </div>
                }
            />

            <div className="mb-8 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5 xl:gap-4">
                <Stat label="Users" value={stats.users} />
                <Stat label="Teachers" value={stats.teachers} />
                <Stat label="Students" value={stats.students} />
                <Stat label="Courses" value={stats.courses} />
                <Stat label="Sessions" value={stats.sessions} />
            </div>

            <Panel>
                <PanelHeader
                    title="Live sessions"
                    description="Classes that are live or joinable now"
                    action={
                        <Link href="/admin/sessions" className="text-sm font-semibold text-sky-600 hover:text-sky-700">
                            Open calendar →
                        </Link>
                    }
                />
                {upcomingSessions.length === 0 ? (
                    <EmptyState
                        title="No live classes"
                        description="When a class is live or join opens, it will show here. Open the calendar for the full timetable."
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
                                        <span className={`font-medium ${live ? 'text-emerald-800' : 'text-slate-600'}`}>
                                            Instructor: {session.teacher?.name} ·{' '}
                                            {formatSessionWhen(session.starts_at, session.ends_at)}
                                        </span>
                                    }
                                    badges={
                                        <MetaChip
                                            label="Students"
                                            value={
                                                enrolled.length
                                                    ? enrolled.map((student) => student.name).join(', ')
                                                    : 'None enrolled'
                                            }
                                            tone={live ? 'success' : 'default'}
                                        />
                                    }
                                    actions={<JoinMeetControl session={session} alwaysAllow />}
                                />
                            );
                        })}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
