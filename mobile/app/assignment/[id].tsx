import * as DocumentPicker from 'expo-document-picker';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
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
import { firstError, getToken, type ApiError } from '@/lib/api';
import { API_URL } from '@/lib/config';
import { stackHeaderOptions } from '@/lib/navigation';

type AssignmentDetail = {
  assignment: {
    id: number;
    title: string;
    instructions?: string | null;
    is_past_due?: boolean;
    can_submit?: boolean;
    attachment_url?: string | null;
    original_filename?: string | null;
  };
  my_submission?: {
    notes?: string | null;
    status?: string;
    feedback?: string | null;
    file_url?: string | null;
    original_filename?: string | null;
  } | null;
  upload_limits?: { document_max_kb: number; document_max_label: string };
};

export default function AssignmentDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const [data, setData] = useState<AssignmentDetail | null>(null);
  const [notes, setNotes] = useState('');
  const [file, setFile] = useState<DocumentPicker.DocumentPickerAsset | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  const load = useCallback(async () => {
    try {
      const payload = await apiRequestDetail(id);
      setData(payload);
      setNotes(payload.my_submission?.notes || '');
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    load();
  }, [load]);

  const pickFile = async () => {
    const result = await DocumentPicker.getDocumentAsync({
      copyToCacheDirectory: true,
      multiple: false,
    });
    if (!result.canceled && result.assets?.[0]) {
      const asset = result.assets[0];
      const maxBytes = (data?.upload_limits?.document_max_kb ?? 10240) * 1024;
      if (asset.size && asset.size > maxBytes) {
        setSuccess(null);
        setError(`File is too large. Max ${data?.upload_limits?.document_max_label ?? '10 MB'}.`);
        setFile(null);
        return;
      }
      setFile(asset);
      setError(null);
    }
  };

  const submit = async () => {
    if (!notes.trim() && !file) {
      setSuccess(null);
      setError('Add submission notes or upload a file.');
      return;
    }

    setSubmitting(true);
    setError(null);
    setSuccess(null);
    try {
      const token = await getToken();
      const form = new FormData();
      if (notes.trim()) {
        form.append('notes', notes.trim());
      }
      if (file) {
        form.append('file', {
          uri: file.uri,
          name: file.name || 'submission.bin',
          type: file.mimeType || 'application/octet-stream',
        } as any);
      }

      const response = await fetch(`${API_URL}/assignments/${id}/submit`, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: form,
      });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok) {
        throw {
          status: response.status,
          message: payload.message || 'Submit failed',
          errors: payload.errors,
        } as ApiError;
      }

      const message = payload.message || 'Submission saved successfully.';
      setFile(null);
      setSuccess(message);
      await load();
    } catch (err) {
      const message = firstError(err as ApiError, 'Could not save your submission.');
      setSuccess(null);
      setError(message);
    } finally {
      setSubmitting(false);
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
          <Subtitle>{data.assignment.instructions || 'No instructions provided.'}</Subtitle>
          {data.assignment.is_past_due ? (
            <ErrorBanner message="The deadline has passed. You can still submit — it will be marked late." />
          ) : null}
          {success ? <SuccessBanner message={success} /> : null}
          {error ? <ErrorBanner message={error} /> : null}

          {data.assignment.attachment_url ? (
            <Card>
              <Text style={{ fontFamily: fonts.sansBold, color: colors.ink }}>Teacher attachment</Text>
              <Button
                title={data.assignment.original_filename || 'Download'}
                tone="ghost"
                icon="download-outline"
                onPress={() => Linking.openURL(data.assignment.attachment_url!)}
              />
            </Card>
          ) : null}

          {data.my_submission ? (
            <Card>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8 }}>
                <Text style={{ fontFamily: fonts.sansBold, color: colors.ink }}>Your submission</Text>
                <Badge label={data.my_submission.status || 'submitted'} tone="success" />
              </View>
              {data.my_submission.notes ? (
                <Text
                  style={{
                    fontFamily: fonts.sans,
                    color: colors.inkSoft,
                    lineHeight: 20,
                    marginBottom: 8,
                  }}
                >
                  {data.my_submission.notes}
                </Text>
              ) : null}
              {data.my_submission.feedback ? (
                <Text
                  style={{
                    marginTop: 4,
                    fontFamily: fonts.sans,
                    color: colors.inkSoft,
                    lineHeight: 20,
                  }}
                >
                  Feedback: {data.my_submission.feedback}
                </Text>
              ) : null}
              {data.my_submission.file_url ? (
                <Button
                  title={data.my_submission.original_filename || 'Download file'}
                  tone="ghost"
                  icon="document-outline"
                  onPress={() => Linking.openURL(data.my_submission!.file_url!)}
                />
              ) : null}
            </Card>
          ) : null}

          {data.assignment.can_submit ? (
            <Card>
              <Text
                style={{
                  fontFamily: fonts.sansBold,
                  color: colors.ink,
                  marginBottom: 10,
                }}
              >
                {data.my_submission ? 'Update submission' : 'Submit work'}
              </Text>
              <Field
                label="Notes"
                multiline
                numberOfLines={5}
                value={notes}
                onChangeText={(value) => {
                  setNotes(value);
                  if (success) {
                    setSuccess(null);
                  }
                }}
                placeholder="What did you complete?"
                style={{ minHeight: 120, textAlignVertical: 'top' }}
              />
              <Button
                title={file ? file.name || 'File selected' : 'Choose file (optional)'}
                tone="ghost"
                icon="attach-outline"
                onPress={pickFile}
              />
              <Text
                style={{
                  fontFamily: fonts.sans,
                  color: colors.muted,
                  marginVertical: 8,
                  fontSize: 12,
                }}
              >
                PDF, Office, text, or image — max {data.upload_limits?.document_max_label ?? '10 MB'}
              </Text>
              <Button
                title={submitting ? 'Saving…' : 'Submit'}
                icon="cloud-upload-outline"
                onPress={submit}
                disabled={submitting}
              />
            </Card>
          ) : null}
        </ScreenScroll>
      )}
    </>
  );
}

async function apiRequestDetail(id: string): Promise<AssignmentDetail> {
  const token = await getToken();
  const response = await fetch(`${API_URL}/assignments/${id}`, {
    headers: {
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw {
      status: response.status,
      message: payload.message || 'Unable to load assignment',
      errors: payload.errors,
    } as ApiError;
  }
  return payload as AssignmentDetail;
}
