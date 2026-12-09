import { Ionicons } from '@expo/vector-icons';
import { Tabs } from 'expo-router';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { colors, fonts } from '@/constants/theme';
import { useAuth } from '@/lib/auth';
import { tabBarBottomInset, tabBarStyle } from '@/lib/tabBar';

export default function AdminTabsLayout() {
  const { unreadCount } = useAuth();
  const insets = useSafeAreaInsets();
  const bottomInset = tabBarBottomInset(insets.bottom);

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        headerStyle: { backgroundColor: colors.sand },
        headerShadowVisible: false,
        headerTitleStyle: { fontFamily: fonts.sansBold, color: colors.ink },
        headerTintColor: colors.azure,
        tabBarActiveTintColor: colors.azure,
        tabBarInactiveTintColor: colors.muted,
        tabBarHideOnKeyboard: true,
        tabBarSafeAreaInsets: { top: 0, right: 0, bottom: bottomInset, left: 0 },
        tabBarStyle: tabBarStyle(insets.bottom),
        tabBarItemStyle: {
          paddingTop: 2,
        },
        tabBarLabelStyle: {
          fontFamily: fonts.sansSemi,
          fontSize: 11,
          marginTop: 2,
          marginBottom: 0,
        },
        sceneStyle: { backgroundColor: colors.sand },
      }}
    >
      <Tabs.Screen
        name="index"
        options={{
          title: 'Home',
          tabBarIcon: ({ color, size }) => <Ionicons name="home" size={size} color={color} />,
        }}
      />
      <Tabs.Screen
        name="users"
        options={{
          title: 'Users',
          tabBarIcon: ({ color, size }) => <Ionicons name="people" size={size} color={color} />,
        }}
      />
      <Tabs.Screen
        name="applications"
        options={{
          title: 'Approvals',
          tabBarIcon: ({ color, size }) => <Ionicons name="checkbox" size={size} color={color} />,
        }}
      />
      {/* Session scheduling stays on the web portal — not a mobile ops surface. */}
      <Tabs.Screen name="sessions" options={{ href: null }} />
      <Tabs.Screen
        name="notifications"
        options={{
          title: 'Alerts',
          tabBarBadge: unreadCount > 0 ? unreadCount : undefined,
          tabBarBadgeStyle: { backgroundColor: colors.danger, fontSize: 11 },
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="notifications" size={size} color={color} />
          ),
        }}
      />
      <Tabs.Screen
        name="account"
        options={{
          title: 'Account',
          tabBarIcon: ({ color, size }) => <Ionicons name="person" size={size} color={color} />,
        }}
      />
    </Tabs>
  );
}