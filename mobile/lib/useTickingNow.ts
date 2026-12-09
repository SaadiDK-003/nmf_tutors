import { useCallback, useEffect, useState } from 'react';
import { useFocusEffect } from 'expo-router';

/**
 * Keeps a `now` clock fresh while the screen is focused so Live / join badges
 * flip without a manual reload (matches web JoinMeetControl ~15s tick).
 */
export function useTickingNow(intervalMs = 15_000): Date {
  const [now, setNow] = useState(() => new Date());

  useFocusEffect(
    useCallback(() => {
      setNow(new Date());
      const id = setInterval(() => setNow(new Date()), intervalMs);
      return () => clearInterval(id);
    }, [intervalMs]),
  );

  return now;
}

/**
 * Fire once when the soonest upcoming `starts_at` / `ends_at` boundary arrives
 * so Live flips close to the exact minute, not only on the 15s tick.
 */
export function useSessionBoundaryRefresh(
  sessions: Array<{ starts_at?: string | null; ends_at?: string | null }>,
  onBoundary: () => void,
): void {
  useEffect(() => {
    const now = Date.now();
    const times = sessions
      .flatMap((session) => [session.starts_at, session.ends_at])
      .map((value) => (value ? new Date(value).getTime() : NaN))
      .filter((time) => Number.isFinite(time) && time > now)
      .sort((a, b) => a - b);

    const next = times[0];
    if (!next) {
      return;
    }

    const delay = Math.min(next - now + 250, 2_147_000_000);
    const id = setTimeout(() => {
      onBoundary();
    }, delay);

    return () => clearTimeout(id);
  }, [sessions, onBoundary]);
}
