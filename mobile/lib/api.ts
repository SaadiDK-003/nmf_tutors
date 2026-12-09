import * as SecureStore from 'expo-secure-store';
import { API_URL } from './config';

const TOKEN_KEY = 'nmf_mobile_token';

type UnauthorizedHandler = () => void;

let unauthorizedHandler: UnauthorizedHandler | null = null;

/** AuthProvider registers this so 401s clear session and return to login. */
export function setUnauthorizedHandler(handler: UnauthorizedHandler | null): void {
  unauthorizedHandler = handler;
}

export type ApiError = {
  status: number;
  message: string;
  errors?: Record<string, string[]>;
  must_change_password?: boolean;
  join_message?: string;
};

export async function getToken(): Promise<string | null> {
  return SecureStore.getItemAsync(TOKEN_KEY);
}

export async function setToken(token: string | null): Promise<void> {
  if (token) {
    await SecureStore.setItemAsync(TOKEN_KEY, token);
    return;
  }
  await SecureStore.deleteItemAsync(TOKEN_KEY);
}

type RequestOptions = {
  method?: string;
  body?: BodyInit | null;
  token?: string | null;
  headers?: Record<string, string>;
  formData?: boolean;
};

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const token = options.token === undefined ? await getToken() : options.token;
  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(options.headers ?? {}),
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  if (options.body && !options.formData && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }

  const response = await fetch(`${API_URL}${path}`, {
    method: options.method ?? 'GET',
    headers,
    body: options.body,
  });

  const text = await response.text();
  let data: any = null;
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = { message: text || 'Unexpected response' };
  }

  if (!response.ok) {
    if (response.status === 401) {
      await setToken(null);
      unauthorizedHandler?.();
    }

    const error: ApiError = {
      status: response.status,
      message: data?.message || data?.join_message || 'Request failed',
      errors: data?.errors,
      must_change_password: data?.must_change_password,
      join_message: data?.join_message,
    };
    throw error;
  }

  return data as T;
}

export function firstError(error: ApiError, fallback = 'Something went wrong'): string {
  if (error.errors) {
    const first = Object.values(error.errors)[0];
    if (first?.[0]) {
      return first[0];
    }
  }
  return error.message || fallback;
}
