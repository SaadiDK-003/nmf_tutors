/** User-friendly relative timestamps for lists and due dates. */

function startOfLocalDay(date: Date): Date {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function dayDiff(from: Date, to: Date): number {
  const ms = startOfLocalDay(to).getTime() - startOfLocalDay(from).getTime();
  return Math.round(ms / 86_400_000);
}

function plural(count: number, unit: string): string {
  return `${count} ${unit}${count === 1 ? '' : 's'}`;
}

/** Friendly relative time for alerts, applied dates, submissions. */
export function formatRelativeTime(value?: string | null, now: Date = new Date()): string {
  if (!value) {
    return '';
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '';
  }

  const diffMs = date.getTime() - now.getTime();
  const absSec = Math.round(Math.abs(diffMs) / 1000);
  const past = diffMs <= 0;

  if (absSec < 45) {
    return 'Just now';
  }

  const absMin = Math.round(absSec / 60);
  if (absMin < 60) {
    const label = plural(absMin, 'minute');
    return past ? `${label} ago` : `in ${label}`;
  }

  const absHr = Math.round(absMin / 60);
  if (absHr < 24) {
    const label = plural(absHr, 'hour');
    return past ? `${label} ago` : `in ${label}`;
  }

  const days = Math.abs(dayDiff(now, date));
  if (days === 1) {
    return past ? 'Yesterday' : 'Tomorrow';
  }
  if (days < 7) {
    const label = plural(days, 'day');
    return past ? `${label} ago` : `in ${label}`;
  }

  return date.toLocaleDateString(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
  });
}

/**
 * Full due-date sentence for assignment lists/detail.
 * Examples: "Due today", "Due tomorrow", "Due in 3 days", "Overdue by 2 days".
 */
export function formatDueLabel(value?: string | null, now: Date = new Date()): string {
  if (!value) {
    return '';
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '';
  }

  const days = dayDiff(now, date);

  if (days === 0) {
    return 'Due today';
  }
  if (days === 1) {
    return 'Due tomorrow';
  }
  if (days === -1) {
    return 'Overdue since yesterday';
  }
  if (days > 1 && days < 7) {
    return `Due in ${plural(days, 'day')}`;
  }
  if (days < -1 && days > -7) {
    return `Overdue by ${plural(Math.abs(days), 'day')}`;
  }

  const when = date.toLocaleDateString(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
  });

  return days < 0 ? `Overdue · was due ${when}` : `Due ${when}`;
}

/** Plain-language labels for assignment / submission status codes. */
export function formatAssignmentStatus(status?: string | null): string {
  switch (status) {
    case 'published':
      return 'Open';
    case 'closed':
      return 'Closed';
    case 'draft':
      return 'Draft';
    case 'submitted':
      return 'Submitted';
    case 'returned':
      return 'Feedback sent';
    case 'graded':
      return 'Graded';
    default:
      return status ? status.replace(/_/g, ' ') : '';
  }
}
