import { Alert, StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import {
  Badge,
  Button,
  Card,
  ListRow,
  ScreenHeader,
  ScreenScroll,
  SectionLabel,
} from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { useAuth } from '@/lib/auth';
import { roleLabel } from '@/lib/roles';

export default function AccountScreen() {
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
      <ScreenHeader title="Account" subtitle="Profile and learning tools" />

      <Card tone="navy">
        <Text style={styles.heroEyebrow}>Your account</Text>
        <Text style={styles.heroName}>{user?.name}</Text>
        <Text style={styles.heroEmail}>{user?.email}</Text>
        <View style={styles.roleWrap}>
          <Badge label={roleLabel(user?.role)} tone="cyan" />
        </View>
      </Card>

      <SectionLabel>Learning</SectionLabel>
      <ListRow
        title="Class progress"
        subtitle="Topics, feedback, and your attendance"
        icon="trending-up-outline"
        accent="cyan"
        onPress={() => router.push('/progress')}
      />
      <ListRow
        title="Resources"
        subtitle="Worksheets and files from teachers"
        icon="folder-open-outline"
        accent="azure"
        onPress={() => router.push('/resources')}
      />
      <ListRow
        title="Alerts"
        subtitle="Reminders and class updates"
        icon="notifications-outline"
        accent="emerald"
        onPress={() => router.push('/(tabs)/notifications')}
      />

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
  signOutWrap: {
    marginTop: spacing.lg,
    marginBottom: spacing.sm,
  },
});
