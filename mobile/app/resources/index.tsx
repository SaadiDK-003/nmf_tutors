import { useCallback, useState } from 'react';
import { Linking } from 'react-native';
import { Stack, useFocusEffect } from 'expo-router';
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

type Resource = {
  id: number;
  title: string;
  type_label?: string;
  download_url?: string;
  course?: { title?: string };
};

export default function ResourcesIndexScreen() {
  const [resources, setResources] = useState<Resource[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<{ resources: Resource[] }>('/resources');
      setResources(payload.resources ?? []);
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
            <StackHeaderTitle title="Resources" subtitle="Files shared by your teachers" />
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
          {resources.length === 0 ? (
            <EmptyState title="No resources yet" icon="folder-open-outline" />
          ) : null}
          {resources.map((resource) => (
            <ListRow
              key={resource.id}
              title={resource.title}
              subtitle={[resource.type_label, resource.course?.title].filter(Boolean).join(' · ')}
              meta={resource.download_url ? 'Tap to download' : undefined}
              onPress={
                resource.download_url ? () => Linking.openURL(resource.download_url!) : undefined
              }
            />
          ))}
        </ScreenScroll>
      )}
    </>
  );
}
