import { Alert, Linking, StyleSheet, Text, View } from 'react-native';
import {
  Badge,
  Button,
  Card,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { useAuth } from '@/lib/auth';
import { WEB_PORTAL_URL } from '@/lib/config';
import { roleLabel } from '@/lib/roles';

export default function TeacherAccountScreen() {
  const { user, signOut } = useAuth();

  const confirmSignOut = () => {
    Alert.alert('Sign out?', 'You can sign back in anytime with your account email.', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Sign out',
        style: 'destructive',
        onPress: () => {
          void signOut();
        },
      },
    ]);
  };

  return (
    <ScreenScroll variant="tabs">
      <ScreenHeader title="Account" subtitle="Your instructor profile" />

      <Card tone="navy">
        <Text style={styles.heroEyebrow}>Your account</Text>
        <Text style={styles.heroName}>{user?.name}</Text>
        <Text style={styles.heroEmail}>{user?.email}</Text>
        <View style={styles.roleWrap}>
          <Badge label={roleLabel(user?.role)} tone="cyan" />
        </View>
      </Card>

      <Card>
        <Text style={styles.noteTitle}>Web portal</Text>
        <Text style={styles.noteBody}>
          Create courses on the website. On mobile you can join class, manage the schedule, create
          assignments, review submissions, and check alerts.
        </Text>
        <Button
          title="Open web portal"
          tone="ghost"
          icon="open-outline"
          size="compact"
          onPress={() => Linking.openURL(WEB_PORTAL_URL)}
        />
      </Card>

      <View style={styles.signOutWrap}>
        <Button title="Sign out" tone="danger" icon="log-out-outline" onPress={confirmSignOut} />
      </View>
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  heroEyebrow: {
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    letterSpacing: 0.6,
    textTransform: 'uppercase',
    color: colors.cyan,
    marginBottom: 8,
  },
  heroName: {
    fontFamily: fonts.display,
    color: '#fff',
    fontSize: 28,
    letterSpacing: -0.5,
  },
  heroEmail: {
    fontFamily: fonts.sans,
    color: 'rgba(255,255,255,0.72)',
    marginTop: 8,
    fontSize: 15,
  },
  roleWrap: {
    alignSelf: 'flex-start',
    marginTop: 14,
  },
  noteTitle: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 15,
    marginBottom: 6,
  },
  noteBody: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
    lineHeight: 19,
    marginBottom: 10,
  },
  signOutWrap: {
    marginTop: spacing.lg,
    marginBottom: spacing.sm,
  },
});
