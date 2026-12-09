/** True while now is between starts_at and ends_at (matches web portal Live badge). */
export function isSessionOngoing(
  session: { starts_at?: string | null; ends_at?: string | null },
  now: Date = new Date(),
): boolean {
  if (!session.starts_at) {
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
