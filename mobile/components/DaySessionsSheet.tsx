import { useEffect, useRef, useState } from 'react';
import {
  Animated,
  Dimensions,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import {
  initialWindowMetrics,
  SafeAreaProvider,
  useSafeAreaInsets,
} from 'react-native-safe-area-context';
import { Badge, Button, Card } from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { isSessionOngoing } from '@/lib/session';
import { tabBarBottomInset } from '@/lib/tabBar';
import { formatDayHeading, formatSessionWhen } from '@/lib/timetable';

export type DaySheetSession = {
  id: number;
  title: string;
  starts_at?: string | null;
  ends_at?: string | null;
  can_join?: boolean;
  join_message?: string;
  is_missed?: boolean;
  makeup_requested?: boolean;
  attendance_status?: string | null;
  course?: { title?: string };
  teacher?: { name?: string };
};

type Props = {
  visible: boolean;
  day: Date | null;
  sessions: DaySheetSession[];
  now: Date;
  busyId: number | null;
  onClose: () => void;
  onJoin: (sessionId: number) => void;
  onRequestMakeup: (sessionId: number) => void;
};

const FADE_MS = 160;

/** Full physical screen — covers tab bar (window height often stops above it on Android). */
function screenSize() {
  const screen = Dimensions.get('screen');
  return { width: screen.width, height: screen.height };
}

function DaySessionsSheetBody({
  day,
  sessions,
  now,
  busyId,
  onClose,
  onJoin,
  onRequestMakeup,
  opacity,
  width,
  height,
}: {
  day: Date;
  sessions: DaySheetSession[];
  now: Date;
  busyId: number | null;
  onClose: () => void;
  onJoin: (sessionId: number) => void;
  onRequestMakeup: (sessionId: number) => void;
  opacity: Animated.Value;
  width: number;
  height: number;
}) {
  const insets = useSafeAreaInsets();
  // Same floor as tab bar — Android gesture/nav inset is often under-reported.
  const bottomPad = Math.max(tabBarBottomInset(insets.bottom), spacing.md);
  const sheetMaxHeight = Math.round(height * 0.78);
  const listMaxHeight = Math.max(180, sheetMaxHeight - 140 - bottomPad);

  return (
    <View style={[styles.root, { width, height }]}>
      <Animated.View pointerEvents="none" style={[styles.dim, { opacity }]} />

      <Pressable
        style={styles.dismissHit}
        onPress={onClose}
        accessibilityRole="button"
        accessibilityLabel="Close day schedule"
      />

      <View style={styles.column} pointerEvents="box-none">
        <Animated.View
          style={[
            styles.sheet,
            {
              opacity,
              maxHeight: sheetMaxHeight,
              paddingBottom: bottomPad,
            },
          ]}
        >
          <View style={styles.sheetHeader}>
            <View style={styles.headerText}>
              <Text style={styles.eyebrow}>Day schedule</Text>
              <Text style={styles.heading}>{formatDayHeading(day)}</Text>
              <Text style={styles.count}>
                {sessions.length === 0
                  ? 'No classes on this day'
                  : sessions.length === 1
                    ? '1 class'
                    : `${sessions.length} classes`}
              </Text>
            </View>
            <Pressable onPress={onClose} style={styles.closeBtn} accessibilityRole="button">
              <Text style={styles.closeText}>Close</Text>
            </Pressable>
          </View>

            <ScrollView
              style={{ maxHeight: listMaxHeight }}
              contentContainerStyle={styles.listContent}
              showsVerticalScrollIndicator={false}
              bounces
              keyboardShouldPersistTaps="handled"
            >
            {sessions.length === 0 ? (
              <View style={styles.empty}>
                <Text style={styles.emptyText}>No classes on this day.</Text>
              </View>
            ) : (
              sessions.map((session) => {
                const live = isSessionOngoing(session, now);

                return (
                  <Card
                    key={session.id}
                    tone={live ? 'live' : 'default'}
                    accent={live ? 'emerald' : session.is_missed ? undefined : 'cyan'}
                  >
                    <View style={styles.badgeRow}>
                      {live ? <Badge label="Live" tone="live" pulse /> : null}
                      {!live && session.can_join ? <Badge label="Join open" tone="cyan" /> : null}
                      {session.is_missed ? <Badge label="Missed" tone="rose" /> : null}
                      {session.attendance_status ? (
                        <Badge label={session.attendance_status} tone="muted" />
                      ) : null}
                    </View>
                    <Text style={styles.title}>{session.title}</Text>
                    {session.course?.title ? (
                      <Text style={styles.meta}>{session.course.title}</Text>
                    ) : null}
                    <Text style={styles.when}>
                      {formatSessionWhen(session.starts_at, session.ends_at)}
                    </Text>
                    {session.teacher?.name ? (
                      <Text style={styles.meta}>Instructor: {session.teacher.name}</Text>
                    ) : null}
                    {session.join_message ? (
                      <Text style={styles.joinMessage}>{session.join_message}</Text>
                    ) : null}
                    {session.can_join ? (
                      <View style={styles.actions}>
                        <Button
                          title={busyId === session.id ? 'Opening…' : 'Join Meet'}
                          icon="videocam"
                          tone={live ? 'success' : 'primary'}
                          onPress={() => onJoin(session.id)}
                          disabled={busyId === session.id}
                        />
                      </View>
                    ) : null}
                    {session.is_missed && !session.makeup_requested ? (
                      <View style={styles.actions}>
                        <Button
                          title={busyId === session.id ? 'Sending…' : 'Request makeup'}
                          tone="ghost"
                          icon="refresh-outline"
                          onPress={() => onRequestMakeup(session.id)}
                          disabled={busyId === session.id}
                        />
                      </View>
                    ) : null}
                    {session.makeup_requested ? (
                      <Text style={styles.makeupSent}>Makeup request sent</Text>
                    ) : null}
                  </Card>
                );
              })
            )}
          </ScrollView>
        </Animated.View>
      </View>
    </View>
  );
}

export function DaySessionsSheet({
  visible,
  day,
  sessions,
  now,
  busyId,
  onClose,
  onJoin,
  onRequestMakeup,
}: Props) {
  const [{ width, height }, setSize] = useState(screenSize);
  const opacity = useRef(new Animated.Value(0)).current;
  const [mounted, setMounted] = useState(false);

  useEffect(() => {
    const sub = Dimensions.addEventListener('change', () => setSize(screenSize()));
    return () => sub.remove();
  }, []);

  useEffect(() => {
    if (visible) {
      setMounted(true);
      opacity.setValue(0);
      const anim = Animated.timing(opacity, {
        toValue: 1,
        duration: FADE_MS,
        useNativeDriver: true,
      });
      anim.start();
      return () => anim.stop();
    }

    if (!mounted) {
      return;
    }

    const anim = Animated.timing(opacity, {
      toValue: 0,
      duration: FADE_MS,
      useNativeDriver: true,
    });
    anim.start(({ finished }) => {
      if (finished) {
        setMounted(false);
      }
    });
    return () => anim.stop();
  }, [visible, mounted, opacity]);

  if (!day || !mounted) {
    return null;
  }

  return (
    <Modal
      visible={mounted}
      transparent
      animationType="none"
      statusBarTranslucent
      {...(Platform.OS === 'android' ? { navigationBarTranslucent: true } : null)}
      presentationStyle="overFullScreen"
      onRequestClose={onClose}
    >
      {/* Modal is a new window — re-provide safe-area metrics for Android insets. */}
      <SafeAreaProvider initialMetrics={initialWindowMetrics}>
        <DaySessionsSheetBody
          day={day}
          sessions={sessions}
          now={now}
          busyId={busyId}
          onClose={onClose}
          onJoin={onJoin}
          onRequestMakeup={onRequestMakeup}
          opacity={opacity}
          width={width}
          height={height}
        />
      </SafeAreaProvider>
    </Modal>
  );
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
    backgroundColor: 'transparent',
  },
  dim: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    backgroundColor: 'rgba(15, 23, 42, 0.58)',
  },
  dismissHit: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
  },
  column: {
    flex: 1,
    justifyContent: 'flex-end',
  },
  sheet: {
    backgroundColor: colors.sand,
    borderTopLeftRadius: radii.lg + 6,
    borderTopRightRadius: radii.lg + 6,
    paddingHorizontal: spacing.md,
    paddingTop: spacing.md,
    width: '100%',
    // Sit on the physical bottom — no gap above the system/home indicator area.
    marginBottom: 0,
  },
  sheetHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
    marginBottom: spacing.sm,
  },
  headerText: {
    flex: 1,
    minWidth: 0,
  },
  eyebrow: {
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    letterSpacing: 0.5,
    textTransform: 'uppercase',
    color: colors.azureHover,
  },
  heading: {
    fontFamily: fonts.display,
    fontSize: 22,
    color: colors.ink,
    letterSpacing: -0.3,
    marginTop: 4,
  },
  count: {
    fontFamily: fonts.sans,
    fontSize: 13,
    color: colors.muted,
    marginTop: 4,
  },
  closeBtn: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: radii.pill,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.line,
  },
  closeText: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.inkSoft,
  },
  listContent: {
    paddingBottom: spacing.sm,
  },
  empty: {
    paddingVertical: spacing.xl,
    alignItems: 'center',
  },
  emptyText: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 14,
  },
  badgeRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: 8,
  },
  title: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 17,
    letterSpacing: -0.2,
  },
  meta: {
    fontFamily: fonts.sans,
    color: colors.muted,
    marginTop: 4,
    fontSize: 13,
  },
  when: {
    fontFamily: fonts.sansSemi,
    color: colors.inkSoft,
    marginTop: 8,
    fontSize: 13,
  },
  joinMessage: {
    fontFamily: fonts.sansSemi,
    color: colors.azureHover,
    marginTop: 8,
    marginBottom: 2,
  },
  actions: {
    marginTop: 10,
  },
  makeupSent: {
    marginTop: 10,
    fontFamily: fonts.sansSemi,
    color: colors.warning,
  },
});
