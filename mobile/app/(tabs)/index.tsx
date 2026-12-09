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
  ListRow,
  LoadingState,
  Screen,
  ScreenScroll,
  SectionLabel,
} from '@/components/ui';
import { colors, fonts } from '@/constants/theme';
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
  courses: Array<{ id: number; title: string; teacher?: { name?: string } }>;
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
    return 'S';
  }

  const parts = name.trim().split(/\s+/).slice(0, 2);
  return parts.map((part) => part[0]?.toUpperCase() ?? '').join('') || 'S';
}

export default function HomeScreen() {
  const { user } = useAuth();
  const now = useTickingNow();
  const [data, setData] = useState<Dashboard | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [joiningId, setJoiningId] = useState<number | null>(null);

  const load = useCallback(async () => {
    try {
      setError(null);
      setData(await apiRequest<Dashboard>('/dashboard'));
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
      // Keep join list in sync while Home stays open (same idea as web 15–30s ticks).
      const id = setInterval(() => {
        load();
      }, 30_000);
      return () => clearInterval(id);
    }, [load]),
  );

  const liveSessions = data?.upcoming_sessions ?? [];
  useSessionBoundaryRefresh(liveSessions, load);

  const join = async (sessionId: number) => {
    setJoiningId(sessionId);
    try {
      const result = await apiRequest<{ meet_url?: string; join_message?: string }>(
        `/sessions/${sessionId}/join`,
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
  const courseCount = data?.courses?.length ?? 0;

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
        eyebrow="Student portal"
        title={`Hi, ${firstName}`}
        hint="Join class when it’s open"
        right={
          <Pressable
            style={({ pressed }) => [styles.avatarChip, pressed && { opacity: 0.85 }]}
            onPress={() => router.push('/(tabs)/account')}
            accessibilityRole="button"
            accessibilityLabel="Open account"
          >
            <Text style={styles.avatarText}>{initialsFor(user?.name)}</Text>
          </Pressable>
        }
      />

      {error ? <ErrorBanner message={error} /> : null}

      {liveSessions.length ? (
        liveSessions.map((session) => {
          const live = isSessionOngoing(session, now);
          const windowLabel = formatSessionWindow(session);

          return (
            <Card key={session.id} tone={live ? 'live' : 'default'} accent={live ? 'emerald' : 'azure'}>
              <View style={styles.liveHeader}>
                {live ? (
                  <Badge label="Live" tone="live" pulse />
                ) : (
                  <Badge label="Join open" tone="cyan" />
                )}
              </View>
              <Text style={styles.cardTitle}>{session.title}</Text>
              {session.course?.title ? <Text style={styles.cardMeta}>{session.course.title}</Text> : null}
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
          title="No class to join right now"
          body="When your teacher starts a class, Join Meet shows up here."
          icon="videocam-off-outline"
        />
      )}

      <SectionLabel>Quick actions</SectionLabel>
      <ListRow
        title="Full schedule"
        subtitle={
          courseCount === 1 ? '1 course · open timetable' : `${courseCount} courses · open timetable`
        }
        icon="calendar-outline"
        accent="cyan"
        onPress={() => router.push('/(tabs)/schedule')}
      />
      <ListRow
        title="Assignments"
        subtitle="Submit homework and view feedback"
        icon="document-text-outline"
        accent="azure"
        onPress={() => router.push('/(tabs)/assignments')}
      />
      <ListRow
        title="Alerts"
        subtitle="Class updates and reminders"
        icon="notifications-outline"
        accent="emerald"
        onPress={() => router.push('/(tabs)/notifications')}
      />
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
});
