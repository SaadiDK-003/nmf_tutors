import { useCallback, useEffect, useMemo, useState } from 'react';
import { Linking, StyleSheet, Text, View } from 'react-native';
import { useFocusEffect, useNavigation } from 'expo-router';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { DaySessionsSheet } from '@/components/DaySessionsSheet';
import { MonthCalendar } from '@/components/MonthCalendar';
import {
  EmptyState,
  ErrorBanner,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { tabBarHiddenStyle, tabBarStyle } from '@/lib/tabBar';
import { defaultSelectedDay, sessionsOnDay, startOfDay } from '@/lib/timetable';
import { useSessionBoundaryRefresh, useTickingNow } from '@/lib/useTickingNow';

type Session = {
  id: number;
  title: string;
  starts_at?: string | null;
  ends_at?: string | null;
  can_join?: boolean;
  join_message?: string;
  is_missed?: boolean;
  makeup_requested?: boolean;
  attendance_status?: string | null;
  course?: { title?: string };
  teacher?: { name?: string };
};

export default function ScheduleScreen() {
  const navigation = useNavigation();
  const insets = useSafeAreaInsets();
  const now = useTickingNow();
  const [sessions, setSessions] = useState<Session[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [month, setMonth] = useState(() => {
    const today = startOfDay(new Date());
    return new Date(today.getFullYear(), today.getMonth(), 1);
  });
  const [selectedDay, setSelectedDay] = useState<Date | null>(null);
  const [sheetOpen, setSheetOpen] = useState(false);

  // Hide bottom tabs while the day sheet is open; restore with the same safe-area style as tabs layout.
  useEffect(() => {
    const restored = tabBarStyle(insets.bottom);
    navigation.setOptions({
      tabBarStyle: sheetOpen ? tabBarHiddenStyle() : restored,
    });
    return () => {
      navigation.setOptions({ tabBarStyle: restored });
    };
  }, [navigation, sheetOpen, insets.bottom]);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ sessions: Session[] }>('/schedule');
      setSessions(payload.sessions ?? []);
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

  useSessionBoundaryRefresh(sessions, load);

  useEffect(() => {
    if (loading || sessions.length === 0) {
      return;
    }
    if (selectedDay) {
      return;
    }
    const day = defaultSelectedDay(sessions, now);
    setSelectedDay(day);
    setMonth(new Date(day.getFullYear(), day.getMonth(), 1));
  }, [loading, sessions, selectedDay, now]);

  const daySessions = useMemo(
    () => (selectedDay ? sessionsOnDay(sessions, selectedDay) : []),
    [sessions, selectedDay],
  );

  const join = async (sessionId: number) => {
    setBusyId(sessionId);
    try {
      const result = await apiRequest<{ meet_url?: string; join_message?: string }>(
        `/sessions/${sessionId}/join`,
        { method: 'POST' },
      );
      if (result.meet_url) {
        await Linking.openURL(result.meet_url);
      } else {
        setError(result.join_message || 'Unable to join');
      }
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusyId(null);
    }
  };

  const requestMakeup = async (sessionId: number) => {
    setBusyId(sessionId);
    try {
      await apiRequest(`/sessions/${sessionId}/makeup-request`, { method: 'POST' });
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusyId(null);
    }
  };

  const onSelectDay = (day: Date) => {
    setSelectedDay(startOfDay(day));
    setSheetOpen(true);
  };

  if (loading) {
    return (
      <Screen variant="tabs">
        <LoadingState />
      </Screen>
    );
  }

  return (
    <>
      <ScreenScroll
        variant="tabs"
        refreshing={refreshing}
        onRefresh={() => {
          setRefreshing(true);
          load();
        }}
      >
        <ScreenHeader title="Schedule" subtitle="Tap a day to open that day’s classes." />
        {error ? <ErrorBanner message={error} /> : null}

        {sessions.length === 0 ? (
          <EmptyState
            title="No classes scheduled"
            body="Your instructor will schedule lessons soon."
            icon="calendar-outline"
          />
        ) : (
          <>
            <MonthCalendar
              month={month}
              onMonthChange={(next) => setMonth(new Date(next.getFullYear(), next.getMonth(), 1))}
              selectedDay={selectedDay}
              onSelectDay={onSelectDay}
              sessions={sessions}
              now={now}
            />
            <View style={styles.legend}>
              <LegendDot color={colors.success} label="Live" />
              <LegendDot color={colors.azure} label="Upcoming" />
              <LegendDot color={colors.danger} label="Missed" />
              <LegendDot color={colors.muted} label="Past" />
            </View>
            <Text style={styles.hint}>Days with dots have classes.</Text>
          </>
        )}
      </ScreenScroll>

      <DaySessionsSheet
        visible={sheetOpen && Boolean(selectedDay)}
        day={selectedDay}
        sessions={daySessions}
        now={now}
        busyId={busyId}
        onClose={() => setSheetOpen(false)}
        onJoin={join}
        onRequestMakeup={requestMakeup}
      />
    </>
  );
}

function LegendDot({ color, label }: { color: string; label: string }) {
  return (
    <View style={styles.legendItem}>
      <View style={[styles.legendDot, { backgroundColor: color }]} />
      <Text style={styles.legendLabel}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  legend: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
    marginBottom: spacing.sm,
    paddingHorizontal: 2,
  },
  legendItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  legendDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
  },
  legendLabel: {
    fontFamily: fonts.sans,
    fontSize: 12,
    color: colors.muted,
  },
  hint: {
    fontFamily: fonts.sans,
    fontSize: 12,
    color: colors.muted,
    marginBottom: spacing.md,
  },
});
