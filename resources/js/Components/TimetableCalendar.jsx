import { usePage } from '@inertiajs/react';
import { Component, useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';

const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

class DayContentSafe extends Component {
    constructor(props) {
        super(props);
        this.state = { failed: false };
    }

    static getDerivedStateFromError() {
        return { failed: true };
    }

    componentDidCatch(error, info) {
        if (typeof console !== 'undefined') {
            console.error('Timetable day dialog failed:', error, info);
        }
    }

    componentDidUpdate(prevProps) {
        if (prevProps.selectedDay !== this.props.selectedDay && this.state.failed) {
            this.setState({ failed: false });
        }
    }

    render() {
        if (this.state.failed) {
            return (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-8 text-center">
                    <p className="text-sm font-medium text-rose-900">Could not load this day’s classes.</p>
                    <button
                        type="button"
                        className="mt-3 text-sm font-semibold text-rose-700 hover:text-rose-800"
                        onClick={this.props.onClose}
                    >
                        Close
                    </button>
                </div>
            );
        }

        const { renderDayContent, daySessions, selectedDay, focusSessionId, onClose } = this.props;

        if (typeof renderDayContent !== 'function') {
            return (
                <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    No schedule details available for this day.
                </p>
            );
        }

        return renderDayContent(daySessions, selectedDay, onClose, { focusSessionId });
    }
}
const WEEKDAYS_SHORT = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
const COURSE_DOTS = ['bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-rose-500'];

function courseDotClass(index) {
    return COURSE_DOTS[index % COURSE_DOTS.length];
}

/**
 * Fallback when shared Inertia prop meetJoinEarlyMinutes is unavailable.
 * Prefer portal Settings → meet_join_early_minutes.
 */
export const MEET_JOIN_EARLY_MINUTES = 10;

export function startOfDay(date) {
    const d = new Date(date);
    d.setHours(0, 0, 0, 0);
    return d;
}

export function toDatetimeLocalValue(value) {
    if (!value) {
        return '';
    }
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function sameDay(a, b) {
    return (
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate()
    );
}

function dayKey(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

/** Parse YYYY-MM-DD into a local start-of-day Date, or null. */
export function parseDayKey(value) {
    if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return null;
    }
    const [year, month, day] = value.split('-').map(Number);
    return startOfDay(new Date(year, month - 1, day));
}

/**
 * Read ?day=YYYY-MM-DD&session=id from an Inertia page URL (or location search).
 * @returns {{ day: string|null, sessionId: number|null }}
 */
export function timetableFocusFromUrl(url) {
    const query = (url || '').includes('?') ? url.split('?')[1] : '';
    const params = new URLSearchParams(query);
    const day = params.get('day');
    const session = params.get('session');
    const sessionId = session && /^\d+$/.test(session) ? Number(session) : null;

    return {
        day: day && /^\d{4}-\d{2}-\d{2}$/.test(day) ? day : null,
        sessionId,
    };
}

function addMonths(date, amount) {
    const next = new Date(date);
    next.setDate(1);
    next.setMonth(next.getMonth() + amount);
    return next;
}

function monthLabel(date) {
    return date.toLocaleDateString([], { month: 'long', year: 'numeric' });
}

function buildMonthCells(monthDate) {
    const first = new Date(monthDate.getFullYear(), monthDate.getMonth(), 1);
    const startOffset = (first.getDay() + 6) % 7;
    const gridStart = new Date(first);
    gridStart.setDate(first.getDate() - startOffset);

    return Array.from({ length: 42 }, (_, index) => {
        const day = new Date(gridStart);
        day.setDate(gridStart.getDate() + index);
        return day;
    });
}

export function sessionsOnDay(sessions, day) {
    if (!day) {
        return [];
    }
    const key = dayKey(startOfDay(day));
    return [...sessions]
        .filter((session) => {
            const start = new Date(session.starts_at);
            return !Number.isNaN(start.getTime()) && dayKey(start) === key;
        })
        .sort((a, b) => new Date(a.starts_at) - new Date(b.starts_at));
}

export function formatSessionWhen(startsAt, endsAt) {
    const start = new Date(startsAt);
    const end = endsAt ? new Date(endsAt) : null;
    const date = start.toLocaleDateString([], { weekday: 'short', month: 'short', day: 'numeric' });
    const startTime = start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const endTime = end ? end.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : null;
    return endTime ? `${date} · ${startTime} – ${endTime}` : `${date} · ${startTime}`;
}

/** True while now is between starts_at and ends_at (inclusive). */
export function isSessionOngoing(session, now = new Date()) {
    if (!session?.starts_at) {
        return false;
    }
    const start = new Date(session.starts_at);
    if (Number.isNaN(start.getTime())) {
        return false;
    }
    const end = session.ends_at
        ? new Date(session.ends_at)
        : new Date(start.getTime() + 60 * 60 * 1000);
    if (Number.isNaN(end.getTime())) {
        return false;
    }
    return now >= start && now <= end;
}

export function LiveNowBadge({ className = '' }) {
    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-800 ring-1 ring-inset ring-emerald-200/80 ${className}`}
        >
            <span className="relative flex h-1.5 w-1.5" aria-hidden>
                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60" />
                <span className="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500" />
            </span>
            Live
        </span>
    );
}

/**
 * @returns {{ canJoin: boolean, status: 'missing'|'too_early'|'open'|'ended', opensAt?: Date, endsAt?: Date, message: string }}
 */
export function getMeetJoinState(session, now = new Date(), earlyMinutes = MEET_JOIN_EARLY_MINUTES) {
    if (!session?.meet_link) {
        return {
            canJoin: false,
            status: 'missing',
            message: 'Meet link not ready yet',
        };
    }

    const start = new Date(session.starts_at);
    const endsAt = session.ends_at
        ? new Date(session.ends_at)
        : new Date(start.getTime() + 60 * 60 * 1000);
    const opensAt = new Date(start.getTime() - earlyMinutes * 60 * 1000);

    if (Number.isNaN(start.getTime())) {
        return { canJoin: false, status: 'missing', message: 'Invalid class time' };
    }

    if (now < opensAt) {
        return {
            canJoin: false,
            status: 'too_early',
            opensAt,
            endsAt,
            message: `Join opens ${earlyMinutes} minutes before class (${opensAt.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
            })})`,
        };
    }

    if (now > endsAt) {
        return {
            canJoin: false,
            status: 'ended',
            opensAt,
            endsAt,
            message: 'This class has ended',
        };
    }

    return {
        canJoin: true,
        status: 'open',
        opensAt,
        endsAt,
        message: 'Class is open — you can join now',
    };
}

function portalJoinHref(session) {
    if (session?.join_url) {
        return session.join_url;
    }

    // Teachers/admins often receive raw meet_link; still route Join Meet through the app
    // so teacher_joined_at / student joined_at are recorded.
    if (session?.id && (session?.meet_link || session?.has_meet)) {
        return `/sessions/${session.id}/join`;
    }

    return null;
}

export function JoinMeetControl({ session, earlyMinutes, alwaysAllow = false }) {
    const pageEarly = usePage().props?.meetJoinEarlyMinutes;
    const resolvedEarly =
        typeof earlyMinutes === 'number' && Number.isFinite(earlyMinutes)
            ? Math.max(1, Math.min(10, earlyMinutes))
            : typeof pageEarly === 'number' && Number.isFinite(pageEarly)
              ? Math.max(1, Math.min(10, pageEarly))
              : MEET_JOIN_EARLY_MINUTES;
    const [, setTick] = useState(0);

    useEffect(() => {
        if (alwaysAllow) {
            return undefined;
        }
        const id = window.setInterval(() => setTick((value) => value + 1), 15_000);
        return () => window.clearInterval(id);
    }, [alwaysAllow]);

    const joinHref = portalJoinHref(session);
    const hasMeet = Boolean(session?.has_meet ?? session?.meet_link ?? session?.join_url ?? joinHref);
    const joinMeetClass =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white shadow-[0_8px_20px_-12px_rgba(2,132,199,0.7)] transition hover:bg-sky-500';

    if (!hasMeet || !joinHref) {
        return (
            <span className="inline-flex rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-500">
                Meet link pending
            </span>
        );
    }

    if (alwaysAllow) {
        return (
            <a href={joinHref} target="_blank" rel="noreferrer" className={joinMeetClass}>
                Join Meet <span aria-hidden="true">↗</span>
            </a>
        );
    }

    const state = session?.join_opens_at
        ? getMeetJoinState(
              {
                  starts_at: session.starts_at,
                  ends_at: session.ends_at ?? session.join_ends_at,
                  meet_link: joinHref || 'pending',
              },
              new Date(),
              resolvedEarly,
          )
        : getMeetJoinState(
              {
                  starts_at: session.starts_at,
                  ends_at: session.ends_at,
                  meet_link: joinHref || 'pending',
              },
              new Date(),
              resolvedEarly,
          );

    if (state.canJoin && joinHref) {
        return (
            <a href={joinHref} className={joinMeetClass}>
                Join Meet <span aria-hidden="true">↗</span>
            </a>
        );
    }

    return (
        <div className="space-y-1">
            <span className="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-400">
                Join Meet
            </span>
            <p className="max-w-[14rem] text-[11px] font-medium leading-snug text-slate-500">
                {session?.join_message || state.message}
            </p>
        </div>
    );
}

/**
 * Month calendar. Clicking today/future days opens an on-page dialog with that day's classes.
 * Past days are visible but not selectable (deep links can still open a day popup).
 */
export default function TimetableCalendar({
    sessions = [],
    emptyLabel = 'No classes this month',
    renderDayContent,
    focusDay = null,
    focusSessionId = null,
}) {
    const today = useMemo(() => startOfDay(new Date()), []);
    const focusDate = useMemo(() => parseDayKey(focusDay), [focusDay]);

    const initialMonth = useMemo(() => {
        if (focusDate) {
            return new Date(focusDate.getFullYear(), focusDate.getMonth(), 1);
        }
        const upcoming = [...sessions]
            .map((s) => new Date(s.starts_at))
            .filter((d) => !Number.isNaN(d.getTime()) && d >= today)
            .sort((a, b) => a - b)[0];
        const anchor = upcoming || today;
        return new Date(anchor.getFullYear(), anchor.getMonth(), 1);
    }, []);

    const [month, setMonth] = useState(initialMonth);
    const [selectedDay, setSelectedDay] = useState(() => focusDate);
    const [, setTick] = useState(0);

    useEffect(() => {
        const id = window.setInterval(() => setTick((value) => value + 1), 30_000);
        return () => window.clearInterval(id);
    }, []);

    // Open / refresh the day popup when arriving from an alert deep link.
    useEffect(() => {
        if (!focusDate) {
            return;
        }
        setMonth(new Date(focusDate.getFullYear(), focusDate.getMonth(), 1));
        setSelectedDay(focusDate);
    }, [focusDay]);

    const now = new Date();

    const sessionsByDay = useMemo(() => {
        const map = new Map();
        sessions.forEach((session) => {
            const start = new Date(session.starts_at);
            if (Number.isNaN(start.getTime())) {
                return;
            }
            const key = dayKey(start);
            if (!map.has(key)) {
                map.set(key, []);
            }
            map.get(key).push(session);
        });
        map.forEach((list) => list.sort((a, b) => new Date(a.starts_at) - new Date(b.starts_at)));
        return map;
    }, [sessions]);

    const cells = useMemo(() => buildMonthCells(month), [month]);
    const monthSessionCount = useMemo(() => {
        let total = 0;
        cells.forEach((day) => {
            if (day.getMonth() === month.getMonth() && day >= today) {
                total += sessionsByDay.get(dayKey(day))?.length ?? 0;
            }
        });
        return total;
    }, [cells, month, sessionsByDay, today]);

    const daySessions = selectedDay ? sessionsOnDay(sessions, selectedDay) : [];
    const dayLabel = selectedDay
        ? selectedDay.toLocaleDateString([], { weekday: 'long', month: 'long', day: 'numeric' })
        : '';

    useEffect(() => {
        if (!selectedDay) {
            return undefined;
        }
        const onKey = (event) => {
            if (event.key === 'Escape') {
                setSelectedDay(null);
            }
        };
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKey);
        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', onKey);
        };
    }, [selectedDay]);

    const dialog =
        selectedDay && typeof document !== 'undefined'
            ? createPortal(
                  <div className="fixed inset-0 z-[200] flex items-end justify-center p-0 sm:items-center sm:p-4">
                      <button
                          type="button"
                          className="absolute inset-0 bg-slate-950/50 backdrop-blur-[1px]"
                          aria-label="Close day details"
                          onClick={() => setSelectedDay(null)}
                      />
                      <div
                          role="dialog"
                          aria-modal="true"
                          aria-labelledby="timetable-day-title"
                          className="relative z-10 flex max-h-[min(92dvh,920px)] w-full max-w-2xl flex-col rounded-t-3xl border border-slate-200 bg-white shadow-2xl sm:max-h-[min(88vh,880px)] sm:rounded-3xl"
                      >
                          <div className="mx-auto mt-2 h-1 w-10 shrink-0 rounded-full bg-slate-200 sm:hidden" />
                          <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5 sm:py-4">
                              <div className="min-w-0">
                                  <p className="text-[11px] font-semibold uppercase tracking-wide text-sky-700">
                                      Day schedule
                                  </p>
                                  <h3
                                      id="timetable-day-title"
                                      className="mt-1 font-display text-base font-semibold text-slate-900 sm:text-lg"
                                  >
                                      {dayLabel}
                                  </h3>
                                  <p className="mt-0.5 text-sm text-slate-500">
                                      {daySessions.length} class{daySessions.length === 1 ? '' : 'es'}
                                  </p>
                              </div>
                              <button
                                  type="button"
                                  onClick={() => setSelectedDay(null)}
                                  className="shrink-0 rounded-xl border border-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                              >
                                  Close
                              </button>
                          </div>
                          <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4 sm:px-5">
                              {daySessions.length === 0 ? (
                                  <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                                      No classes on this day.
                                  </p>
                              ) : (
                                  <DayContentSafe
                                      renderDayContent={renderDayContent}
                                      daySessions={daySessions}
                                      selectedDay={selectedDay}
                                      focusSessionId={focusSessionId}
                                      onClose={() => setSelectedDay(null)}
                                  />
                              )}
                          </div>
                      </div>
                  </div>,
                  document.body,
              )
            : null;

    return (
        <div className="space-y-3 sm:space-y-4" data-tour="timetable-calendar">
            <div className="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                <div className="flex items-center gap-1.5 sm:gap-2">
                    <button
                        type="button"
                        onClick={() => setMonth((current) => addMonths(current, -1))}
                        className="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-sky-200 hover:text-sky-700"
                        aria-label="Previous month"
                    >
                        ‹
                    </button>
                    <div className="min-w-[8.5rem] text-center sm:min-w-[10rem]">
                        <div className="font-display text-sm font-semibold text-slate-900 sm:text-base">
                            {monthLabel(month)}
                        </div>
                        <div className="text-[11px] text-slate-500 sm:text-xs">
                            {monthSessionCount} upcoming class{monthSessionCount === 1 ? '' : 'es'}
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => setMonth((current) => addMonths(current, 1))}
                        className="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-sky-200 hover:text-sky-700"
                        aria-label="Next month"
                    >
                        ›
                    </button>
                </div>
                <button
                    type="button"
                    onClick={() => {
                        const now = startOfDay(new Date());
                        setMonth(new Date(now.getFullYear(), now.getMonth(), 1));
                        setSelectedDay(now);
                    }}
                    className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-sky-200 hover:text-sky-700"
                >
                    Today
                </button>
            </div>

            <p className="text-[11px] text-slate-500 sm:text-xs">
                Past dates are locked. Tap today or a future date to open that day’s classes.
            </p>

            <div className="grid grid-cols-7 gap-0.5 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400 sm:gap-1 sm:text-[11px]">
                {WEEKDAYS.map((label, index) => (
                    <div key={label} className="py-1">
                        <span className="sm:hidden">{WEEKDAYS_SHORT[index]}</span>
                        <span className="hidden sm:inline">{label}</span>
                    </div>
                ))}
            </div>

            <div className="-mx-1 overflow-x-auto px-1 sm:mx-0 sm:overflow-visible sm:px-0">
                <div className="grid min-w-[20rem] grid-cols-7 gap-1 sm:min-w-0 sm:gap-1.5">
                    {cells.map((day) => {
                        const inMonth = day.getMonth() === month.getMonth();
                        const key = dayKey(day);
                        const dayList = sessionsByDay.get(key) ?? [];
                        const isToday = sameDay(day, today);
                        const isPast = day < today;
                        const hasMissed = dayList.some((session) => session.is_missed);
                        const isSelectable = !isPast || dayList.length > 0;
                        const hasLive = !isPast && dayList.some((session) => isSessionOngoing(session, now));
                        const preview = dayList.slice(0, 3);
                        const extra = dayList.length - preview.length;

                        return (
                            <button
                                key={key}
                                type="button"
                                disabled={!isSelectable}
                                onClick={() => {
                                    if (isSelectable) {
                                        setSelectedDay(startOfDay(day));
                                    }
                                }}
                                title={
                                    !isSelectable
                                        ? 'Past date — not selectable'
                                        : hasLive
                                          ? 'Class in progress — tap to open'
                                          : hasMissed
                                            ? 'Missed class — tap to open'
                                            : undefined
                                }
                                className={`min-h-[3.75rem] rounded-lg border p-1 text-left transition sm:min-h-[6.25rem] sm:rounded-xl sm:p-2 ${
                                    !isSelectable
                                        ? 'cursor-not-allowed border-slate-100 bg-slate-50/80 opacity-55'
                                        : hasLive
                                          ? 'border-emerald-300 bg-emerald-50/50 hover:border-emerald-400'
                                          : hasMissed
                                            ? 'border-rose-200 bg-rose-50/40 hover:border-rose-300'
                                            : isPast && dayList.length > 0
                                              ? 'border-slate-200 bg-slate-50/90 opacity-90 hover:border-slate-300'
                                              : isToday
                                                ? 'border-cyan-300 bg-cyan-50/60 hover:border-sky-300'
                                                : inMonth
                                                  ? 'border-slate-200 bg-white hover:border-sky-200 hover:bg-sky-50/40'
                                                  : 'border-transparent bg-slate-50/60 text-slate-400 hover:border-slate-200'
                                }`}
                            >
                                <div className="flex items-center justify-between gap-0.5">
                                    <span
                                        className={`inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums sm:h-6 sm:w-6 sm:text-xs ${
                                            hasLive
                                                ? 'bg-emerald-600 text-white'
                                                : isToday
                                                  ? 'bg-cyan-600 text-white'
                                                  : isPast
                                                    ? 'text-slate-400'
                                                    : inMonth
                                                      ? 'text-slate-800'
                                                      : 'text-slate-400'
                                        }`}
                                    >
                                        {day.getDate()}
                                    </span>
                                    {hasLive ? (
                                        <span className="rounded-full bg-emerald-50 px-1 py-0.5 text-[8px] font-semibold uppercase tracking-wide text-emerald-800 ring-1 ring-inset ring-emerald-200/80 sm:px-1.5 sm:text-[9px]">
                                            Live
                                        </span>
                                    ) : (
                                        dayList.length > 0 && (
                                            <span
                                                className={`rounded-full px-1 py-0.5 text-[9px] font-bold tabular-nums sm:px-1.5 sm:text-[10px] ${
                                                    isPast
                                                        ? 'bg-slate-200 text-slate-500'
                                                        : 'bg-sky-100 text-sky-800 sm:bg-slate-100 sm:text-slate-600'
                                                }`}
                                            >
                                                {dayList.length}
                                            </span>
                                        )
                                    )}
                                </div>

                                {/* Mobile: colored dots per class. Desktop: time + title preview */}
                                <div className="mt-1 flex flex-wrap gap-0.5 sm:hidden">
                                    {dayList.slice(0, 4).map((session, index) => (
                                        <span
                                            key={session.id}
                                            className={`h-1.5 w-1.5 rounded-full ${
                                                isPast
                                                    ? 'bg-slate-300'
                                                    : isSessionOngoing(session, now)
                                                      ? 'bg-emerald-500 ring-1 ring-emerald-300'
                                                      : courseDotClass(index)
                                            }`}
                                        />
                                    ))}
                                    {dayList.length > 4 && (
                                        <span className="text-[9px] font-bold text-slate-400">+{dayList.length - 4}</span>
                                    )}
                                </div>

                                <div className="mt-1.5 hidden space-y-1 sm:block">
                                    {preview.map((session, index) => {
                                        const live = !isPast && isSessionOngoing(session, now);
                                        return (
                                            <div
                                                key={session.id}
                                                className={`truncate rounded-md px-1.5 py-0.5 text-[10px] font-semibold leading-tight ${
                                                    isPast
                                                        ? 'bg-slate-200/80 text-slate-500'
                                                        : live
                                                          ? 'bg-emerald-100 text-emerald-900'
                                                          : index === 0
                                                            ? 'bg-sky-100/90 text-sky-900'
                                                            : index === 1
                                                              ? 'bg-emerald-100/90 text-emerald-900'
                                                              : 'bg-amber-100/90 text-amber-950'
                                                }`}
                                                title={`${live ? 'Live · ' : ''}${session.course?.title ? session.course.title + ' · ' : ''}${session.title}`}
                                            >
                                                {live ? '● ' : ''}
                                                {new Date(session.starts_at).toLocaleTimeString([], {
                                                    hour: '2-digit',
                                                    minute: '2-digit',
                                                })}{' '}
                                                {session.course?.title || session.title}
                                            </div>
                                        );
                                    })}
                                    {extra > 0 && (
                                        <div className="px-1 text-[10px] font-medium text-slate-500">
                                            +{extra} more
                                        </div>
                                    )}
                                </div>
                            </button>
                        );
                    })}
                </div>
            </div>

            {monthSessionCount === 0 && (
                <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-3 text-center text-sm text-slate-500">
                    {emptyLabel}
                </p>
            )}

            {dialog}
        </div>
    );
}
