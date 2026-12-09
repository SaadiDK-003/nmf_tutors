import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Button, ErrorBanner, Field, Screen, ScreenScroll } from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';

export default function ForgotPasswordScreen() {
  const [email, setEmail] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async () => {
    setSubmitting(true);
    setError(null);
    setMessage(null);
    try {
      const result = await apiRequest<{ message: string }>('/auth/password/forgot', {
        method: 'POST',
        body: JSON.stringify({ email: email.trim() }),
        token: null,
      });
      setMessage(result.message || 'If that email exists, a reset link was sent.');
    } catch (err) {
      setError(firstError(err as ApiError, 'Unable to send reset link'));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Screen variant="auth">
      <ScreenScroll>
        <Text style={styles.title}>Forgot password</Text>
        <Text style={styles.body}>Enter your portal email and we’ll send a reset link.</Text>
        {error ? <ErrorBanner message={error} /> : null}
        {message ? <Text style={styles.success}>{message}</Text> : null}
        <Field
          label="Email"
          autoCapitalize="none"
          autoCorrect={false}
          keyboardType="email-address"
          value={email}
          onChangeText={setEmail}
          placeholder="you@example.com"
        />
        <Button
          title={submitting ? 'Sending…' : 'Send reset link'}
          onPress={onSubmit}
          disabled={submitting || !email.trim()}
        />
        <View style={styles.backWrap}>
          <Button title="Back to sign in" tone="ghost" onPress={() => router.back()} />
        </View>
      </ScreenScroll>
    </Screen>
  );
}

const styles = StyleSheet.create({
  title: {
    fontFamily: fonts.sansBold,
    fontSize: 22,
    color: colors.ink,
    marginBottom: 6,
  },
  body: {
    fontFamily: fonts.sans,
    color: colors.muted,
    marginBottom: spacing.md,
    lineHeight: 21,
  },
  success: {
    fontFamily: fonts.sans,
    color: colors.success,
    marginBottom: spacing.md,
    lineHeight: 20,
  },
  backWrap: {
    marginTop: spacing.md,
  },
});
