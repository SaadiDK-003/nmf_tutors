import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import ListFilters from '../../Components/ListFilters';
import {
    Badge,
    EmptyState,
    PageHeader,
    Panel,
    PanelHeader,
    inputClass,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';

function formatWhen(iso) {
    if (!iso) {
        return '—';
    }

    try {
        return new Date(iso).toLocaleString(undefined, {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
        });
    } catch {
        return iso;
    }
}

function teacherBadge(status) {
    if (status === 'present') {
        return <Badge variant="emerald">Teacher joined</Badge>;
    }

    if (status === 'upcoming') {
        return <Badge variant="slate">Not started yet</Badge>;
    }

    if (status === 'pending') {
        return <Badge variant="gold">In progress</Badge>;
    }

    return <Badge variant="rose">Teacher did not join</Badge>;
}

export default function CourseSessions({ course, sessions = [] }) {
    const [query, setQuery] = useState('');
    const [filterWhen, setFilterWhen] = useState('all');
    const [filterStatus, setFilterStatus] = useState('');
    const [filterTeacher, setFilterTeacher] = useState('');

    const filteredSessions = useMemo(() => {
        const now = Date.now();
        const needle = query.trim().toLowerCase();

        return sessions.filter((session) => {
            if (filterStatus && session.status !== filterStatus) {
                return false;
            }

            if (filterTeacher === 'absent' && session.teacher_attendance_status !== 'absent') {
                return false;
            }

            if (filterTeacher === 'present' && session.teacher_attendance_status !== 'present') {
                return false;
            }

            const startsAt = session.starts_at ? new Date(session.starts_at).getTime() : null;

            if (filterWhen === 'past') {
                if (startsAt === null || startsAt > now) {
                    return false;
                }
            } else if (filterWhen === 'upcoming') {
                if (startsAt === null || startsAt <= now) {
                    return false;
                }
            }

            if (!needle) {
                return true;
            }

            const haystack = [session.title, session.notes, session.topic_covered, session.lesson_summary]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.includes(needle);
        });
    }, [sessions, query, filterWhen, filterStatus, filterTeacher]);

    return (
        <AppLayout title={`${course.title} · Sessions`}>
            <PageHeader
                title={course.title}
                description="Session history with Meet links, recordings, and lesson notes."
                actions={
                    <Link href="/admin/courses" className={secondaryButtonClass}>
                        Back to courses
                    </Link>
                }
            />

            <div className="mb-6 flex flex-wrap gap-2 text-sm text-slate-600">
                <Badge variant="cyan">Instructor: {course.teacher?.name ?? 'Unassigned'}</Badge>
                <Badge variant="sky">
                    {course.students?.length ?? 0} enrolled
                </Badge>
                <Badge variant="slate">{sessions.length} sessions</Badge>
            </div>

            {course.students?.length > 0 && (
                <Panel className="mb-6">
                    <PanelHeader title="Enrolled students" count={course.students.length} />
                    <div className="flex flex-wrap gap-2">
                        {course.students.map((student) => (
                            <span
                                key={student.id}
                                className="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700"
                                title={student.email}
                            >
                                {student.name}
                            </span>
                        ))}
                    </div>
                </Panel>
            )}

            <Panel>
                <PanelHeader
                    title="Session history"
                    description="Past first, then upcoming"
                    count={filteredSessions.length}
                />
                {sessions.length > 0 ? (
                    <ListFilters>
                        <input
                            className={`${inputClass} min-w-0 @md:col-span-2 @2xl:col-span-2`}
                            type="search"
                            placeholder="Search title, notes, topic…"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            aria-label="Search sessions"
                        />
                        <select
                            className={selectClass}
                            value={filterWhen}
                            onChange={(event) => setFilterWhen(event.target.value)}
                            aria-label="Filter by when"
                        >
                            <option value="all">All times</option>
                            <option value="past">Past & live</option>
                            <option value="upcoming">Upcoming</option>
                        </select>
                        <select
                            className={selectClass}
                            value={filterStatus}
                            onChange={(event) => setFilterStatus(event.target.value)}
                            aria-label="Filter by status"
                        >
                            <option value="">All statuses</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <select
                            className={selectClass}
                            value={filterTeacher}
                            onChange={(event) => setFilterTeacher(event.target.value)}
                            aria-label="Filter by teacher attendance"
                        >
                            <option value="">All teacher marks</option>
                            <option value="absent">Teacher did not join</option>
                            <option value="present">Teacher joined</option>
                        </select>
                    </ListFilters>
                ) : null}
                {sessions.length === 0 ? (
                    <EmptyState title="No sessions yet" description="Schedule a class for this course to build history." />
                ) : filteredSessions.length === 0 ? (
                    <EmptyState
                        title="No matching sessions"
                        description="Try a different search or adjust your filters."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-semibold">When</th>
                                    <th className="px-3 py-2 font-semibold">Title</th>
                                    <th className="px-3 py-2 font-semibold">Status</th>
                                    <th className="px-3 py-2 font-semibold">Teacher</th>
                                    <th className="px-3 py-2 font-semibold">Meet</th>
                                    <th className="px-3 py-2 font-semibold">Recordings</th>
                                    <th className="px-3 py-2 font-semibold">Notes</th>
                                    <th className="px-3 py-2 font-semibold"> </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {filteredSessions.map((session) => (
                                    <tr key={session.id} className="align-top hover:bg-slate-50/80">
                                        <td className="px-3 py-3 whitespace-nowrap text-slate-600">
                                            {formatWhen(session.starts_at)}
                                        </td>
                                        <td className="px-3 py-3 font-medium text-slate-900">{session.title}</td>
                                        <td className="px-3 py-3">
                                            <Badge
                                                variant={
                                                    session.status === 'completed'
                                                        ? 'emerald'
                                                        : session.status === 'cancelled'
                                                          ? 'rose'
                                                          : 'cyan'
                                                }
                                            >
                                                {session.status}
                                            </Badge>
                                        </td>
                                        <td className="px-3 py-3">
                                            {teacherBadge(session.teacher_attendance_status)}
                                        </td>
                                        <td className="px-3 py-3">
                                            {session.meet_link ? (
                                                <a
                                                    href={`/sessions/${session.id}/join`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="font-semibold text-sky-700 hover:underline"
                                                >
                                                    Open Meet
                                                </a>
                                            ) : (
                                                <span className="text-slate-400">—</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-3">
                                            {session.recordings?.length ? (
                                                <ul className="space-y-1">
                                                    {session.recordings.map((recording) => (
                                                        <li key={recording.id}>
                                                            <a
                                                                href={recording.url}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="text-sky-700 hover:underline"
                                                            >
                                                                {recording.title || 'Recording'}
                                                            </a>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : (
                                                <span className="text-slate-400">None</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-3 max-w-xs text-slate-600">
                                            {session.topic_covered || session.lesson_summary || session.notes || '—'}
                                        </td>
                                        <td className="px-3 py-3">
                                            <Link
                                                href={session.progress_url}
                                                className="text-xs font-semibold text-sky-700 hover:underline"
                                            >
                                                Progress
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Panel>
        </AppLayout>
    );
}
