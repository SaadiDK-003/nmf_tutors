import { router } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useRef, useState } from 'react';
import {
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Button, ErrorBanner, Field, Screen } from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { firstError, type ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';

export default function LoginScreen() {
  const { signIn } = useAuth();
  const insets = useSafeAreaInsets();
  const scrollRef = useRef<ScrollView>(null);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async () => {
    setSubmitting(true);
    setError(null);
    try {
      await signIn(email.trim(), password);
    } catch (err) {
      setError(firstError(err as ApiError, 'Unable to sign in'));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Screen variant="auth" padded={false} style={styles.root}>
      <StatusBar style="light" />
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        style={styles.flex}
      >
        <ScrollView
          ref={scrollRef}
          keyboardShouldPersistTaps="handled"
          keyboardDismissMode="interactive"
          // Android uses softwareKeyboardLayoutMode=resize; extra insets overscroll the form.
          automaticallyAdjustKeyboardInsets={Platform.OS === 'ios'}
          style={styles.flex}
          contentContainerStyle={styles.scroll}
        >
          <View style={[styles.hero, { paddingTop: Math.max(insets.top, 20) + 28 }]}>
            <View style={styles.logoMark}>
              <Image source={require('../../assets/images/brand-logo.png')} style={styles.logoImage} />
            </View>
            <Text style={styles.brand}>NMF Tutors</Text>
            <Text style={styles.tagline}>Where learning meets success</Text>
          </View>

          <View
            style={[
              styles.sheet,
              { paddingBottom: Math.max(insets.bottom, spacing.lg) + spacing.md },
            ]}
          >
            <Text style={styles.sheetTitle}>Sign in</Text>
            <Text style={styles.sheetBody}>Students, teachers, and admins use their portal email.</Text>
            {error ? <ErrorBanner message={error} /> : null}
            <Field
              label="Email"
              autoCapitalize="none"
              autoCorrect={false}
              keyboardType="email-address"
              textContentType="username"
              value={email}
              onChangeText={setEmail}
              placeholder="you@example.com"
            />
            <Field
              label="Password"
              secureTextEntry
              textContentType="password"
              value={password}
              onChangeText={setPassword}
              placeholder="Your password"
            />
            <Button
              title={submitting ? 'Signing in…' : 'Sign in'}
              icon="log-in-outline"
              onPress={onSubmit}
              disabled={submitting || !email.trim() || !password}
            />
            <Pressable
              onPress={() => router.push('/(auth)/forgot-password')}
              style={styles.forgotWrap}
              accessibilityRole="button"
            >
              <Text style={styles.forgotText}>Forgot password?</Text>
            </Pressable>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </Screen>
  );
}

const styles = StyleSheet.create({
  root: {
    // Navy under the sheet curve so sand never shows as square “ears”.
    backgroundColor: colors.navy,
  },
  flex: {
    flex: 1,
    backgroundColor: colors.navy,
  },
  scroll: {
    flexGrow: 1,
    backgroundColor: colors.navy,
  },
  hero: {
    backgroundColor: colors.navy,
    paddingHorizontal: spacing.lg,
    paddingBottom: spacing.xl + 8,
  },
  logoMark: {
    width: 56,
    height: 56,
    borderRadius: 18,
    overflow: 'hidden',
    backgroundColor: 'rgba(0,212,254,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(0,212,254,0.28)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 18,
  },
  logoImage: {
    width: 56,
    height: 56,
  },
  brand: {
    fontFamily: fonts.display,
    color: '#ffffff',
    fontSize: 40,
    letterSpacing: -0.8,
  },
  tagline: {
    marginTop: 8,
    fontFamily: fonts.sans,
    color: 'rgba(255,255,255,0.78)',
    fontSize: 16,
    lineHeight: 22,
  },
  sheet: {
    flexGrow: 1,
    backgroundColor: colors.sand,
    borderTopLeftRadius: radii.lg + 4,
    borderTopRightRadius: radii.lg + 4,
    marginTop: -12,
    overflow: 'hidden',
    paddingHorizontal: spacing.lg,
    paddingTop: spacing.lg + 4,
  },
  sheetTitle: {
    fontFamily: fonts.sansBold,
    fontSize: 22,
    color: colors.ink,
    letterSpacing: -0.3,
    marginBottom: 4,
  },
  sheetBody: {
    fontFamily: fonts.sans,
    color: colors.muted,
    marginBottom: spacing.md,
    fontSize: 15,
    lineHeight: 21,
  },
  forgotWrap: {
    marginTop: spacing.md,
    alignSelf: 'flex-start',
  },
  forgotText: {
    fontFamily: fonts.sansSemi,
    color: colors.azure,
    fontSize: 14,
  },
});
