import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Linking, Text } from 'react-native';
import {
  Badge,
  Button,
  Card,
  ErrorBanner,
  LoadingState,
  Screen,
  ScreenScroll,
  SectionLabel,
  Subtitle,
  Title,
} from '@/components/ui';
import { colors, fonts } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { stackHeaderOptions } from '@/lib/navigation';

type ProgressDetail = {
  session: {
    title: string;
    topic_covered?: string | null;
    lesson_summary?: string | null;
    tutor_feedback?: string | null;
    course?: { title?: string };
    teacher?: { name?: string };
  };
  my_attendance?: { status?: string | null; notes?: string | null };
  recordings: Array<{ id: number; title: string; url: string }>;
};

export default function ProgressDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const [data, setData] = useState<ProgressDetail | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    try {
      setError(null);
      setData(await apiRequest<ProgressDetail>(`/progress/${id}`));
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    load();
  }, [load]);

  return (
    <>
      <Stack.Screen options={{ ...stackHeaderOptions, title: 'Class details' }} />
      {loading ? (
        <Screen variant="stack">
          <LoadingState />
        </Screen>
      ) : !data ? (
        <Screen variant="stack">{error ? <ErrorBanner message={error} /> : null}</Screen>
      ) : (
        <ScreenScroll variant="stack">
            <Title>{data.session.title}</Title>
            <Subtitle>
              {[data.session.course?.title, data.session.teacher?.name].filter(Boolean).join(' · ')}
            </Subtitle>
            {error ? <ErrorBanner message={error} /> : null}

            <Card>
              <Text
                style={{
                  fontFamily: fonts.sansBold,
                  color: colors.ink,
                  marginBottom: 8,
                }}
              >
                Your attendance
              </Text>
              <Badge
                label={data.my_attendance?.status || 'Not recorded'}
                tone={data.my_attendance?.status === 'present' ? 'success' : 'muted'}
              />
              {data.my_attendance?.notes ? (
                <Text style={{ marginTop: 10, fontFamily: fonts.sans, color: colors.muted }}>
                  {data.my_attendance.notes}
                </Text>
              ) : null}
            </Card>

            <Card>
              <SectionLabel>Topic covered</SectionLabel>
              <Text style={{ fontFamily: fonts.sans, color: colors.inkSoft, lineHeight: 21 }}>
                {data.session.topic_covered || '—'}
              </Text>
              <SectionLabel>Lesson summary</SectionLabel>
              <Text style={{ fontFamily: fonts.sans, color: colors.inkSoft, lineHeight: 21 }}>
                {data.session.lesson_summary || '—'}
              </Text>
              <SectionLabel>Tutor feedback</SectionLabel>
              <Text style={{ fontFamily: fonts.sans, color: colors.inkSoft, lineHeight: 21 }}>
                {data.session.tutor_feedback || '—'}
              </Text>
            </Card>

            {data.recordings.length > 0 ? <SectionLabel>Recordings</SectionLabel> : null}
            {data.recordings.map((recording) => (
              <Card key={recording.id}>
                <Text style={{ fontFamily: fonts.sansBold, color: colors.ink }}>{recording.title}</Text>
                <Button
                  title="Open recording"
                  tone="ghost"
                  icon="play-circle-outline"
                  onPress={() => Linking.openURL(recording.url)}
                />
              </Card>
            ))}
        </ScreenScroll>
      )}
    </>
  );
}
