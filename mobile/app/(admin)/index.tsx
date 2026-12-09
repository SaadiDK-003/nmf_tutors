import { useCallback, useMemo, useState } from 'react';
import { Linking, Pressable, StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import {
  Badge,
  Button,
  EmptyState,
  ErrorBanner,
  HeroBand,
  LoadingState,
  Screen,
  ScreenScroll,
  SectionLabel,
} from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { isSessionOngoing } from '@/lib/session';
import { useSessionBoundaryRefresh, useTickingNow } from '@/lib/useTickingNow';

type Session = {
  id: number;
  title: string;
  starts_at?: string | null;
  ends_at?: string | null;
  join_message?: string;
  join_status?: string;
  can_join?: boolean;
  has_meet?: boolean;
  course?: { title?: string };
  teacher?: { name?: string };
};

type Stats = {
  pending_teacher_applications: number;
  pending_student_applications: number;
};

type Dashboard = {
  stats: Stats;
  upcoming_sessions: Session[];
};

function formatSessionWindow(session: Session): string | null {
  if (!session.starts_at) {
    return null;
  }

  const start = new Date(session.starts_at);
  const end = session.ends_at ? new Date(session.ends_at) : null;
  const startLabel = start.toLocaleString(undefined, {
    weekday: 'short',
    hour: 'numeric',
    minute: '2-digit',
  });

  if (!end) {
    return startLabel;
  }

  const endLabel = end.toLocaleTimeString(undefined, {
    hour: 'numeric',
    minute: '2-digit',
  });

  return `${startLabel} – ${endLabel}`;
}

function initialsFor(name?: string | null): string {
  if (!name?.trim()) {
    return 'A';
  }
  const parts = name.trim().split(/\s+/).slice(0, 2);
  return parts.map((part) => part[0]?.toUpperCase() ?? '').join('') || 'A';
}

export default function AdminHomeScreen() {
  const { user, unreadCount } = useAuth();
  const now = useTickingNow();
  const [data, setData] = useState<Dashboard | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [joiningId, setJoiningId] = useState<number | null>(null);

  const load = useCallback(async () => {
    try {
      setError(null);
      setData(await apiRequest<Dashboard>('/admin/dashboard'));
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
      const id = setInterval(() => {
        load();
      }, 30_000);
      return () => clearInterval(id);
    }, [load]),
  );

  const sessions = data?.upcoming_sessions ?? [];
  useSessionBoundaryRefresh(sessions, load);

  const liveSessions = useMemo(
    () => sessions.filter((session) => isSessionOngoing(session, now)).slice(0, 6),
    [sessions, now],
  );

  const join = async (sessionId: number) => {
    setJoiningId(sessionId);
    try {
      const result = await apiRequest<{ meet_url?: string; join_message?: string }>(
        `/admin/sessions/${sessionId}/join`,
        { method: 'POST' },
      );
      if (result.meet_url) {
        await Linking.openURL(result.meet_url);
      } else {
        setError(result.join_message || 'Unable to open Meet right now');
      }
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setJoiningId(null);
    }
  };

  if (loading) {
    return (
      <Screen variant="tabs">
        <LoadingState />
      </Screen>
    );
  }

  const stats = data?.stats;
  const firstName = user?.name?.split(' ')[0] || 'there';
  const pendingTeachers = stats?.pending_teacher_applications ?? 0;
  const pendingStudents = stats?.pending_student_applications ?? 0;
  const pending = pendingTeachers + pendingStudents;
  const liveCount = liveSessions.filter((session) => isSessionOngoing(session, now)).length;

  return (
    <ScreenScroll
      variant="tabs"
      refreshing={refreshing}
      onRefresh={() => {
        setRefreshing(true);
        load();
      }}
    >
      <HeroBand
        eyebrow="Admin"
        title={`Hi, ${firstName}`}
        hint={
          liveCount > 0
            ? `${liveCount} class${liveCount === 1 ? '' : 'es'} live now`
            : pending > 0
              ? `${pending} approval${pending === 1 ? '' : 's'} waiting`
              : 'You’re caught up'
        }
        right={
          <Pressable
            style={({ pressed }) => [styles.avatarChip, pressed && { opacity: 0.85 }]}
            onPress={() => router.push('/(admin)/account')}
            accessibilityRole="button"
            accessibilityLabel="Open account"
          >
            <Text style={styles.avatarText}>{initialsFor(user?.name)}</Text>
          </Pressable>
        }
      />

      {error ? <ErrorBanner message={error} /> : null}

      <SectionLabel>Live classes</SectionLabel>
      {liveSessions.length ? (
        <View style={styles.sessionStack}>
          {liveSessions.map((session) => {
            const windowLabel = formatSessionWindow(session);
            const teacher = session.teacher?.name;
            const course = session.course?.title;

            return (
              <View key={session.id} style={[styles.sessionRow, styles.sessionRowLive]}>
                <View style={styles.sessionTop}>
                  <Badge label="Live" tone="live" pulse />
                  {windowLabel ? <Text style={styles.sessionTime}>{windowLabel}</Text> : null}
                </View>
                <Text style={styles.sessionTitle} numberOfLines={1}>
                  {session.title}
                </Text>
                <Text style={styles.sessionMeta} numberOfLines={1}>
                  {[course && course !== session.title ? course : null, teacher ? `with ${teacher}` : null]
                    .filter(Boolean)
                    .join(' · ') || 'Class session'}
                </Text>
                {session.can_join ? (
                  <Button
                    title={joiningId === session.id ? 'Opening…' : 'Join Meet'}
                    icon="videocam"
                    tone="success"
                    size="compact"
                    onPress={() => join(session.id)}
                    disabled={joiningId === session.id}
                  />
                ) : session.join_message ? (
                  <Text style={styles.joinHint}>{session.join_message}</Text>
                ) : null}
              </View>
            );
          })}
        </View>
      ) : (
        <EmptyState
          title="No live classes right now"
          body="When a class is in progress, it appears here so you can jump into Meet for support."
          icon="videocam-off-outline"
        />
      )}

      {pending > 0 ? (
        <Pressable
          style={({ pressed }) => [styles.focusCard, pressed && { opacity: 0.92 }]}
          onPress={() => router.push('/(admin)/applications')}
        >
          <Text style={styles.focusEyebrow}>Needs attention</Text>
          <Text style={styles.focusTitle}>
            {pending} pending application{pending === 1 ? '' : 's'}
          </Text>
          <Text style={styles.focusBody}>
            {pendingTeachers > 0 ? `${pendingTeachers} teacher` : null}
            {pendingTeachers > 0 && pendingStudents > 0 ? ' · ' : null}
            {pendingStudents > 0 ? `${pendingStudents} student` : null}
          </Text>
          <Text style={styles.focusAction}>Review approvals →</Text>
        </Pressable>
      ) : null}

      <View style={styles.links}>
        <Pressable
          style={({ pressed }) => [styles.linkRow, pressed && { opacity: 0.88 }]}
          onPress={() => router.push('/(admin)/applications')}
        >
          <Text style={styles.linkTitle}>Approvals</Text>
          <Text style={styles.linkMeta}>{pending > 0 ? `${pending} waiting` : 'All clear'}</Text>
        </Pressable>
        <Pressable
          style={({ pressed }) => [styles.linkRow, pressed && { opacity: 0.88 }]}
          onPress={() => router.push('/(admin)/users')}
        >
          <Text style={styles.linkTitle}>Users</Text>
          <Text style={styles.linkMeta}>Activate / deactivate</Text>
        </Pressable>
        <Pressable
          style={({ pressed }) => [styles.linkRow, pressed && { opacity: 0.88 }]}
          onPress={() => router.push('/(admin)/notifications')}
        >
          <Text style={styles.linkTitle}>Alerts</Text>
          <Text style={styles.linkMeta}>
            {unreadCount > 0 ? `${unreadCount} unread` : 'All clear'}
          </Text>
        </Pressable>
      </View>
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  avatarChip: {
    width: 48,
    height: 48,
    borderRadius: 16,
    backgroundColor: 'rgba(0,212,254,0.16)',
    borderWidth: 1,
    borderColor: 'rgba(0,212,254,0.35)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: {
    fontFamily: fonts.sansBold,
    color: colors.cyan,
    fontSize: 15,
  },
  sessionStack: {
    gap: 10,
    marginBottom: spacing.md,
  },
  sessionRow: {
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    padding: spacing.md,
    gap: 6,
  },
  sessionRowLive: {
    borderColor: colors.liveBorder,
    backgroundColor: colors.liveBg,
  },
  sessionTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    marginBottom: 2,
  },
  sessionTitle: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    letterSpacing: -0.2,
  },
  sessionMeta: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
    lineHeight: 18,
  },
  sessionTime: {
    fontFamily: fonts.sansMedium,
    color: colors.inkSoft,
    fontSize: 12,
    flexShrink: 1,
    textAlign: 'right',
  },
  joinHint: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 12,
    marginTop: 4,
  },
  focusCard: {
    backgroundColor: colors.surface,
    borderRadius: radii.lg,
    borderWidth: 1,
    borderColor: colors.azure,
    padding: spacing.md,
    marginBottom: spacing.md,
  },
  focusEyebrow: {
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    letterSpacing: 0.5,
    textTransform: 'uppercase',
    color: colors.azure,
    marginBottom: 6,
  },
  focusTitle: {
    fontFamily: fonts.display,
    fontSize: 22,
    color: colors.ink,
    letterSpacing: -0.4,
  },
  focusBody: {
    fontFamily: fonts.sans,
    fontSize: 13,
    color: colors.muted,
    marginTop: 6,
  },
  focusAction: {
    fontFamily: fonts.sansBold,
    fontSize: 14,
    color: colors.azure,
    marginTop: 14,
  },
  links: {
    gap: 8,
  },
  linkRow: {
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.line,
    paddingHorizontal: spacing.md,
    paddingVertical: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  linkTitle: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 15,
  },
  linkMeta: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
  },
});
