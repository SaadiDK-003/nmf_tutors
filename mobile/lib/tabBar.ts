import { Platform, StyleSheet, type ViewStyle } from 'react-native';
import { colors } from '@/constants/theme';

/** Match `app/(tabs)/_layout.tsx` — edge-to-edge Android needs a floor under the gesture pill. */
export function tabBarBottomInset(safeBottom: number): number {
  return Platform.OS === 'android' ? Math.max(safeBottom, 34) : Math.max(safeBottom, 8);
}

export function tabBarStyle(safeBottom: number): ViewStyle {
  const bottomInset = tabBarBottomInset(safeBottom);

  return {
    backgroundColor: colors.surface,
    borderTopColor: colors.line,
    borderTopWidth: StyleSheet.hairlineWidth,
    height: 56 + bottomInset,
    paddingTop: 6,
    paddingBottom: bottomInset,
  };
}

export function tabBarHiddenStyle(): ViewStyle {
  return { display: 'none' };
}
