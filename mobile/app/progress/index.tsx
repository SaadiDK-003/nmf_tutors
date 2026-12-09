import { useCallback, useState } from 'react';
import { Stack, router, useFocusEffect } from 'expo-router';
import {
  EmptyState,
  ErrorBanner,
  ListRow,
  LoadingState,
  Screen,
  ScreenScroll,
} from '@/components/ui';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { StackHeaderTitle, stackHeaderOptions } from '@/lib/navigation';

type ProgressSession = {
  id: number;
  title: string;
  topic_covered?: string | null;
  my_attendance_status?: string | null;
  course?: { title?: string };
};

export default function ProgressIndexScreen() {
  const [sessions, setSessions] = useState<ProgressSession[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ sessions: ProgressSession[] }>('/progress');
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
    }, [load]),
  );

  return (
    <>
      <Stack.Screen
        options={{
          ...stackHeaderOptions,
          headerTitle: () => (
            <StackHeaderTitle title="Progress" subtitle="Topics, feedback, and attendance" />
          ),
        }}
      />
      {loading ? (
        <Screen variant="stack">
          <LoadingState />
        </Screen>
      ) : (
        <ScreenScroll
          variant="stack"
          refreshing={refreshing}
          onRefresh={() => {
            setRefreshing(true);
            load();
          }}
        >
          {error ? <ErrorBanner message={error} /> : null}
          {sessions.length === 0 ? (
            <EmptyState title="No progress yet" icon="stats-chart-outline" />
          ) : null}
          {sessions.map((session) => (
            <ListRow
              key={session.id}
              title={session.title}
              subtitle={session.course?.title}
              meta={`${session.topic_covered || 'No topic logged'}${
                session.my_attendance_status ? ` · ${session.my_attendance_status}` : ''
              }`}
              onPress={() => router.push(`/progress/${session.id}`)}
            />
          ))}
        </ScreenScroll>
      )}
    </>
  );
}
