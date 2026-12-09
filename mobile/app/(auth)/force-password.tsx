import { useState } from 'react';
import {
  Button,
  ErrorBanner,
  Field,
  ScreenScroll,
  Subtitle,
  Title,
} from '@/components/ui';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';

export default function ForcePasswordScreen() {
  const { refreshMe, setMustChangePassword, signOut } = useAuth();
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async () => {
    setSubmitting(true);
    setError(null);
    try {
      await apiRequest('/auth/password', {
        method: 'POST',
        body: JSON.stringify({
          password,
          password_confirmation: confirmation,
        }),
      });
      setMustChangePassword(false);
      await refreshMe();
    } catch (err) {
      setError(firstError(err as ApiError, 'Unable to update password'));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <ScreenScroll variant="full" keyboard>
      <Title>Update password</Title>
      <Subtitle>For security, set a new password before using the student app.</Subtitle>
      {error ? <ErrorBanner message={error} /> : null}
      <Field label="New password" secureTextEntry value={password} onChangeText={setPassword} />
      <Field
        label="Confirm password"
        secureTextEntry
        value={confirmation}
        onChangeText={setConfirmation}
      />
      <Button
        title={submitting ? 'Saving…' : 'Save password'}
        icon="shield-checkmark-outline"
        onPress={onSubmit}
        disabled={submitting}
      />
      <Button title="Sign out" tone="danger" icon="log-out-outline" onPress={() => signOut()} />
    </ScreenScroll>
  );
}
