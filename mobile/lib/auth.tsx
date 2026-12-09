import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { apiRequest, getToken, setToken, setUnauthorizedHandler, type ApiError } from './api';
import { registerForPushNotifications, unregisterPushNotifications } from './push';
import type { AppRole } from './roles';

export type MobileUser = {
  id: number;
  name: string;
  email: string;
  role: AppRole | string;
  is_active: boolean;
  must_change_password: boolean;
};

/** @deprecated Use MobileUser */
export type StudentUser = MobileUser;

type AuthContextValue = {
  user: MobileUser | null;
  bootstrapping: boolean;
  mustChangePassword: boolean;
  unreadCount: number;
  signIn: (email: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
  refreshMe: () => Promise<void>;
  setMustChangePassword: (value: boolean) => void;
  setUnreadCount: (value: number) => void;
};

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<MobileUser | null>(null);
  const [bootstrapping, setBootstrapping] = useState(true);
  const [mustChangePassword, setMustChangePassword] = useState(false);
  const [unreadCount, setUnreadCount] = useState(0);

  const refreshMe = useCallback(async () => {
    const me = await apiRequest<{
      user: MobileUser;
      must_change_password: boolean;
      unread_notifications_count: number;
    }>('/auth/me');
    setUser(me.user);
    setMustChangePassword(me.must_change_password);
    setUnreadCount(me.unread_notifications_count ?? 0);
  }, []);

  useEffect(() => {
    (async () => {
      try {
        const token = await getToken();
        if (!token) {
          setBootstrapping(false);
          return;
        }
        await refreshMe();
      } catch (error) {
        const apiError = error as ApiError;
        if (apiError.status === 401 || apiError.status === 403) {
          await setToken(null);
          setUser(null);
        } else if (apiError.status === 409) {
          setMustChangePassword(true);
        }
      } finally {
        setBootstrapping(false);
      }
    })();
  }, [refreshMe]);

  const signIn = useCallback(async (email: string, password: string) => {
    const result = await apiRequest<{
      token: string;
      must_change_password: boolean;
      user: MobileUser;
    }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password }),
      token: null,
    });

    await setToken(result.token);
    setUser(result.user);
    setMustChangePassword(result.must_change_password);
    if (!result.must_change_password) {
      await refreshMe();
      try {
        await registerForPushNotifications();
      } catch {
        // Push is best-effort; login should still succeed.
      }
    }
  }, [refreshMe]);

  const signOut = useCallback(async () => {
    try {
      await unregisterPushNotifications();
    } catch {
      // Ignore push cleanup failures.
    }
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // Ignore network/logout failures; always clear local session.
    }
    await setToken(null);
    setUser(null);
    setMustChangePassword(false);
    setUnreadCount(0);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => {
      setUser(null);
      setMustChangePassword(false);
      setUnreadCount(0);
    });
    return () => setUnauthorizedHandler(null);
  }, []);

  useEffect(() => {
    if (!user || mustChangePassword || bootstrapping) {
      return;
    }

    registerForPushNotifications().catch(() => undefined);
  }, [user, mustChangePassword, bootstrapping]);

  const value = useMemo(
    () => ({
      user,
      bootstrapping,
      mustChangePassword,
      unreadCount,
      signIn,
      signOut,
      refreshMe,
      setMustChangePassword,
      setUnreadCount,
    }),
    [user, bootstrapping, mustChangePassword, unreadCount, signIn, signOut, refreshMe],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within AuthProvider');
  }
  return ctx;
}
