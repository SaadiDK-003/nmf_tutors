/** Timetable helpers — mirrors portal TimetableCalendar day/month logic. */

export type TimetableSession = {
  id: number;
  starts_at?: string | null;
  ends_at?: string | null;
  is_missed?: boolean;
  can_join?: boolean;
};

export function startOfDay(date: Date): Date {
  const next = new Date(date);
  next.setHours(0, 0, 0, 0);
  return next;
}

export function sameDay(a: Date, b: Date): boolean {
  return (
    a.getFullYear() === b.getFullYear() &&
    a.getMonth() === b.getMonth() &&
    a.getDate() === b.getDate()
  );
}

export function dayKey(date: Date): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function parseDayKey(value: string | null | undefined): Date | null {
  if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return null;
  }
  const [year, month, day] = value.split('-').map(Number);
  return startOfDay(new Date(year, month - 1, day));
}

export function addMonths(date: Date, amount: number): Date {
  const next = new Date(date);
  next.setDate(1);
  next.setMonth(next.getMonth() + amount);
  return next;
}

export function monthLabel(date: Date): string {
  return date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
}

/** Monday-first 6×7 grid covering the month (same as portal). */
export function buildMonthCells(monthDate: Date): Date[] {
  const first = new Date(monthDate.getFullYear(), monthDate.getMonth(), 1);
  const startOffset = (first.getDay() + 6) % 7;
  const gridStart = new Date(first);
  gridStart.setDate(first.getDate() - startOffset);

  return Array.from({ length: 42 }, (_, index) => {
    const day = new Date(gridStart);
    day.setDate(gridStart.getDate() + index);
    return startOfDay(day);
  });
}

export function sessionsOnDay<T extends TimetableSession>(sessions: T[], day: Date | null): T[] {
  if (!day) {
    return [];
  }
  const key = dayKey(startOfDay(day));
  return [...sessions]
    .filter((session) => {
      if (!session.starts_at) {
        return false;
      }
      const start = new Date(session.starts_at);
      return !Number.isNaN(start.getTime()) && dayKey(start) === key;
    })
    .sort((a, b) => new Date(a.starts_at!).getTime() - new Date(b.starts_at!).getTime());
}

export function groupSessionsByDay<T extends TimetableSession>(sessions: T[]): Map<string, T[]> {
  const map = new Map<string, T[]>();
  sessions.forEach((session) => {
    if (!session.starts_at) {
      return;
    }
    const start = new Date(session.starts_at);
    if (Number.isNaN(start.getTime())) {
      return;
    }
    const key = dayKey(start);
    const list = map.get(key) ?? [];
    list.push(session);
    map.set(key, list);
  });
  map.forEach((list) => list.sort((a, b) => new Date(a.starts_at!).getTime() - new Date(b.starts_at!).getTime()));
  return map;
}

export type DayMarker = 'live' | 'missed' | 'upcoming' | 'past';

export function dayMarkersForSessions(
  daySessions: TimetableSession[],
  now: Date = new Date(),
  isLive: (session: TimetableSession, now: Date) => boolean,
): DayMarker[] {
  const markers = new Set<DayMarker>();
  daySessions.forEach((session) => {
    if (isLive(session, now)) {
      markers.add('live');
      return;
    }
    if (session.is_missed) {
      markers.add('missed');
      return;
    }
    if (!session.starts_at) {
      return;
    }
    const start = new Date(session.starts_at);
    if (Number.isNaN(start.getTime())) {
      return;
    }
    markers.add(start >= now ? 'upcoming' : 'past');
  });
  return [...markers];
}

/** Prefer today if it has classes; else nearest upcoming session day; else today. */
export function defaultSelectedDay<T extends TimetableSession>(
  sessions: T[],
  now: Date = new Date(),
): Date {
  const today = startOfDay(now);
  if (sessionsOnDay(sessions, today).length > 0) {
    return today;
  }

  const upcoming = [...sessions]
    .map((session) => (session.starts_at ? new Date(session.starts_at) : null))
    .filter((date): date is Date => Boolean(date) && !Number.isNaN(date!.getTime()) && date! >= now)
    .sort((a, b) => a.getTime() - b.getTime())[0];

  if (upcoming) {
    return startOfDay(upcoming);
  }

  return today;
}

export function formatSessionWhen(startsAt?: string | null, endsAt?: string | null): string {
  if (!startsAt) {
    return '';
  }
  const start = new Date(startsAt);
  if (Number.isNaN(start.getTime())) {
    return '';
  }
  const end = endsAt ? new Date(endsAt) : null;
  const startTime = start.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
  if (!end || Number.isNaN(end.getTime())) {
    return startTime;
  }
  const endTime = end.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
  return `${startTime} – ${endTime}`;
}

export function formatDayHeading(day: Date): string {
  return day.toLocaleDateString(undefined, {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
  });
}

export const WEEKDAY_LABELS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as const;
