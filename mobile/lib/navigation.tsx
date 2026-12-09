import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import { Platform, Pressable, Text, View } from 'react-native';
import { colors, fonts } from '@/constants/theme';

/** Shared native-stack header look — keeps back chevron aligned with the title. */
export const stackHeaderOptions = {
  headerShown: true,
  headerShadowVisible: false,
  headerTintColor: colors.ink,
  headerTitleAlign: 'left' as const,
  headerBackVisible: false,
  headerStyle: {
    backgroundColor: colors.sand,
  },
  headerTitleStyle: {
    fontSize: 17,
    fontFamily: fonts.sansBold,
    color: colors.ink,
  },
  headerLeftContainerStyle: {
    justifyContent: 'center' as const,
    alignItems: 'center' as const,
    paddingLeft: Platform.OS === 'android' ? 4 : 0,
  },
  headerTitleContainerStyle: {
    justifyContent: 'center' as const,
    paddingLeft: Platform.OS === 'android' ? 4 : 0,
  },
  headerLeft: () => (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel="Go back"
      hitSlop={12}
      onPress={() => router.back()}
      style={{
        width: 40,
        height: 40,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      <Ionicons name="chevron-back" size={26} color={colors.azure} />
    </Pressable>
  ),
};

export function StackHeaderTitle({ title, subtitle }: { title: string; subtitle?: string }) {
  return (
    <View style={{ justifyContent: 'center', paddingRight: 16 }}>
      <Text
        numberOfLines={1}
        style={{ fontSize: 17, fontFamily: fonts.sansBold, color: colors.ink }}
      >
        {title}
      </Text>
      {subtitle ? (
        <Text
          numberOfLines={1}
          style={{ fontSize: 12, fontFamily: fonts.sans, color: colors.muted, marginTop: 1 }}
        >
          {subtitle}
        </Text>
      ) : null}
    </View>
  );
}
