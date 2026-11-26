import { useEffect, useState } from 'react';
import { formatSessionWhen, isSessionOngoing, LiveNowBadge } from './TimetableCalendar';
import { Badge } from './ui';

const COURSE_DOTS = ['bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-rose-500'];

export function courseDotClass(index) {
    return COURSE_DOTS[index % COURSE_DOTS.length];
}

function pickDefaultExpandedId(sessions, focusSessionId = null, now = new Date()) {
    if (focusSessionId != null) {
        const focused = sessions.find((session) => String(session.id) === String(focusSessionId));
        if (focused) {
            return focused.id;
        }
    }

    const live = sessions.find((session) => isSessionOngoing(session, now));
    if (live) {
        return live.id;
    }

    return sessions.length === 1 ? sessions[0].id : null;
}

/**
 * Multi-class day list: compact rows, click to expand one class at a time.
 * Ongoing classes get a quiet Live badge and soft highlight.
 */
export default function DaySessionPanel({
    sessions,
    renderExpanded,
    emptyLabel = 'No classes on this day.',
    focusSessionId = null,
}) {
    const [, setTick] = useState(0);
    const [expandedId, setExpandedId] = useState(() => pickDefaultExpandedId(sessions, focusSessionId));

    useEffect(() => {
        const id = window.setInterval(() => setTick((value) => value + 1), 30_000);
        return () => window.clearInterval(id);
    }, []);

    useEffect(() => {
        setExpandedId(pickDefaultExpandedId(sessions, focusSessionId));
    }, [sessions, focusSessionId]);

    if (!sessions.length) {
        return (
            <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                {emptyLabel}
            </p>
        );
    }

    const now = new Date();

    return (
        <div className="space-y-3">
            {sessions.length > 1 && (
                <p className="text-xs font-medium text-slate-500">
                    {sessions.length} classes on this day — tap one to open details.
                </p>
            )}

            <ul className="space-y-2.5">
                {sessions.map((session, index) => {
                    const open = expandedId === session.id;
                    const live = isSessionOngoing(session, now);
                    const missed = Boolean(session.is_missed);

                    return (
                        <li
                            key={session.id}
                            className={`overflow-hidden rounded-2xl border transition ${
                                live
                                    ? 'border-emerald-300 bg-emerald-50/40'
                                    : missed
                                      ? 'border-rose-200 bg-rose-50/50'
                                      : open
                                        ? 'border-sky-300 bg-white shadow-[0_12px_32px_-20px_rgba(2,132,199,0.55)]'
                                        : 'border-slate-200/80 bg-slate-50/60 hover:border-sky-200 hover:bg-white'
                            }`}
                        >
                            <button
                                type="button"
                                onClick={() => setExpandedId(open ? null : session.id)}
                                className="flex w-full items-start gap-3 px-4 py-3.5 text-left"
                                aria-expanded={open}
                            >
                                <span
                                    className={`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${
                                        live ? 'bg-emerald-500' : missed ? 'bg-rose-500' : courseDotClass(index)
                                    }`}
                                    aria-hidden
                                />
                                <div className="min-w-0 flex-1 space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold text-slate-900">{session.title}</span>
                                        {live && <LiveNowBadge />}
                                        {missed && <Badge variant="rose">Missed</Badge>}
                                        {session.course?.title &&
                                            session.course.title.trim().toLowerCase() !==
                                                String(session.title || '')
                                                    .trim()
                                                    .toLowerCase() && (
                                                <Badge variant={index % 2 === 0 ? 'cyan' : 'sky'}>
                                                    {session.course.title}
                                                </Badge>
                                            )}
                                    </div>
                                    <div className="text-xs font-medium text-slate-500">
                                        {formatSessionWhen(session.starts_at, session.ends_at)}
                                    </div>
                                    {session.teacher?.name && (
                                        <div className="text-xs text-slate-500">
                                            Teacher: {session.teacher.name}
                                        </div>
                                    )}
                                    {session.course?.students?.length > 0 && (
                                        <div className="text-xs text-slate-500">
                                            Students:{' '}
                                            {session.course.students.map((student) => student.name).join(', ')}
                                        </div>
                                    )}
                                </div>
                                <span
                                    className={`mt-0.5 shrink-0 text-slate-400 transition ${open ? 'rotate-180' : ''}`}
                                    aria-hidden
                                >
                                    ▾
                                </span>
                            </button>

                            {open && (
                                <div className="border-t border-slate-100 bg-white px-4 py-4">
                                    {renderExpanded?.(session, () => setExpandedId(null))}
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
