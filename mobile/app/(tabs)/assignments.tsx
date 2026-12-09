import { useCallback, useMemo, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import {
  Badge,
  EmptyState,
  ErrorBanner,
  FilterChip,
  ListRow,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { formatDueLabel } from '@/lib/time';

type Assignment = {
  id: number;
  title: string;
  due_at?: string | null;
  status: string;
  can_submit?: boolean;
  course?: { title?: string };
  my_submission?: { status?: string } | null;
};

type FilterKey = 'all' | 'ready' | 'submitted' | 'returned';

function submissionBadge(
  assignment: Assignment,
): { label: string; tone: 'success' | 'azure' | 'warning' | 'muted' | 'cyan' } | null {
  const status = assignment.my_submission?.status;
  if (status === 'returned') {
    return { label: 'Returned', tone: 'warning' };
  }
  if (status) {
    return { label: 'Submitted', tone: 'success' };
  }
  if (assignment.can_submit) {
    return { label: 'Ready', tone: 'cyan' };
  }
  return { label: assignment.status, tone: 'muted' };
}

function matchesFilter(assignment: Assignment, filter: FilterKey): boolean {
  if (filter === 'all') {
    return true;
  }
  const status = assignment.my_submission?.status;
  if (filter === 'returned') {
    return status === 'returned';
  }
  if (filter === 'submitted') {
    return Boolean(status) && status !== 'returned';
  }
  return Boolean(assignment.can_submit) && !status;
}

export default function AssignmentsScreen() {
  const [assignments, setAssignments] = useState<Assignment[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [filter, setFilter] = useState<FilterKey>('all');

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ assignments: Assignment[] }>('/assignments');
      setAssignments(payload.assignments ?? []);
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
    }, [load]),
  );

  const counts = useMemo(() => {
    const ready = assignments.filter((item) => item.can_submit && !item.my_submission).length;
    const submitted = assignments.filter(
      (item) => item.my_submission && item.my_submission.status !== 'returned',
    ).length;
    const returned = assignments.filter((item) => item.my_submission?.status === 'returned').length;
    return {
      all: assignments.length,
      ready,
      submitted,
      returned,
    };
  }, [assignments]);

  const visible = useMemo(
    () => assignments.filter((item) => matchesFilter(item, filter)),
    [assignments, filter],
  );

  if (loading) {
    return (
      <Screen variant="tabs">
        <LoadingState />
      </Screen>
    );
  }

  return (
    <ScreenScroll
      variant="tabs"
      refreshing={refreshing}
      onRefresh={() => {
        setRefreshing(true);
        load();
      }}
    >
      <ScreenHeader title="Work" subtitle="Submit notes or files for your courses" />
      {error ? <ErrorBanner message={error} /> : null}

      {assignments.length > 0 ? (
        <View style={styles.summaryCard}>
          <Text style={styles.summaryEyebrow}>Assignments</Text>
          <Text style={styles.summaryTitle}>
            {counts.ready > 0 ? `${counts.ready} ready to submit` : 'Nothing due right now'}
          </Text>
          <Text style={styles.summaryBody}>
            {counts.all} total · {counts.submitted} submitted · {counts.returned} returned
          </Text>
        </View>
      ) : null}

      {assignments.length > 0 ? (
        <View style={styles.chips}>
          <FilterChip label="All" count={counts.all} active={filter === 'all'} onPress={() => setFilter('all')} />
          <FilterChip
            label="Ready"
            count={counts.ready}
            active={filter === 'ready'}
            tone="success"
            onPress={() => setFilter('ready')}
          />
          <FilterChip
            label="Submitted"
            count={counts.submitted}
            active={filter === 'submitted'}
            onPress={() => setFilter('submitted')}
          />
          <FilterChip
            label="Returned"
            count={counts.returned}
            active={filter === 'returned'}
            tone="muted"
            onPress={() => setFilter('returned')}
          />
        </View>
      ) : null}

      {assignments.length === 0 ? (
        <EmptyState
          title="No assignments yet"
          body="When teachers post work, it will appear here."
          icon="document-text-outline"
        />
      ) : null}

      {assignments.length > 0 && visible.length === 0 ? (
        <EmptyState title="Nothing in this filter" body="Try All to see every assignment." icon="filter-outline" />
      ) : null}

      {visible.map((assignment) => {
        const badge = submissionBadge(assignment);
        const dueMeta = assignment.due_at
          ? formatDueLabel(assignment.due_at)
          : assignment.can_submit && !assignment.my_submission
            ? 'Ready to submit'
            : assignment.my_submission?.status
              ? `Status · ${assignment.my_submission.status}`
              : undefined;

        return (
          <ListRow
            key={assignment.id}
            title={assignment.title}
            subtitle={assignment.course?.title}
            meta={dueMeta}
            icon="document-text-outline"
            accent={
              assignment.my_submission?.status === 'returned'
                ? 'azure'
                : assignment.my_submission
                  ? 'emerald'
                  : 'cyan'
            }
            right={
              badge ? (
                <View style={{ marginRight: 4 }}>
                  <Badge label={badge.label} tone={badge.tone} />
                </View>
              ) : null
            }
            onPress={() => router.push(`/assignment/${assignment.id}`)}
          />
        );
      })}
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  summaryCard: {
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
  chips: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    marginBottom: spacing.sm,
  },
});
