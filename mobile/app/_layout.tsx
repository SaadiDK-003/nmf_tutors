import {
  DMSans_400Regular,
  DMSans_500Medium,
  DMSans_600SemiBold,
  DMSans_700Bold,
} from '@expo-google-fonts/dm-sans';
import { Fraunces_600SemiBold, Fraunces_700Bold } from '@expo-google-fonts/fraunces';
import { useFonts } from 'expo-font';
import { Stack, useRouter, useSegments } from 'expo-router';
import * as Notifications from 'expo-notifications';
import * as SplashScreen from 'expo-splash-screen';
import { useEffect, useRef } from 'react';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from '@/lib/auth';
import { LoadingState, Screen } from '@/components/ui';
import { colors } from '@/constants/theme';
import { stackHeaderOptions } from '@/lib/navigation';
import { ensureAndroidChannel } from '@/lib/push';
import { alertsHrefForRole, homeHrefForRole } from '@/lib/roles';

SplashScreen.preventAutoHideAsync().catch(() => {
  // Splash may already be hidden in Expo Go.
});

function AuthGate({ children }: { children: React.ReactNode }) {
  const { user, bootstrapping, mustChangePassword } = useAuth();
  const segments = useSegments();
  const router = useRouter();
  const responseListener = useRef<Notifications.EventSubscription | null>(null);

  useEffect(() => {
    ensureAndroidChannel().catch(() => undefined);

    responseListener.current = Notifications.addNotificationResponseReceivedListener(() => {
      if (user?.role) {
        router.push(alertsHrefForRole(user.role));
      } else {
        router.push('/(tabs)/notifications');
      }
    });

    return () => {
      responseListener.current?.remove();
    };
  }, [router, user?.role]);

  useEffect(() => {
    if (bootstrapping) {
      return;
    }

    const inAuthGroup = segments[0] === '(auth)';

    if (!user && !inAuthGroup) {
      router.replace('/(auth)/login');
      return;
    }

    if (user && mustChangePassword && segments.join('/') !== '(auth)/force-password') {
      router.replace('/(auth)/force-password');
      return;
    }

    if (user && !mustChangePassword && inAuthGroup) {
      router.replace(homeHrefForRole(user.role));
      return;
    }

    if (user && !mustChangePassword && !inAuthGroup) {
      const group = segments[0];
      const home = homeHrefForRole(user.role);
      const expected =
        user.role === 'teacher' ? '(teacher)' : user.role === 'admin' ? '(admin)' : '(tabs)';
      if (
        (group === '(tabs)' || group === '(teacher)' || group === '(admin)') &&
        group !== expected
      ) {
        router.replace(home);
      }
    }
  }, [bootstrapping, user, mustChangePassword, segments, router]);

  if (bootstrapping) {
    return (
      <Screen variant="full">
        <LoadingState />
      </Screen>
    );
  }

  return <>{children}</>;
}

export default function RootLayout() {
  const [fontsLoaded] = useFonts({
    DMSans_400Regular,
    DMSans_500Medium,
    DMSans_600SemiBold,
    DMSans_700Bold,
    Fraunces_600SemiBold,
    Fraunces_700Bold,
  });

  useEffect(() => {
    if (fontsLoaded) {
      SplashScreen.hideAsync().catch(() => undefined);
    }
  }, [fontsLoaded]);

  if (!fontsLoaded) {
    return null;
  }

  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="dark" />
        <AuthGate>
          <Stack
            screenOptions={{
              contentStyle: { backgroundColor: colors.sand },
              ...stackHeaderOptions,
              headerShown: false,
            }}
          >
            <Stack.Screen name="index" />
            <Stack.Screen name="(auth)" />
            <Stack.Screen name="(tabs)" />
            <Stack.Screen name="(teacher)" />
            <Stack.Screen name="(admin)" />
            <Stack.Screen
              name="assignment/[id]"
              options={{ ...stackHeaderOptions, title: 'Assignment' }}
            />
            <Stack.Screen
              name="teacher-assignment/create"
              options={{ ...stackHeaderOptions, title: 'New assignment', headerShown: true }}
            />
            <Stack.Screen
              name="teacher-assignment/[id]"
              options={{ ...stackHeaderOptions, title: 'Assignment', headerShown: true }}
            />
            <Stack.Screen
              name="progress/index"
              options={{ ...stackHeaderOptions, title: 'Progress' }}
            />
            <Stack.Screen
              name="progress/[id]"
              options={{ ...stackHeaderOptions, title: 'Class details' }}
            />
            <Stack.Screen
              name="resources/index"
              options={{ ...stackHeaderOptions, title: 'Resources' }}
            />
          </Stack>
        </AuthGate>
      </AuthProvider>
    </SafeAreaProvider>
  );
}
