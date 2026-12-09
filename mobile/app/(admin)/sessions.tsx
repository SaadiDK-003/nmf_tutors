import { Linking, StyleSheet, Text } from 'react-native';
import { Button, Card, ScreenHeader, ScreenScroll } from '@/components/ui';
import { colors, fonts, spacing } from '@/constants/theme';
import { WEB_PORTAL_URL } from '@/lib/config';

/** Kept as a hidden route — scheduling is web-only. */
export default function AdminSessionsScreen() {
  return (
    <ScreenScroll variant="tabs">
      <ScreenHeader title="Sessions" subtitle="Managed on the web portal" />
      <Card>
        <Text style={styles.title}>Use the web portal</Text>
        <Text style={styles.body}>
          Creating and editing classes is easier on the website. This app stays focused on
          approvals, users, and alerts.
        </Text>
        <Button
          title="Open web portal"
          icon="open-outline"
          onPress={() => Linking.openURL(WEB_PORTAL_URL)}
        />
      </Card>
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  title: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    marginBottom: 8,
  },
  body: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 14,
    lineHeight: 20,
    marginBottom: spacing.md,
  },
});
