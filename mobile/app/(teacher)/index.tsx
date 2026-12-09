import { useCallback, useState } from 'react';
import { Linking, Pressable, StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import {
  Badge,
  Button,
  Card,
  EmptyState,
  ErrorBanner,
  HeroBand,
  LoadingState,
  Screen,
  ScreenScroll,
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
  can_join?: boolean;
  course?: { title?: string };
};

type Dashboard = {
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
    return 'T';
  }

  const parts = name.trim().split(/\s+/).slice(0, 2);
  return parts.map((part) => part[0]?.toUpperCase() ?? '').join('') || 'T';
}

export default function TeacherHomeScreen() {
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
      setData(await apiRequest<Dashboard>('/teacher/dashboard'));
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

  // Only show sessions that are joinable or live — home is for joining, not browsing.
  const focusSessions = (data?.upcoming_sessions ?? []).filter(
    (session) => session.can_join || isSessionOngoing(session, now),
  );
  useSessionBoundaryRefresh(data?.upcoming_sessions ?? [], load);

  const join = async (sessionId: number) => {
    setJoiningId(sessionId);
    try {
      const result = await apiRequest<{ meet_url?: string; join_message?: string }>(
        `/teacher/sessions/${sessionId}/join`,
        { method: 'POST' },
      );
      if (result.meet_url) {
        await Linking.openURL(result.meet_url);
      } else {
        setError(result.join_message || 'Unable to join right now');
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

  const firstName = user?.name?.split(' ')[0] || 'there';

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
        eyebrow="Instructor"
        title={`Hi, ${firstName}`}
        hint={focusSessions.length > 0 ? 'Your class is ready' : 'Nothing to join right now'}
        right={
          <Pressable
            style={({ pressed }) => [styles.avatarChip, pressed && { opacity: 0.85 }]}
            onPress={() => router.push('/(teacher)/account')}
            accessibilityRole="button"
            accessibilityLabel="Open account"
          >
            <Text style={styles.avatarText}>{initialsFor(user?.name)}</Text>
          </Pressable>
        }
      />

      {error ? <ErrorBanner message={error} /> : null}

      {focusSessions.length ? (
        focusSessions.slice(0, 2).map((session) => {
          const live = isSessionOngoing(session, now);
          const windowLabel = formatSessionWindow(session);

          return (
            <Card key={session.id} tone={live ? 'live' : 'default'} accent={live ? 'emerald' : 'azure'}>
              <View style={styles.liveHeader}>
                {live ? <Badge label="Live" tone="live" pulse /> : <Badge label="Join open" tone="cyan" />}
              </View>
              <Text style={styles.cardTitle}>{session.title}</Text>
              {session.course?.title && session.course.title !== session.title ? (
                <Text style={styles.cardMeta}>{session.course.title}</Text>
              ) : null}
              {windowLabel ? <Text style={styles.sessionTime}>{windowLabel}</Text> : null}
              {session.join_message ? <Text style={styles.joinMessage}>{session.join_message}</Text> : null}
              {session.can_join ? (
                <Button
                  title={joiningId === session.id ? 'Opening…' : 'Join Meet'}
                  icon="videocam"
                  tone={live ? 'success' : 'primary'}
                  onPress={() => join(session.id)}
                  disabled={joiningId === session.id}
                />
              ) : null}
            </Card>
          );
        })
      ) : (
        <EmptyState
          title="No class to join"
          body="Open Schedule for your timetable. Course setup stays on the web portal."
          icon="videocam-off-outline"
        />
      )}

      {unreadCount > 0 ? (
        <Pressable
          style={({ pressed }) => [styles.alertLink, pressed && { opacity: 0.88 }]}
          onPress={() => router.push('/(teacher)/notifications')}
        >
          <Text style={styles.alertLinkText}>
            {unreadCount} unread alert{unreadCount === 1 ? '' : 's'}
          </Text>
          <Text style={styles.alertLinkAction}>View</Text>
        </Pressable>
      ) : null}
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
  liveHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  cardTitle: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 18,
    letterSpacing: -0.2,
  },
  cardMeta: {
    fontFamily: fonts.sans,
    color: colors.muted,
    marginTop: 4,
    fontSize: 13,
    lineHeight: 18,
  },
  sessionTime: {
    fontFamily: fonts.sansMedium,
    color: colors.inkSoft,
    marginTop: 8,
    fontSize: 13,
  },
  joinMessage: {
    fontFamily: fonts.sansSemi,
    color: colors.liveText,
    marginTop: 10,
    marginBottom: 4,
  },
  alertLink: {
    marginTop: spacing.md,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.line,
    paddingHorizontal: spacing.md,
    paddingVertical: 14,
  },
  alertLinkText: {
    fontFamily: fonts.sansSemi,
    color: colors.ink,
    fontSize: 14,
  },
  alertLinkAction: {
    fontFamily: fonts.sansBold,
    color: colors.azure,
    fontSize: 14,
  },
});
