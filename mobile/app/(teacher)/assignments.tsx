import { useCallback, useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import {
  Badge,
  Button,
  Card,
  EmptyState,
  ErrorBanner,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { formatAssignmentStatus, formatDueLabel } from '@/lib/time';

type Assignment = {
  id: number;
  title: string;
  due_at?: string | null;
  status: string;
  course?: { title?: string };
  submissions_count?: number;
};

export default function TeacherAssignmentsScreen() {
  const [assignments, setAssignments] = useState<Assignment[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ assignments: Assignment[] }>('/teacher/assignments');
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
      <ScreenHeader title="Work" subtitle="Create assignments and review submissions" />
      {error ? <ErrorBanner message={error} /> : null}

      <View style={styles.createWrap}>
        <Button
          title="New assignment"
          icon="add"
          onPress={() => router.push('/teacher-assignment/create')}
        />
      </View>

      {assignments.length === 0 ? (
        <EmptyState
          title="No assignments yet"
          body="Create one to publish work for your students."
          icon="document-text-outline"
        />
      ) : null}

      {assignments.map((assignment) => {
        const dueMeta = assignment.due_at
          ? formatDueLabel(assignment.due_at)
          : formatAssignmentStatus(assignment.status);
        const subs = assignment.submissions_count ?? 0;

        return (
          <Pressable
            key={assignment.id}
            onPress={() => router.push(`/teacher-assignment/${assignment.id}`)}
            style={({ pressed }) => [pressed && { opacity: 0.92 }]}
          >
            <Card accent={assignment.status === 'published' ? 'cyan' : 'azure'}>
              <View style={styles.rowTop}>
                <View style={styles.rowCopy}>
                  <Text style={styles.title}>{assignment.title}</Text>
                  {assignment.course?.title ? (
                    <Text style={styles.subtitle}>{assignment.course.title}</Text>
                  ) : null}
                  <Text style={styles.meta}>{dueMeta}</Text>
                  <Text style={styles.subs}>
                    {subs > 0
                      ? `${subs} submission${subs === 1 ? '' : 's'}`
                      : 'No submissions yet'}
                  </Text>
                </View>
                <Badge
                  label={formatAssignmentStatus(assignment.status)}
                  tone={assignment.status === 'published' ? 'success' : 'muted'}
                />
              </View>
            </Card>
          </Pressable>
        );
      })}
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  createWrap: {
    marginTop: spacing.xs,
    marginBottom: spacing.lg,
  },
  rowTop: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  rowCopy: {
    flex: 1,
    minWidth: 0,
  },
  title: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    letterSpacing: -0.2,
  },
  subtitle: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
    marginTop: 4,
  },
  meta: {
    fontFamily: fonts.sansMedium,
    color: colors.inkSoft,
    fontSize: 13,
    marginTop: 8,
  },
  subs: {
    fontFamily: fonts.sans,
    fontSize: 12,
    color: colors.muted,
    marginTop: 6,
  },
});
