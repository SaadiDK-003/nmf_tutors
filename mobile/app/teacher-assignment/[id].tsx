import { Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useState } from 'react';
import { Linking, Text, View } from 'react-native';
import {
  Badge,
  Button,
  Card,
  ErrorBanner,
  Field,
  LoadingState,
  Screen,
  ScreenScroll,
  Subtitle,
  SuccessBanner,
  Title,
} from '@/components/ui';
import { colors, fonts } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { stackHeaderOptions } from '@/lib/navigation';
import { formatAssignmentStatus, formatDueLabel, formatRelativeTime } from '@/lib/time';

type Submission = {
  id: number;
  notes?: string | null;
  status?: string;
  feedback?: string | null;
  submitted_at?: string | null;
  file_url?: string | null;
  original_filename?: string | null;
  student?: { name?: string; email?: string };
};

type Detail = {
  assignment: {
    id: number;
    title: string;
    instructions?: string | null;
    status: string;
    due_at?: string | null;
    course?: { title?: string };
    attachment_url?: string | null;
    original_filename?: string | null;
  };
  submissions: Submission[];
};

export default function TeacherAssignmentDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const [data, setData] = useState<Detail | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [feedbackDraft, setFeedbackDraft] = useState<Record<number, string>>({});
  const [submittingId, setSubmittingId] = useState<number | null>(null);

  const load = useCallback(async () => {
    try {
      setError(null);
      const payload = await apiRequest<Detail>(`/teacher/assignments/${id}`);
      setData(payload);
      const drafts: Record<number, string> = {};
      for (const row of payload.submissions ?? []) {
        drafts[row.id] = row.feedback ?? '';
      }
      setFeedbackDraft(drafts);
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
    }
  }, [id]);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load]),
  );

  const setStatus = async (action: 'close' | 'reopen') => {
    setBusy(true);
    setError(null);
    setSuccess(null);
    try {
      const result = await apiRequest<{ message?: string }>(
        `/teacher/assignments/${id}/${action}`,
        { method: 'POST' },
      );
      setSuccess(result.message || 'Updated.');
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusy(false);
    }
  };

  const saveFeedback = async (submissionId: number) => {
    const feedback = feedbackDraft[submissionId]?.trim() ?? '';
    if (!feedback) {
      setError('Enter feedback before saving.');
      return;
    }

    setSubmittingId(submissionId);
    setError(null);
    setSuccess(null);
    try {
      const result = await apiRequest<{ message?: string }>(
        `/teacher/assignments/${id}/submissions/${submissionId}/feedback`,
        {
          method: 'POST',
          body: JSON.stringify({ feedback }),
        },
      );
      setSuccess(result.message || 'Feedback saved.');
      await load();
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setSubmittingId(null);
    }
  };

  return (
    <>
      <Stack.Screen options={{ ...stackHeaderOptions, title: 'Assignment' }} />
      {loading ? (
        <Screen variant="stack">
          <LoadingState />
        </Screen>
      ) : !data ? (
        <Screen variant="stack">{error ? <ErrorBanner message={error} /> : null}</Screen>
      ) : (
        <ScreenScroll variant="stack" keyboard>
          <Title>{data.assignment.title}</Title>
          <Subtitle>
            {data.assignment.course?.title || 'Course'}
            {data.assignment.due_at ? ` · ${formatDueLabel(data.assignment.due_at)}` : ''}
          </Subtitle>
          <View style={{ flexDirection: 'row', gap: 8, marginBottom: 12 }}>
            <Badge label={formatAssignmentStatus(data.assignment.status)} tone="azure" />
          </View>

          {success ? <SuccessBanner message={success} /> : null}
          {error ? <ErrorBanner message={error} /> : null}

          <Card>
            <Text style={{ fontFamily: fonts.sansBold, color: colors.ink, marginBottom: 8 }}>
              Instructions
            </Text>
            <Text style={{ fontFamily: fonts.sans, color: colors.inkSoft, lineHeight: 20 }}>
              {data.assignment.instructions || 'No instructions provided.'}
            </Text>
          </Card>

          {data.assignment.attachment_url ? (
            <Card>
              <Button
                title={data.assignment.original_filename || 'Download attachment'}
                tone="ghost"
                icon="download-outline"
                onPress={() => Linking.openURL(data.assignment.attachment_url!)}
              />
            </Card>
          ) : null}

          <View style={{ marginVertical: 8 }}>
            {data.assignment.status === 'published' ? (
              <Button
                title="Close assignment"
                tone="ghost"
                size="compact"
                disabled={busy}
                onPress={() => setStatus('close')}
              />
            ) : (
              <Button
                title="Reopen assignment"
                tone="success"
                size="compact"
                disabled={busy}
                onPress={() => setStatus('reopen')}
              />
            )}
          </View>

          <Subtitle>
            Submissions · {data.submissions.length}
          </Subtitle>

          {data.submissions.length === 0 ? (
            <Card>
              <Text style={{ fontFamily: fonts.sans, color: colors.muted }}>No submissions yet.</Text>
            </Card>
          ) : null}

          {data.submissions.map((submission) => (
            <Card key={submission.id} accent="cyan">
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8, gap: 8 }}>
                <Text style={{ fontFamily: fonts.sansBold, color: colors.ink, flex: 1 }}>
                  {submission.student?.name || 'Student'}
                </Text>
                <Badge
                  label={formatAssignmentStatus(submission.status || 'submitted')}
                  tone="success"
                />
              </View>
              {submission.student?.email ? (
                <Text style={{ fontFamily: fonts.sans, color: colors.muted, fontSize: 13, marginBottom: 6 }}>
                  {submission.student.email}
                </Text>
              ) : null}
              {submission.submitted_at ? (
                <Text style={{ fontFamily: fonts.sansMedium, color: colors.inkSoft, fontSize: 12, marginBottom: 8 }}>
                  Submitted {formatRelativeTime(submission.submitted_at)}
                </Text>
              ) : null}
              {submission.notes ? (
                <Text style={{ fontFamily: fonts.sans, color: colors.inkSoft, lineHeight: 20, marginBottom: 8 }}>
                  {submission.notes}
                </Text>
              ) : null}
              {submission.file_url ? (
                <Button
                  title={submission.original_filename || 'Download file'}
                  tone="ghost"
                  size="compact"
                  icon="document-outline"
                  onPress={() => Linking.openURL(submission.file_url!)}
                />
              ) : null}
              <Field
                label="Feedback"
                multiline
                numberOfLines={4}
                value={feedbackDraft[submission.id] ?? ''}
                onChangeText={(value) =>
                  setFeedbackDraft((current) => ({ ...current, [submission.id]: value }))
                }
                placeholder="Notes for the student"
                style={{ minHeight: 100, textAlignVertical: 'top', marginTop: 10 }}
              />
              <Button
                title={submittingId === submission.id ? 'Saving…' : 'Save feedback'}
                icon="chatbox-outline"
                size="compact"
                disabled={submittingId === submission.id}
                onPress={() => saveFeedback(submission.id)}
              />
            </Card>
          ))}
        </ScreenScroll>
      )}
    </>
  );
}