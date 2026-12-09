import { useCallback, useMemo, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useFocusEffect } from 'expo-router';
import {
  Badge,
  Button,
  Card,
  EmptyState,
  ErrorBanner,
  Field,
  FilterChip,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
  SuccessBanner,
} from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { formatRelativeTime } from '@/lib/time';

type Application = {
  id: number;
  type: string;
  name: string;
  email?: string | null;
  phone?: string | null;
  created_at?: string | null;
};

type Filter = 'all' | 'teacher' | 'student';

export default function AdminApplicationsScreen() {
  const [applications, setApplications] = useState<Application[]>([]);
  const [filter, setFilter] = useState<Filter>('all');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [rejectingId, setRejectingId] = useState<number | null>(null);
  const [rejectNotes, setRejectNotes] = useState('');

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ applications: Application[] }>('/admin/applications');
      setApplications(payload.applications ?? []);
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

  const visible = useMemo(() => {
    if (filter === 'all') {
      return applications;
    }
    return applications.filter((app) => app.type === filter);
  }, [applications, filter]);

  const teacherCount = applications.filter((app) => app.type === 'teacher').length;
  const studentCount = applications.filter((app) => app.type === 'student').length;

  const approve = async (app: Application) => {
    setBusyId(app.id);
    setError(null);
    setSuccess(null);
    setRejectingId(null);
    try {
      const result = await apiRequest<{ message?: string }>(
        `/admin/applications/${app.id}/approve`,
        { method: 'POST', body: JSON.stringify({}) },
      );
      setSuccess(result.message || 'Approved.');
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusyId(null);
    }
  };

  const confirmReject = async (app: Application) => {
    const notes = rejectNotes.trim();
    if (app.type === 'teacher' && notes.length < 10) {
      setError('Teacher rejection requires at least 10 characters of notes.');
      return;
    }

    setBusyId(app.id);
    setError(null);
    setSuccess(null);
    try {
      const result = await apiRequest<{ message?: string }>(
        `/admin/applications/${app.id}/reject`,
        {
          method: 'POST',
          body: JSON.stringify({ registration_notes: notes || null }),
        },
      );
      setSuccess(result.message || 'Rejected.');
      setRejectingId(null);
      setRejectNotes('');
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusyId(null);
    }
  };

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
      keyboard
      refreshing={refreshing}
      onRefresh={() => {
        setRefreshing(true);
        load();
      }}
    >
      <ScreenHeader title="Approvals" subtitle="Pending teacher and student applications" />
      {success ? <SuccessBanner message={success} /> : null}
      {error ? <ErrorBanner message={error} /> : null}

      <View style={styles.filters}>
        <FilterChip
          label="All"
          count={applications.length}
          active={filter === 'all'}
          onPress={() => setFilter('all')}
        />
        <FilterChip
          label="Teachers"
          count={teacherCount}
          active={filter === 'teacher'}
          onPress={() => setFilter('teacher')}
        />
        <FilterChip
          label="Students"
          count={studentCount}
          active={filter === 'student'}
          onPress={() => setFilter('student')}
        />
      </View>

      {visible.length === 0 ? (
        <EmptyState title="No pending applications" body="You're all caught up." icon="checkbox-outline" />
      ) : null}

      {visible.map((app) => {
        const rejecting = rejectingId === app.id;

        return (
          <Card key={`${app.type}-${app.id}`} accent={app.type === 'teacher' ? 'azure' : 'cyan'}>
            <View style={styles.rowTop}>
              <View style={styles.rowCopy}>
                <Text style={styles.name}>{app.name}</Text>
                <Text style={styles.meta}>{app.email || app.phone || 'No contact listed'}</Text>
                {app.created_at ? (
                  <Text style={styles.when}>Applied {formatRelativeTime(app.created_at)}</Text>
                ) : null}
              </View>
              <Badge label={app.type} tone={app.type === 'teacher' ? 'azure' : 'cyan'} />
            </View>

            {rejecting ? (
              <View style={styles.rejectBox}>
                <Field
                  label={app.type === 'teacher' ? 'Rejection notes (required)' : 'Notes (optional)'}
                  multiline
                  numberOfLines={3}
                  value={rejectNotes}
                  onChangeText={setRejectNotes}
                  placeholder={
                    app.type === 'teacher'
                      ? 'Explain why this application is not approved'
                      : 'Optional note for the applicant'
                  }
                  style={{ minHeight: 88, textAlignVertical: 'top' }}
                />
                <View style={styles.actionRow}>
                  <View style={styles.actionFlex}>
                    <Button
                      title="Cancel"
                      tone="ghost"
                      size="compact"
                      disabled={busyId === app.id}
                      onPress={() => {
                        setRejectingId(null);
                        setRejectNotes('');
                      }}
                    />
                  </View>
                  <View style={styles.actionFlex}>
                    <Button
                      title={busyId === app.id ? 'Rejecting…' : 'Confirm reject'}
                      tone="danger"
                      size="compact"
                      disabled={busyId === app.id}
                      onPress={() => confirmReject(app)}
                    />
                  </View>
                </View>
              </View>
            ) : (
              <View style={styles.actionRow}>
                <View style={styles.actionFlex}>
                  <Button
                    title={busyId === app.id ? '…' : 'Approve'}
                    tone="success"
                    size="compact"
                    disabled={busyId === app.id}
                    onPress={() => approve(app)}
                  />
                </View>
                <View style={styles.actionFlex}>
                  <Button
                    title="Reject"
                    tone="danger"
                    size="compact"
                    disabled={busyId === app.id}
                    onPress={() => {
                      setRejectingId(app.id);
                      setRejectNotes(
                        app.type === 'teacher' ? 'Application not approved at this time.' : '',
                      );
                      setError(null);
                      setSuccess(null);
                    }}
                  />
                </View>
              </View>
            )}
          </Card>
        );
      })}
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  filters: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    marginBottom: spacing.sm,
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
  name: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    letterSpacing: -0.2,
  },
  meta: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
    marginTop: 4,
  },
  when: {
    fontFamily: fonts.sansMedium,
    color: colors.inkSoft,
    fontSize: 12,
    marginTop: 6,
  },
  actionRow: {
    flexDirection: 'row',
    gap: 8,
    marginTop: spacing.sm,
  },
  actionFlex: {
    flex: 1,
  },
  rejectBox: {
    marginTop: spacing.sm,
  },
});
