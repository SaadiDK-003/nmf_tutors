import Constants from 'expo-constants';

const extra = Constants.expoConfig?.extra ?? {};

export const API_URL =
  (typeof extra.apiUrl === 'string' && extra.apiUrl) ||
  process.env.EXPO_PUBLIC_API_URL ||
  'http://127.0.0.1:8000/api/v1';

/** Web portal origin for heavy admin/teacher work (courses, scheduling, etc.). */
export const WEB_PORTAL_URL = (() => {
  try {
    const url = new URL(API_URL);
    const path = url.pathname.replace(/\/api\/v1\/?$/, '') || '';
    return `${url.origin}${path}` || 'https://nmftutors.com';
  } catch {
    return 'https://nmftutors.com';
  }
})();
