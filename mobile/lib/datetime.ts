/** Local datetime helpers for mobile forms (no native picker dependency). */

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

/** Format a Date as `YYYY-MM-DD HH:mm` in the device timezone. */
export function formatLocalDateTime(date: Date): string {
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/**
 * Parse `YYYY-MM-DD HH:mm` or `YYYY-MM-DDTHH:mm` into a Date (local).
 * Returns null when the value cannot be parsed.
 */
export function parseLocalDateTime(value: string): Date | null {
  const trimmed = value.trim();
  if (!trimmed) {
    return null;
  }

  const match = trimmed.match(
    /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/,
  );
  if (!match) {
    return null;
  }

  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);
  const hour = Number(match[4] ?? '0');
  const minute = Number(match[5] ?? '0');
  const second = Number(match[6] ?? '0');
  const date = new Date(year, month - 1, day, hour, minute, second, 0);

  if (Number.isNaN(date.getTime())) {
    return null;
  }

  return date;
}

/** Convert a local datetime string to an ISO 8601 string for the API. */
export function localDateTimeToIso(value: string): string | null {
  const date = parseLocalDateTime(value);
  if (!date) {
    return null;
  }
  return date.toISOString();
}

function atLocal(dayOffset: number, hour: number, minute = 0): Date {
  const date = new Date();
  date.setDate(date.getDate() + dayOffset);
  date.setHours(hour, minute, 0, 0);
  return date;
}

export type DateTimePreset = {
  label: string;
  value: string;
};

/** Common due-date shortcuts for assignment create. */
export function dueDatePresets(now: Date = new Date()): DateTimePreset[] {
  const endOfTomorrow = atLocal(1, 23, 59);
  const inThreeDays = atLocal(3, 23, 59);
  const inOneWeek = atLocal(7, 23, 59);
  void now;
  return [
    { label: 'Tomorrow 11:59 PM', value: formatLocalDateTime(endOfTomorrow) },
    { label: 'In 3 days', value: formatLocalDateTime(inThreeDays) },
    { label: 'In 1 week', value: formatLocalDateTime(inOneWeek) },
  ];
}

/** Common session window shortcuts (1-hour classes). */
export function sessionWindowPresets(): { label: string; startsAt: string; endsAt: string }[] {
  const tomorrowTwo = atLocal(1, 14, 0);
  const tomorrowThree = atLocal(1, 15, 0);
  const tomorrowEvening = atLocal(1, 18, 0);
  const tomorrowEveningEnd = atLocal(1, 19, 0);
  const nextWeek = atLocal(7, 14, 0);
  const nextWeekEnd = atLocal(7, 15, 0);

  return [
    {
      label: 'Tomorrow 2–3 PM',
      startsAt: formatLocalDateTime(tomorrowTwo),
      endsAt: formatLocalDateTime(tomorrowThree),
    },
    {
      label: 'Tomorrow 6–7 PM',
      startsAt: formatLocalDateTime(tomorrowEvening),
      endsAt: formatLocalDateTime(tomorrowEveningEnd),
    },
    {
      label: 'Next week 2–3 PM',
      startsAt: formatLocalDateTime(nextWeek),
      endsAt: formatLocalDateTime(nextWeekEnd),
    },
  ];
}

/** Friendly one-line label for session lists. */
export function formatSessionWhen(startsAt?: string | null, endsAt?: string | null): string | null {
  if (!startsAt) {
    return null;
  }

  const start = new Date(startsAt);
  if (Number.isNaN(start.getTime())) {
    return null;
  }

  const startLabel = start.toLocaleString(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });

  if (!endsAt) {
    return startLabel;
  }

  const end = new Date(endsAt);
  if (Number.isNaN(end.getTime())) {
    return startLabel;
  }

  const endLabel = end.toLocaleTimeString(undefined, {
    hour: 'numeric',
    minute: '2-digit',
  });

  return `${startLabel} – ${endLabel}`;
}
