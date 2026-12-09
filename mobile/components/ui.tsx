import { Ionicons } from '@expo/vector-icons';
import React, { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  Dimensions,
  Easing,
  findNodeHandle,
  Keyboard,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  UIManager,
  View,
  type NativeSyntheticEvent,
  type NativeScrollEvent,
  type TextInputProps,
  type ViewStyle,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets, type Edge } from 'react-native-safe-area-context';
import { colors, fonts, radii, spacing } from '@/constants/theme';

type ScreenVariant = 'tabs' | 'stack' | 'auth' | 'full';

type KeyboardScrollContextValue = {
  ensureVisible: (target: View | TextInput | null) => void;
};

const KeyboardScrollContext = createContext<KeyboardScrollContextValue | null>(null);

const edgesForVariant: Record<ScreenVariant, readonly Edge[]> = {
  // Tabs hide the nav header, so the screen must own the status-bar inset.
  tabs: ['top', 'left', 'right'],
  stack: ['left', 'right'],
  // Auth owns top+bottom padding itself so the keyboard resize path
  // does not leave a navy/black safe-area strip above the keyboard.
  auth: ['left', 'right'],
  full: ['top', 'left', 'right', 'bottom'],
};

export function Screen({
  children,
  style,
  padded = true,
  variant = 'full',
  edges,
}: {
  children: React.ReactNode;
  style?: ViewStyle;
  padded?: boolean;
  variant?: ScreenVariant;
  edges?: Edge[];
}) {
  return (
    <SafeAreaView
      style={[styles.safe, style]}
      edges={(edges ?? edgesForVariant[variant]) as Edge[]}
    >
      <View
        style={[
          styles.screen,
          padded && styles.screenPadded,
          variant === 'stack' && styles.screenStack,
          variant === 'auth' && styles.screenAuth,
        ]}
      >
        {children}
      </View>
    </SafeAreaView>
  );
}

export function ScreenScroll({
  children,
  variant = 'tabs',
  refreshing = false,
  onRefresh,
  padded = true,
  keyboard = false,
}: {
  children: React.ReactNode;
  variant?: ScreenVariant;
  refreshing?: boolean;
  onRefresh?: () => void;
  padded?: boolean;
  /** Keep focused inputs visible above the keyboard (forms). */
  keyboard?: boolean;
}) {
  const insets = useSafeAreaInsets();
  const scrollRef = useRef<ScrollView>(null);
  const scrollYRef = useRef(0);
  const keyboardHeightRef = useRef(0);
  const keyboardTopRef = useRef(0);
  const focusedTargetRef = useRef<View | TextInput | null>(null);
  const [keyboardHeight, setKeyboardHeight] = useState(0);
  const baseGap =
    variant === 'tabs' ? spacing.xl + 8 : Math.max(insets.bottom, spacing.sm) + spacing.lg;

  const ensureVisible = useCallback((target: View | TextInput | null) => {
    if (!keyboard || !target || !scrollRef.current) {
      return;
    }

    focusedTargetRef.current = target;

    const run = () => {
      const targetNode = findNodeHandle(target);
      if (!targetNode) {
        return;
      }

      UIManager.measureInWindow(targetNode, (_x, y, _width, height) => {
        const windowHeight = Dimensions.get('window').height;
        const screenHeight = Dimensions.get('screen').height;
        // Prefer the keyboard event's screenY — Android resize makes window height
        // unreliable for "is Submit still under the keys?" checks.
        const keyboardTop =
          keyboardTopRef.current > 0
            ? keyboardTopRef.current
            : keyboardHeightRef.current > 0
              ? screenHeight - keyboardHeightRef.current
              : windowHeight;

        // Keep following actions (file pick / Submit) just above the keyboard —
        // enough clearance, without overscrolling into a tall empty band.
        const actionReserve = 210;
        const focusBottom = y + Math.max(height, 1) + actionReserve;
        const desiredBottom = keyboardTop - spacing.sm;

        if (focusBottom > desiredBottom) {
          const delta = focusBottom - desiredBottom;
          scrollRef.current?.scrollTo({
            y: Math.max(0, scrollYRef.current + delta),
            animated: true,
          });
        }
      });
    };

    // First pass after focus; second pass after keyboard / padding settle.
    requestAnimationFrame(() => {
      setTimeout(run, Platform.OS === 'ios' ? 50 : 100);
      setTimeout(run, Platform.OS === 'ios' ? 280 : 360);
    });
  }, [keyboard]);

  useEffect(() => {
    if (!keyboard) {
      return;
    }

    const showEvent = Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const hideEvent = Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';
    const showSub = Keyboard.addListener(showEvent, (event) => {
      const height = event.endCoordinates.height;
      keyboardHeightRef.current = height;
      keyboardTopRef.current = event.endCoordinates.screenY;
      setKeyboardHeight(height);
      if (focusedTargetRef.current) {
        ensureVisible(focusedTargetRef.current);
      }
    });
    const hideSub = Keyboard.addListener(hideEvent, () => {
      keyboardHeightRef.current = 0;
      keyboardTopRef.current = 0;
      setKeyboardHeight(0);
      focusedTargetRef.current = null;
    });

    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, [keyboard, ensureVisible]);

  const keyboardScrollValue = useMemo(
    () => (keyboard ? { ensureVisible } : null),
    [keyboard, ensureVisible],
  );

  // Extra bottom inset while keyboard is open so Submit can scroll fully clear.
  // Android resize: keep this small or it shows up as a sand gap above the keys.
  const keyboardPad =
    keyboard && keyboardHeight > 0
      ? Platform.OS === 'ios'
        ? keyboardHeight + spacing.sm
        : spacing.xl + 8
      : 0;
  const paddingBottom = baseGap + keyboardPad;

  const onScroll = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    scrollYRef.current = event.nativeEvent.contentOffset.y;
  };

  return (
    <KeyboardScrollContext.Provider value={keyboardScrollValue}>
      <Screen variant={variant} padded={padded}>
        <ScrollView
          ref={scrollRef}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
          keyboardDismissMode="interactive"
          automaticallyAdjustKeyboardInsets={keyboard}
          scrollEventThrottle={16}
          onScroll={onScroll}
          contentContainerStyle={{
            paddingBottom,
            // Avoid flexGrow on keyboard forms — it stretches a tall empty band
            // above the keyboard (same bug as login). Non-form screens keep fill.
            ...(keyboard ? null : { flexGrow: 1 }),
          }}
          refreshControl={
            onRefresh ? (
              <RefreshControl
                refreshing={refreshing}
                tintColor={colors.azure}
                colors={[colors.azure]}
                onRefresh={onRefresh}
              />
            ) : undefined
          }
        >
          {children}
        </ScrollView>
      </Screen>
    </KeyboardScrollContext.Provider>
  );
}

export function Title({ children }: { children: React.ReactNode }) {
  return <Text style={styles.title}>{children}</Text>;
}

export function DisplayTitle({ children }: { children: React.ReactNode }) {
  return <Text style={styles.displayTitle}>{children}</Text>;
}

export function Subtitle({ children }: { children: React.ReactNode }) {
  return <Text style={styles.subtitle}>{children}</Text>;
}

export function SectionLabel({ children }: { children: React.ReactNode }) {
  return <Text style={styles.sectionLabel}>{children}</Text>;
}

/** Consistent page chrome for tab screens. */
export function ScreenHeader({
  title,
  subtitle,
  right,
}: {
  title: string;
  subtitle?: string;
  right?: React.ReactNode;
}) {
  return (
    <View style={styles.screenHeader}>
      <View style={styles.screenHeaderCopy}>
        <Text style={styles.title}>{title}</Text>
        {subtitle ? <Text style={styles.subtitleTight}>{subtitle}</Text> : null}
      </View>
      {right ? <View style={styles.screenHeaderRight}>{right}</View> : null}
    </View>
  );
}

/** Simple navy greeting band — clear hierarchy, no decorative washes. */
export function HeroBand({
  eyebrow,
  title,
  hint,
  right,
}: {
  eyebrow: string;
  title: string;
  hint?: string;
  right?: React.ReactNode;
}) {
  return (
    <View style={styles.heroBand}>
      <View style={styles.heroCopy}>
        <Text style={styles.heroEyebrow}>{eyebrow}</Text>
        <Text style={styles.heroTitle}>{title}</Text>
        {hint ? <Text style={styles.heroHint}>{hint}</Text> : null}
      </View>
      {right}
    </View>
  );
}

export function FilterChip({
  label,
  active,
  count,
  onPress,
  tone = 'azure',
}: {
  label: string;
  active?: boolean;
  count?: number;
  onPress: () => void;
  tone?: 'azure' | 'rose' | 'success' | 'muted';
}) {
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityState={{ selected: Boolean(active) }}
      style={({ pressed }) => [
        styles.filterChip,
        active && styles.filterChipActive,
        active && tone === 'rose' && styles.filterChipActiveRose,
        active && tone === 'success' && styles.filterChipActiveSuccess,
        pressed && { opacity: 0.88 },
      ]}
    >
      <Text style={[styles.filterChipText, active && styles.filterChipTextActive]}>
        {label}
        {typeof count === 'number' ? ` · ${count}` : ''}
      </Text>
    </Pressable>
  );
}

export function InboxRow({
  title,
  body,
  timeLabel,
  unread,
  section = 'other',
  actionLabel,
  onPress,
  onAction,
}: {
  title: string;
  body?: string;
  timeLabel?: string;
  unread?: boolean;
  section?: 'upcoming' | 'missed' | 'other';
  actionLabel?: string;
  onPress?: () => void;
  onAction?: () => void;
}) {
  const iconName: keyof typeof Ionicons.glyphMap =
    section === 'missed'
      ? 'alert-circle-outline'
      : section === 'upcoming'
        ? 'time-outline'
        : 'notifications-outline';
  const accent = section === 'missed' ? 'rose' : section === 'upcoming' ? 'azure' : 'cyan';

  return (
    <Pressable
      onPress={onPress}
      disabled={!onPress}
      style={({ pressed }) => pressed && onPress && { opacity: 0.9 }}
    >
      <Card accent={accent}>
        <View style={styles.inboxRow}>
          <View
            style={[
              styles.inboxIcon,
              section === 'missed' && styles.inboxIconMissed,
              section === 'upcoming' && styles.inboxIconUpcoming,
              unread && styles.inboxIconUnread,
            ]}
          >
            <Ionicons
              name={iconName}
              size={20}
              color={section === 'missed' ? colors.danger : colors.azure}
            />
          </View>
          <View style={{ flex: 1, minWidth: 0 }}>
            <View style={styles.inboxTitleRow}>
              <Text
                style={[styles.inboxTitle, !unread && styles.inboxTitleRead]}
                numberOfLines={2}
              >
                {title}
              </Text>
              {unread ? <View style={styles.unreadDot} /> : null}
            </View>
            {body ? (
              <Text style={styles.inboxBody} numberOfLines={3}>
                {body}
              </Text>
            ) : null}
            <View style={styles.inboxMetaRow}>
              {timeLabel ? <Text style={styles.inboxTime}>{timeLabel}</Text> : null}
              {unread ? <Badge label="New" tone={section === 'missed' ? 'rose' : 'azure'} /> : null}
              {section === 'missed' ? <Badge label="Missed" tone="rose" /> : null}
            </View>
            {actionLabel && onAction ? (
              <Pressable onPress={onAction} style={styles.inboxAction} accessibilityRole="button">
                <Text style={styles.inboxActionText}>{actionLabel}</Text>
                <Ionicons name="arrow-forward" size={14} color={colors.azureHover} />
              </Pressable>
            ) : null}
          </View>
        </View>
      </Card>
    </Pressable>
  );
}

export function Card({
  children,
  tone = 'default',
  accent,
}: {
  children: React.ReactNode;
  tone?: 'default' | 'live' | 'navy';
  accent?: 'cyan' | 'azure' | 'emerald' | 'rose';
}) {
  return (
    <View
      style={[
        styles.card,
        tone === 'live' && styles.cardLive,
        tone === 'navy' && styles.cardNavy,
        accent === 'cyan' && styles.cardAccentCyan,
        accent === 'azure' && styles.cardAccentAzure,
        accent === 'emerald' && styles.cardAccentEmerald,
        accent === 'rose' && styles.cardAccentRose,
      ]}
    >
      {children}
    </View>
  );
}

type BadgeTone = 'azure' | 'cyan' | 'success' | 'warning' | 'muted' | 'rose' | 'live';

export function Badge({
  label,
  tone = 'azure',
  pulse = false,
}: {
  label: string;
  tone?: BadgeTone;
  /** Portal-style live indicator (pulsing emerald dot). */
  pulse?: boolean;
}) {
  const showPulse = pulse || tone === 'live';
  const resolvedTone: BadgeTone = tone === 'live' ? 'success' : tone;
  const pulseAnim = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    if (!showPulse) {
      return;
    }

    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulseAnim, {
          toValue: 1,
          duration: 900,
          easing: Easing.out(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(pulseAnim, {
          toValue: 0,
          duration: 0,
          useNativeDriver: true,
        }),
      ]),
    );
    loop.start();

    return () => loop.stop();
  }, [showPulse, pulseAnim]);

  return (
    <View
      style={[
        styles.badge,
        resolvedTone === 'cyan' && styles.badgeCyan,
        resolvedTone === 'success' && styles.badgeSuccess,
        resolvedTone === 'warning' && styles.badgeWarning,
        resolvedTone === 'muted' && styles.badgeMuted,
        resolvedTone === 'rose' && styles.badgeRose,
        showPulse && styles.badgeLive,
      ]}
    >
      {showPulse ? (
        <View style={styles.badgePulseWrap}>
          <Animated.View
            style={[
              styles.badgePulseHalo,
              {
                opacity: pulseAnim.interpolate({
                  inputRange: [0, 1],
                  outputRange: [0.55, 0],
                }),
                transform: [
                  {
                    scale: pulseAnim.interpolate({
                      inputRange: [0, 1],
                      outputRange: [1, 2.2],
                    }),
                  },
                ],
              },
            ]}
          />
          <View style={styles.badgePulseDot} />
        </View>
      ) : null}
      <Text
        style={[
          styles.badgeText,
          resolvedTone === 'cyan' && styles.badgeTextCyan,
          resolvedTone === 'success' && styles.badgeTextSuccess,
          resolvedTone === 'warning' && styles.badgeTextWarning,
          resolvedTone === 'muted' && styles.badgeTextMuted,
          resolvedTone === 'rose' && styles.badgeTextRose,
          showPulse && styles.badgeTextLive,
        ]}
      >
        {label}
      </Text>
    </View>
  );
}

export function Field({
  label,
  error,
  onFocus,
  ...props
}: { label: string; error?: string } & TextInputProps) {
  const wrapRef = useRef<View>(null);
  const inputRef = useRef<TextInput>(null);
  const keyboardScroll = useContext(KeyboardScrollContext);

  return (
    <View ref={wrapRef} style={styles.field} collapsable={false}>
      <Text style={styles.label}>{label}</Text>
      <TextInput
        ref={inputRef}
        placeholderTextColor={colors.muted}
        {...props}
        onFocus={(event) => {
          onFocus?.(event);
          keyboardScroll?.ensureVisible(wrapRef.current);
        }}
        style={[styles.input, error ? styles.inputError : null, props.style]}
      />
      {error ? <Text style={styles.error}>{error}</Text> : null}
    </View>
  );
}

export function Button({
  title,
  onPress,
  disabled,
  tone = 'primary',
  icon,
  size = 'default',
}: {
  title: string;
  onPress: () => void;
  disabled?: boolean;
  tone?: 'primary' | 'danger' | 'ghost' | 'success';
  icon?: keyof typeof Ionicons.glyphMap;
  size?: 'default' | 'compact';
}) {
  const compact = size === 'compact';

  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      style={({ pressed }) => [
        styles.button,
        compact && styles.buttonCompact,
        tone === 'danger' && styles.buttonDanger,
        tone === 'ghost' && styles.buttonGhost,
        tone === 'success' && styles.buttonSuccess,
        (disabled || pressed) && styles.buttonPressed,
      ]}
    >
      <View style={styles.buttonInner}>
        {icon ? (
          <Ionicons
            name={icon}
            size={compact ? 16 : 18}
            color={tone === 'ghost' ? colors.ink : '#fff'}
            style={{ marginRight: compact ? 6 : 8 }}
          />
        ) : null}
        <Text
          style={[
            styles.buttonText,
            compact && styles.buttonTextCompact,
            tone === 'ghost' && styles.buttonGhostText,
          ]}
        >
          {title}
        </Text>
      </View>
    </Pressable>
  );
}

export function EmptyState({
  title,
  body,
  icon = 'file-tray-outline',
}: {
  title: string;
  body?: string;
  icon?: keyof typeof Ionicons.glyphMap;
}) {
  return (
    <View style={styles.empty}>
      <View style={styles.emptyIconWrap}>
        <Ionicons name={icon} size={28} color={colors.azure} />
      </View>
      <Text style={styles.emptyTitle}>{title}</Text>
      {body ? <Text style={styles.emptyBody}>{body}</Text> : null}
    </View>
  );
}

export function LoadingState() {
  return (
    <View style={styles.loading}>
      <ActivityIndicator color={colors.azure} size="large" />
      <Text style={styles.loadingText}>Loading…</Text>
    </View>
  );
}

export function ErrorBanner({ message }: { message: string }) {
  return (
    <View style={styles.errorBanner}>
      <Ionicons name="alert-circle" size={18} color={colors.danger} style={{ marginRight: 8 }} />
      <Text style={styles.errorBannerText}>{message}</Text>
    </View>
  );
}

export function SuccessBanner({ message }: { message: string }) {
  return (
    <View style={styles.successBanner}>
      <Ionicons name="checkmark-circle" size={18} color={colors.success} style={{ marginRight: 8 }} />
      <Text style={styles.successBannerText}>{message}</Text>
    </View>
  );
}

export function ListRow({
  title,
  subtitle,
  meta,
  onPress,
  right,
  icon,
  accent = 'cyan',
}: {
  title: string;
  subtitle?: string;
  meta?: string;
  onPress?: () => void;
  right?: React.ReactNode;
  icon?: keyof typeof Ionicons.glyphMap;
  accent?: 'cyan' | 'azure' | 'emerald' | 'rose';
}) {
  const content = (
    <Card accent={accent}>
      <View style={styles.row}>
        {icon ? (
          <View style={styles.rowIcon}>
            <Ionicons name={icon} size={20} color={colors.azure} />
          </View>
        ) : null}
        <View style={{ flex: 1, minWidth: 0 }}>
          <Text style={styles.rowTitle} numberOfLines={2}>
            {title}
          </Text>
          {subtitle ? (
            <Text style={styles.rowSubtitle} numberOfLines={2}>
              {subtitle}
            </Text>
          ) : null}
          {meta ? <Text style={styles.rowMeta}>{meta}</Text> : null}
        </View>
        {right}
        {onPress ? <Ionicons name="chevron-forward" size={18} color={colors.muted} /> : null}
      </View>
    </Card>
  );

  if (!onPress) {
    return content;
  }

  return (
    <Pressable onPress={onPress} style={({ pressed }) => pressed && { opacity: 0.88 }}>
      {content}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: colors.sand,
  },
  screen: {
    flex: 1,
    backgroundColor: colors.sand,
  },
  screenPadded: {
    paddingHorizontal: spacing.md,
    paddingTop: spacing.sm,
  },
  screenStack: {
    paddingTop: spacing.md,
  },
  screenAuth: {
    backgroundColor: colors.sand,
  },
  title: {
    fontFamily: fonts.sansBold,
    fontSize: 28,
    color: colors.ink,
    letterSpacing: -0.5,
    marginBottom: 4,
  },
  displayTitle: {
    fontFamily: fonts.display,
    fontSize: 32,
    color: colors.ink,
    letterSpacing: -0.7,
    marginBottom: 4,
  },
  subtitle: {
    fontFamily: fonts.sans,
    fontSize: 15,
    lineHeight: 22,
    color: colors.muted,
    marginBottom: spacing.md,
  },
  sectionLabel: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
    letterSpacing: 0.4,
    textTransform: 'uppercase',
    color: colors.inkSoft,
    marginBottom: spacing.sm,
    marginTop: spacing.sm,
  },
  card: {
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    padding: 16,
    borderWidth: 1,
    borderColor: colors.line,
    marginBottom: 12,
    shadowColor: colors.ink,
    shadowOpacity: 0.04,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 2 },
    elevation: 1,
    overflow: 'hidden',
  },
  cardLive: {
    borderColor: colors.liveBorder,
    backgroundColor: colors.liveBg,
    shadowColor: colors.success,
  },
  cardNavy: {
    backgroundColor: colors.navy,
    borderColor: colors.navyBorder,
  },
  heroBand: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.navy,
    borderRadius: radii.md,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.md + 2,
    marginBottom: spacing.md,
    borderWidth: 1,
    borderColor: colors.navyBorder,
    overflow: 'hidden',
  },
  heroCopy: {
    flex: 1,
    minWidth: 0,
    paddingRight: spacing.sm,
  },
  heroEyebrow: {
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    letterSpacing: 0.6,
    textTransform: 'uppercase',
    color: colors.cyan,
    marginBottom: 6,
  },
  heroTitle: {
    fontFamily: fonts.display,
    fontSize: 28,
    color: '#fff',
    letterSpacing: -0.5,
  },
  heroHint: {
    fontFamily: fonts.sans,
    color: 'rgba(255,255,255,0.72)',
    fontSize: 14,
    marginTop: 6,
    lineHeight: 20,
  },
  cardAccentCyan: {
    borderLeftWidth: 3,
    borderLeftColor: colors.cyan,
  },
  cardAccentAzure: {
    borderLeftWidth: 3,
    borderLeftColor: colors.azure,
  },
  cardAccentEmerald: {
    borderLeftWidth: 3,
    borderLeftColor: colors.success,
  },
  cardAccentRose: {
    borderLeftWidth: 3,
    borderLeftColor: colors.danger,
  },
  screenHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
    marginBottom: spacing.sm,
  },
  screenHeaderCopy: {
    flex: 1,
    minWidth: 0,
  },
  screenHeaderRight: {
    paddingTop: 4,
  },
  subtitleTight: {
    fontFamily: fonts.sans,
    fontSize: 15,
    lineHeight: 22,
    color: colors.muted,
    marginTop: 4,
    marginBottom: spacing.sm,
  },
  filterChip: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: radii.pill,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.line,
    marginRight: 8,
    marginBottom: 8,
  },
  filterChipActive: {
    backgroundColor: colors.navy,
    borderColor: colors.navy,
  },
  filterChipActiveRose: {
    backgroundColor: '#9f1239',
    borderColor: '#9f1239',
  },
  filterChipActiveSuccess: {
    backgroundColor: colors.success,
    borderColor: colors.success,
  },
  filterChipText: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.inkSoft,
  },
  filterChipTextActive: {
    color: '#fff',
  },
  inboxRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
  },
  inboxIcon: {
    width: 42,
    height: 42,
    borderRadius: 14,
    backgroundColor: colors.azureSoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  inboxIconMissed: {
    backgroundColor: colors.dangerSoft,
  },
  inboxIconUpcoming: {
    backgroundColor: colors.azureSoft,
  },
  inboxIconUnread: {
    borderWidth: 1,
    borderColor: '#bae6fd',
  },
  inboxTitleRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 8,
  },
  inboxTitle: {
    flex: 1,
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    letterSpacing: -0.2,
  },
  inboxTitleRead: {
    color: colors.inkSoft,
    fontFamily: fonts.sansSemi,
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: colors.azure,
    marginTop: 6,
  },
  inboxBody: {
    fontFamily: fonts.sans,
    color: colors.inkSoft,
    marginTop: 6,
    lineHeight: 20,
    fontSize: 14,
  },
  inboxMetaRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    alignItems: 'center',
    gap: 8,
    marginTop: 10,
  },
  inboxTime: {
    fontFamily: fonts.sansMedium,
    fontSize: 12,
    color: colors.muted,
  },
  inboxAction: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    marginTop: 12,
    alignSelf: 'flex-start',
  },
  inboxActionText: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.azureHover,
  },
  badge: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: colors.azureSoft,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: radii.pill,
    borderWidth: 1,
    borderColor: '#bae6fd',
  },
  badgeCyan: {
    backgroundColor: '#ecfeff',
    borderColor: '#a5f3fc',
  },
  badgeSuccess: {
    backgroundColor: colors.successSoft,
    borderColor: '#a7f3d0',
  },
  badgeWarning: {
    backgroundColor: colors.warningSoft,
    borderColor: '#fde68a',
  },
  badgeMuted: {
    backgroundColor: '#f1f5f9',
    borderColor: '#e2e8f0',
  },
  badgeRose: {
    backgroundColor: colors.dangerSoft,
    borderColor: '#fecdd3',
  },
  badgeLive: {
    backgroundColor: colors.successSoft,
    borderColor: 'rgba(167, 243, 208, 0.9)',
  },
  badgePulseWrap: {
    width: 8,
    height: 8,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgePulseHalo: {
    position: 'absolute',
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#34d399',
    opacity: 0.45,
  },
  badgePulseDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#10b981',
  },
  badgeText: {
    fontFamily: fonts.sansSemi,
    color: colors.azureHover,
    fontSize: 11,
    letterSpacing: 0.2,
  },
  badgeTextCyan: {
    color: '#155e75',
  },
  badgeTextSuccess: {
    color: '#065f46',
  },
  badgeTextWarning: {
    color: '#92400e',
  },
  badgeTextMuted: {
    color: '#475569',
  },
  badgeTextRose: {
    color: '#9f1239',
  },
  badgeTextLive: {
    color: '#065f46',
    textTransform: 'uppercase',
    letterSpacing: 0.55,
    fontSize: 10,
  },
  field: {
    marginBottom: 14,
  },
  label: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.inkSoft,
    marginBottom: 6,
  },
  input: {
    borderWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    paddingHorizontal: 14,
    paddingVertical: 13,
    fontSize: 16,
    fontFamily: fonts.sans,
    color: colors.ink,
  },
  inputError: {
    borderColor: colors.danger,
  },
  error: {
    marginTop: 6,
    color: colors.danger,
    fontSize: 13,
    fontFamily: fonts.sansMedium,
  },
  button: {
    backgroundColor: colors.azure,
    borderRadius: radii.md,
    paddingVertical: 15,
    alignItems: 'center',
    marginTop: 4,
  },
  buttonCompact: {
    paddingVertical: 10,
    paddingHorizontal: 12,
    marginTop: 0,
    borderRadius: radii.sm,
  },
  buttonDanger: {
    backgroundColor: colors.danger,
  },
  buttonSuccess: {
    backgroundColor: colors.success,
  },
  buttonGhost: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.line,
  },
  buttonPressed: {
    opacity: 0.78,
  },
  buttonInner: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonText: {
    fontFamily: fonts.sansBold,
    color: '#fff',
    fontSize: 16,
  },
  buttonTextCompact: {
    fontSize: 13,
  },
  buttonGhostText: {
    color: colors.ink,
  },
  empty: {
    paddingVertical: 40,
    alignItems: 'center',
    paddingHorizontal: 24,
  },
  emptyIconWrap: {
    width: 60,
    height: 60,
    borderRadius: 20,
    backgroundColor: colors.azureSoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  emptyTitle: {
    fontFamily: fonts.sansBold,
    fontSize: 17,
    color: colors.inkSoft,
  },
  emptyBody: {
    marginTop: 6,
    fontFamily: fonts.sans,
    color: colors.muted,
    textAlign: 'center',
    lineHeight: 21,
  },
  loading: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
  },
  loadingText: {
    fontFamily: fonts.sansMedium,
    color: colors.muted,
    fontSize: 14,
  },
  errorBanner: {
    backgroundColor: colors.dangerSoft,
    borderColor: '#fecdd3',
    borderWidth: 1,
    borderRadius: radii.md,
    padding: 12,
    marginBottom: 12,
    flexDirection: 'row',
    alignItems: 'flex-start',
  },
  errorBannerText: {
    fontFamily: fonts.sansMedium,
    color: '#be123c',
    fontSize: 14,
    flex: 1,
    lineHeight: 20,
  },
  successBanner: {
    backgroundColor: colors.successSoft,
    borderColor: '#a7f3d0',
    borderWidth: 1,
    borderRadius: radii.md,
    padding: 12,
    marginBottom: 12,
    flexDirection: 'row',
    alignItems: 'flex-start',
  },
  successBannerText: {
    fontFamily: fonts.sansSemi,
    color: colors.liveText,
    fontSize: 14,
    flex: 1,
    lineHeight: 20,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  rowIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: colors.azureSoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  rowTitle: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
  },
  rowSubtitle: {
    fontFamily: fonts.sans,
    color: colors.muted,
    marginTop: 4,
    fontSize: 13,
    lineHeight: 18,
  },
  rowMeta: {
    fontFamily: fonts.sansSemi,
    color: colors.azureHover,
    marginTop: 8,
    fontSize: 13,
  },
});
