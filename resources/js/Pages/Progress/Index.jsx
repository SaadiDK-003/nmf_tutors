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
    RowAction,
    inputClass,
    selectClass,
} from '../../Components/ui';

function attendanceBadges(item) {
    const badges = [];
    const present = Number(item.present_count) || 0;
    const late = Number(item.late_count) || 0;
    const absent = Number(item.absent_count) || 0;
    const excused = Number(item.excused_count) || 0;

    if (present > 0) {
        badges.push({ key: 'present', variant: 'emerald', label: `${present} present` });
    }
    if (late > 0) {
        badges.push({ key: 'late', variant: 'gold', label: `${late} late` });
    }
    if (absent > 0) {
        badges.push({ key: 'absent', variant: 'rose', label: `${absent} absent` });
    }
    if (excused > 0) {
        badges.push({ key: 'excused', variant: 'slate', label: `${excused} excused` });
    }

    return badges;
}

export default function Index({ sessions = [], canManage = false, canEditAttendance = false, filterDefaults = {} }) {
    const [query, setQuery] = useState('');
    const [filterCourseId, setFilterCourseId] = useState('');
    const [filterWhen, setFilterWhen] = useState(filterDefaults.when || 'past');
    const [filterStatus, setFilterStatus] = useState('');

    const filterCourses = useMemo(() => {
        const byId = new Map();
        sessions.forEach((session) => {
            if (session.course?.id && !byId.has(session.course.id)) {
                byId.set(session.course.id, session.course);
            }
        });

        return [...byId.values()].sort((a, b) => a.title.localeCompare(b.title));
    }, [sessions]);

    const filteredSessions = useMemo(() => {
        const now = Date.now();
        const needle = query.trim().toLowerCase();

        return sessions.filter((item) => {
            if (filterCourseId && String(item.course?.id || '') !== String(filterCourseId)) {
                return false;
            }

            if (filterStatus && item.status !== filterStatus) {
                return false;
            }

            const startsAt = item.starts_at ? new Date(item.starts_at).getTime() : null;
            const endsAt = item.ends_at ? new Date(item.ends_at).getTime() : null;

            if (filterWhen === 'past') {
                if (startsAt === null || startsAt > now) {
                    return false;
                }
            } else if (filterWhen === 'upcoming') {
                if (startsAt === null || startsAt <= now) {
                    return false;
                }
            } else if (filterWhen === 'needs_attendance') {
                if (item.status === 'cancelled') {
                    return false;
                }
                if (endsAt === null || endsAt > now) {
                    return false;
                }
                if ((item.attendances_count || 0) > 0) {
                    return false;
                }
            }

            if (!needle) {
                return true;
            }

            const haystack = [item.title, item.course?.title, item.teacher?.name]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.includes(needle);
        });
    }, [sessions, query, filterCourseId, filterWhen, filterStatus]);

    return (
        <AppLayout title="Progress">
            <PageHeader
                title="Attendance & progress"
                description={
                    canEditAttendance
                        ? 'Attendance fills in from portal Join Meet. Admins can correct marks here; teachers add lesson notes only.'
                        : canManage
                          ? 'Attendance is automatic from portal Join Meet. Use this page to review marks and add lesson notes.'
                          : 'Review lesson notes and attendance from your classes.'
                }
            />

            <div data-tour="progress-list">
            <Panel>
                <PanelHeader title="Sessions" count={filteredSessions.length} />
                {sessions.length > 0 ? (
                    <ListFilters>
                        <input
                            className={inputClass}
                            type="search"
                            placeholder="Search title, course…"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                        />
                        <select
                            className={selectClass}
                            value={filterCourseId}
                            onChange={(event) => setFilterCourseId(event.target.value)}
                        >
                            <option value="">All courses</option>
                            {filterCourses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>
                        <select
                            className={selectClass}
                            value={filterWhen}
                            onChange={(event) => setFilterWhen(event.target.value)}
                        >
                            <option value="all">All times</option>
                            <option value="past">Past & live</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="needs_attendance">Needs attendance</option>
                        </select>
                        <select
                            className={selectClass}
                            value={filterStatus}
                            onChange={(event) => setFilterStatus(event.target.value)}
                        >
                            <option value="">All statuses</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </ListFilters>
                ) : null}
                {sessions.length === 0 ? (
                    <EmptyState
                        title="No sessions yet"
                        description="When classes are scheduled, they appear here for notes and attendance review."
                    />
                ) : filteredSessions.length === 0 ? (
                    <EmptyState
                        title="No matching sessions"
                        description="Try a different search or adjust your filters."
                    />
                ) : (
                    <ul className="space-y-3">
                        {filteredSessions.map((item) => {
                            const attendanceItems = canManage ? attendanceBadges(item) : [];

                            return (
                            <li key={item.id} className="rounded-xl border border-slate-200 p-4">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <Link
                                            href={`/progress/${item.id}`}
                                            className="font-semibold text-slate-900 hover:text-sky-700"
                                        >
                                            {item.title}
                                        </Link>
                                        <div className="mt-1 text-xs text-slate-500">
                                            {item.course?.title}
                                            {item.starts_at ? ` · ${new Date(item.starts_at).toLocaleString()}` : ''}
                                        </div>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            <Badge variant="slate">{item.status}</Badge>
                                            {item.has_progress && <Badge variant="emerald">Notes saved</Badge>}
                                            {item.topic_covered && <Badge variant="sky">{item.topic_covered}</Badge>}
                                            {attendanceItems.map((badge) => (
                                                <Badge key={badge.key} variant={badge.variant}>
                                                    {badge.label}
                                                </Badge>
                                            ))}
                                        </div>
                                    </div>
                                    <RowAction as={Link} href={`/progress/${item.id}`} tone="sky">
                                        Open
                                    </RowAction>
                                </div>
                            </li>
                            );
                        })}
                    </ul>
                )}
            </Panel>
            </div>
        </AppLayout>
    );
}
