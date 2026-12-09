import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { apiRequest } from '@/lib/api';

const ANDROID_CHANNEL = 'class-alerts';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

let cachedToken: string | null = null;

function projectId(): string | undefined {
  return (
    Constants.easConfig?.projectId ??
    (Constants.expoConfig?.extra?.eas as { projectId?: string } | undefined)?.projectId
  );
}

export async function ensureAndroidChannel(): Promise<void> {
  if (Platform.OS !== 'android') {
    return;
  }

  await Notifications.setNotificationChannelAsync(ANDROID_CHANNEL, {
    name: 'Class alerts',
    importance: Notifications.AndroidImportance.HIGH,
    vibrationPattern: [0, 250, 250, 250],
    lightColor: '#0284c7',
  });
}

export async function registerForPushNotifications(): Promise<string | null> {
  if (!Device.isDevice && Platform.OS === 'ios') {
    return null;
  }

  await ensureAndroidChannel();

  const current = await Notifications.getPermissionsAsync();
  let status = current.status;
  if (status !== 'granted') {
    const requested = await Notifications.requestPermissionsAsync();
    status = requested.status;
  }

  if (status !== 'granted') {
    return null;
  }

  const id = projectId();
  if (!id) {
    return null;
  }

  const push = await Notifications.getExpoPushTokenAsync({ projectId: id });
  cachedToken = push.data;

  await apiRequest('/device-tokens', {
    method: 'POST',
    body: JSON.stringify({
      token: cachedToken,
      platform: Platform.OS === 'ios' ? 'ios' : 'android',
      device_name: Device.modelName ?? Device.deviceName ?? 'Unknown device',
    }),
  });

  return cachedToken;
}

export async function unregisterPushNotifications(): Promise<void> {
  const token = cachedToken;
  cachedToken = null;

  if (!token) {
    return;
  }

  try {
    await apiRequest('/device-tokens', {
      method: 'DELETE',
      body: JSON.stringify({ token }),
    });
  } catch {
    // Best-effort cleanup on sign-out.
  }
}

export function getCachedPushToken(): string | null {
  return cachedToken;
}
