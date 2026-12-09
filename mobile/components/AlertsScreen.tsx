import { useCallback, useMemo, useState } from 'react';
import { Linking, Pressable, StyleSheet, Text, View } from 'react-native';
import { useFocusEffect } from 'expo-router';
import {
  EmptyState,
  ErrorBanner,
  FilterChip,
  InboxRow,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatRelativeTime } from '@/lib/time';

type NotificationItem = {
  id: string;
  title: string;
  body: string;
  read_at?: string | null;
  created_at?: string | null;
  join_url?: string | null;
  action_url?: string | null;
  action_label?: string | null;
  class_session_id?: number | null;
  from_timetable?: boolean;
};

type Inbox = {
  upcoming: NotificationItem[];
  missed: NotificationItem[];
  other: NotificationItem[];
  unread_count: number;
};

type FilterKey = 'all' | 'upcoming' | 'missed' | 'other';

export function AlertsScreen({ subtitle = 'Class updates and reminders' }: { subtitle?: string }) {
  const { setUnreadCount } = useAuth();
  const [inbox, setInbox] = useState<Inbox | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [filter, setFilter] = useState<FilterKey>('all');
  const [markingAll, setMarkingAll] = useState(false);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<Inbox>('/notifications');
      setInbox(payload);
      setUnreadCount(payload.unread_count ?? 0);
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [setUnreadCount]);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const markRead = async (item: NotificationItem) => {
    if (item.read_at || item.from_timetable || String(item.id).startsWith('session-')) {
      return;
    }
    try {
      const result = await apiRequest<{ unread_count: number }>(`/notifications/${item.id}/read`, {
        method: 'POST',
      });
      setUnreadCount(result.unread_count ?? 0);
      setInbox((current) => {
        if (!current) {
          return current;
        }
        const patch = (rows: NotificationItem[]) =>
          rows.map((row) =>
            row.id === item.id ? { ...row, read_at: new Date().toISOString() } : row,
          );
        return {
          ...current,
          upcoming: patch(current.upcoming),
          missed: patch(current.missed),
          other: patch(current.other),
          unread_count: result.unread_count ?? current.unread_count,
        };
      });
    } catch (err) {
      setError(firstError(err as ApiError));
    }
  };

  const markAll = async () => {
    setMarkingAll(true);
    try {
      await apiRequest('/notifications/read-all', { method: 'POST' });
      setUnreadCount(0);
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setMarkingAll(false);
    }
  };

  const openAction = async (item: NotificationItem) => {
    await markRead(item);
    const url = item.join_url || item.action_url;
    if (url) {
      await Linking.openURL(url);
    }
  };

  const counts = useMemo(() => {
    return {
      upcoming: inbox?.upcoming?.length ?? 0,
      missed: inbox?.missed?.length ?? 0,
      other: inbox?.other?.length ?? 0,
      all:
        (inbox?.upcoming?.length ?? 0) +
        (inbox?.missed?.length ?? 0) +
        (inbox?.other?.length ?? 0),
      unread: inbox?.unread_count ?? 0,
    };
  }, [inbox]);

  const sections = useMemo(() => {
    const all: Array<{ key: 'upcoming' | 'missed' | 'other'; title: string; items: NotificationItem[] }> =
      [
        { key: 'upcoming', title: 'Upcoming', items: inbox?.upcoming ?? [] },
        { key: 'missed', title: 'Missed', items: inbox?.missed ?? [] },
        { key: 'other', title: 'Other', items: inbox?.other ?? [] },
      ];
    if (filter === 'all') {
      return all.filter((section) => section.items.length > 0);
    }
    return all.filter((section) => section.key === filter && section.items.length > 0);
  }, [filter, inbox]);

  if (loading) {
    return (
      <Screen variant="tabs">
        <LoadingState />
      </Screen>
    );
  }

  const isEmpty = counts.all === 0;

  return (
    <ScreenScroll
      variant="tabs"
      refreshing={refreshing}
      onRefresh={() => {
        setRefreshing(true);
        load();
      }}
    >
      <ScreenHeader
        title="Alerts"
        subtitle={subtitle}
        right={
          counts.unread > 0 ? (
            <Pressable
              onPress={markAll}
              disabled={markingAll}
              style={({ pressed }) => [styles.markAllBtn, pressed && { opacity: 0.85 }]}
              accessibilityRole="button"
            >
              <Text style={styles.markAllText}>{markingAll ? 'Updating…' : 'Mark all read'}</Text>
            </Pressable>
          ) : null
        }
      />

      {error ? <ErrorBanner message={error} /> : null}

      {!isEmpty ? (
        <View style={styles.summaryCard}>
          <View>
            <Text style={styles.summaryEyebrow}>Inbox</Text>
            <Text style={styles.summaryTitle}>
              {counts.unread > 0
                ? `${counts.unread} unread`
                : 'You are caught up'}
            </Text>
            <Text style={styles.summaryBody}>
              {counts.all} alert{counts.all === 1 ? '' : 's'} across upcoming, missed, and other.
            </Text>
          </View>
          {counts.unread > 0 ? (
            <View style={styles.summaryBadge}>
              <Text style={styles.summaryBadgeText}>{counts.unread}</Text>
            </View>
          ) : null}
        </View>
      ) : null}

      {!isEmpty ? (
        <View style={styles.chips}>
          <FilterChip
            label="All"
            count={counts.all}
            active={filter === 'all'}
            onPress={() => setFilter('all')}
          />
          <FilterChip
            label="Upcoming"
            count={counts.upcoming}
            active={filter === 'upcoming'}
            onPress={() => setFilter('upcoming')}
          />
          <FilterChip
            label="Missed"
            count={counts.missed}
            active={filter === 'missed'}
            tone="rose"
            onPress={() => setFilter('missed')}
          />
          <FilterChip
            label="Other"
            count={counts.other}
            active={filter === 'other'}
            tone="muted"
            onPress={() => setFilter('other')}
          />
        </View>
      ) : null}

      {isEmpty ? (
        <EmptyState
          title="You're all caught up"
          body="New class reminders and updates will show up here."
          icon="notifications-off-outline"
        />
      ) : null}

      {sections.map((section) => (
        <View key={section.key} style={styles.section}>
          <Text style={styles.sectionTitle}>{section.title}</Text>
          {section.items.map((item) => {
            const unread = !item.read_at;
            // Mobile: only surface joinable Meet links (portal relative action_url is not useful here).
            const canJoin = Boolean(item.join_url && /^https?:\/\//i.test(item.join_url));
            const actionLabel = canJoin ? 'Join class' : undefined;

            return (
              <InboxRow
                key={item.id}
                title={item.title}
                body={item.body}
                timeLabel={formatRelativeTime(item.created_at)}
                unread={unread}
                section={section.key}
                actionLabel={actionLabel}
                onPress={() => markRead(item)}
                onAction={actionLabel ? () => openAction(item) : undefined}
              />
            );
          })}
        </View>
      ))}

      {!isEmpty && sections.length === 0 ? (
        <EmptyState title="Nothing in this filter" body="Try All to see every alert." icon="filter-outline" />
      ) : null}
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  markAllBtn: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: radii.pill,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.line,
  },
  markAllText: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
    color: colors.azureHover,
  },
  summaryCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: colors.navy,
    borderRadius: radii.lg,
    padding: spacing.md,
    marginBottom: spacing.md,
    borderWidth: 1,
    borderColor: colors.navyBorder,
  },
  summaryEyebrow: {
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    letterSpacing: 0.5,
    textTransform: 'uppercase',
    color: colors.cyan,
    marginBottom: 4,
  },
  summaryTitle: {
    fontFamily: fonts.display,
    fontSize: 24,
    color: '#fff',
    letterSpacing: -0.4,
  },
  summaryBody: {
    fontFamily: fonts.sans,
    fontSize: 13,
    color: 'rgba(255,255,255,0.7)',
    marginTop: 6,
    lineHeight: 18,
  },
  summaryBadge: {
    minWidth: 40,
    height: 40,
    borderRadius: 14,
    backgroundColor: 'rgba(0,212,254,0.18)',
    borderWidth: 1,
    borderColor: 'rgba(0,212,254,0.35)',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 10,
  },
  summaryBadgeText: {
    fontFamily: fonts.sansBold,
    color: colors.cyan,
    fontSize: 16,
  },
  chips: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    marginBottom: spacing.sm,
  },
  section: {
    marginTop: 4,
    marginBottom: 4,
  },
  sectionTitle: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
    letterSpacing: 0.4,
    textTransform: 'uppercase',
    color: colors.inkSoft,
    marginBottom: spacing.sm,
    marginTop: spacing.xs,
  },
});
