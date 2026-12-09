import { Ionicons } from '@expo/vector-icons';
import { useCallback, useMemo, useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { useFocusEffect } from 'expo-router';
import {
  Badge,
  EmptyState,
  ErrorBanner,
  LoadingState,
  Screen,
  ScreenHeader,
  ScreenScroll,
} from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { roleLabel } from '@/lib/roles';

type UserRow = {
  id: number;
  name: string;
  email: string;
  role: string;
  is_active: boolean;
  can_toggle_active?: boolean;
};

type RoleFilter = 'all' | 'teacher' | 'student' | 'admin';

const ROLE_FILTERS: { key: RoleFilter; label: string }[] = [
  { key: 'all', label: 'All' },
  { key: 'teacher', label: 'Teachers' },
  { key: 'student', label: 'Students' },
  { key: 'admin', label: 'Admins' },
];

function initialsFor(name: string): string {
  const parts = name.trim().split(/\s+/).slice(0, 2);
  return parts.map((part) => part[0]?.toUpperCase() ?? '').join('') || '?';
}

function avatarTone(role: string): { bg: string; fg: string } {
  switch (role) {
    case 'teacher':
      return { bg: '#ecfeff', fg: '#0e7490' };
    case 'admin':
      return { bg: colors.azureSoft, fg: colors.azureHover };
    case 'student':
      return { bg: colors.successSoft, fg: '#047857' };
    default:
      return { bg: '#f1f5f9', fg: colors.inkSoft };
  }
}

export default function AdminUsersScreen() {
  const [users, setUsers] = useState<UserRow[]>([]);
  const [search, setSearch] = useState('');
  const [query, setQuery] = useState('');
  const [roleFilter, setRoleFilter] = useState<RoleFilter>('all');
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState<number | null>(null);

  const load = useCallback(async (searchTerm: string) => {
    try {
      setError(null);
      const qs = searchTerm.trim() ? `?search=${encodeURIComponent(searchTerm.trim())}` : '';
      const payload = await apiRequest<{ users: UserRow[] }>(`/admin/users${qs}`);
      setUsers(payload.users ?? []);
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load(query);
    }, [load, query]),
  );

  const visible = useMemo(() => {
    if (roleFilter === 'all') {
      return users;
    }
    return users.filter((row) => row.role === roleFilter);
  }, [users, roleFilter]);

  const runSearch = () => {
    setQuery(search.trim());
  };

  const toggleActive = async (row: UserRow) => {
    if (!row.can_toggle_active) {
      return;
    }
    const action = row.is_active ? 'deactivate' : 'activate';
    setBusyId(row.id);
    setError(null);
    try {
      await apiRequest(`/admin/users/${row.id}/${action}`, { method: 'POST' });
      await load(query);
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setBusyId(null);
    }
  };

  if (loading) {
    return (
      <Screen variant="tabs">
        <LoadingState />
      </Screen>
    );
  }

  return (
    <ScreenScroll
      variant="tabs"
      keyboard
      refreshing={refreshing}
      onRefresh={() => {
        setRefreshing(true);
        load(query);
      }}
    >
      <ScreenHeader title="Users" subtitle="Search accounts and turn access on or off" />
      {error ? <ErrorBanner message={error} /> : null}

      <View style={styles.searchShell}>
        <Ionicons name="search" size={18} color={colors.muted} style={styles.searchIcon} />
        <TextInput
          value={search}
          onChangeText={setSearch}
          placeholder="Search by name or email"
          placeholderTextColor={colors.muted}
          autoCapitalize="none"
          autoCorrect={false}
          returnKeyType="search"
          onSubmitEditing={runSearch}
          style={styles.searchInput}
        />
        {search.length > 0 ? (
          <Pressable
            onPress={() => {
              setSearch('');
              setQuery('');
            }}
            hitSlop={8}
            style={styles.clearBtn}
          >
            <Ionicons name="close-circle" size={18} color={colors.muted} />
          </Pressable>
        ) : null}
        <Pressable
          onPress={runSearch}
          style={({ pressed }) => [styles.searchAction, pressed && { opacity: 0.85 }]}
        >
          <Text style={styles.searchActionText}>Search</Text>
        </Pressable>
      </View>

      <View style={styles.segment}>
        {ROLE_FILTERS.map((item) => {
          const active = roleFilter === item.key;
          return (
            <Pressable
              key={item.key}
              onPress={() => setRoleFilter(item.key)}
              style={({ pressed }) => [
                styles.segmentItem,
                active && styles.segmentItemActive,
                pressed && { opacity: 0.9 },
              ]}
            >
              <Text style={[styles.segmentText, active && styles.segmentTextActive]}>
                {item.label}
              </Text>
            </Pressable>
          );
        })}
      </View>

      <Text style={styles.count}>
        {visible.length} {visible.length === 1 ? 'person' : 'people'}
        {query ? ` matching “${query}”` : ''}
      </Text>

      {visible.length === 0 ? (
        <EmptyState
          title={query ? 'No matches' : 'No users yet'}
          body={query ? 'Try a different name or email.' : 'Pull to refresh, or search above.'}
          icon="people-outline"
        />
      ) : null}

      {visible.map((row) => {
        const busy = busyId === row.id;
        const tone = avatarTone(row.role);

        return (
          <View key={row.id} style={styles.card}>
            <View style={styles.cardTop}>
              <View style={[styles.avatar, { backgroundColor: tone.bg }]}>
                <Text style={[styles.avatarText, { color: tone.fg }]}>{initialsFor(row.name)}</Text>
              </View>
              <View style={styles.copy}>
                <Text style={styles.name} numberOfLines={1}>
                  {row.name}
                </Text>
                <Text style={styles.email} numberOfLines={1}>
                  {row.email}
                </Text>
              </View>
            </View>

            <View style={styles.cardBottom}>
              <View style={styles.badges}>
                <Badge label={roleLabel(row.role)} tone="azure" />
                <Badge
                  label={row.is_active ? 'Active' : 'Inactive'}
                  tone={row.is_active ? 'success' : 'muted'}
                />
              </View>

              {row.can_toggle_active ? (
                <Pressable
                  disabled={busy}
                  onPress={() => toggleActive(row)}
                  style={({ pressed }) => [
                    styles.action,
                    row.is_active ? styles.actionMute : styles.actionOn,
                    (busy || pressed) && { opacity: 0.75 },
                  ]}
                >
                  <Ionicons
                    name={row.is_active ? 'pause-circle-outline' : 'checkmark-circle-outline'}
                    size={16}
                    color={row.is_active ? colors.inkSoft : '#065f46'}
                    style={{ marginRight: 6 }}
                  />
                  <Text
                    style={[
                      styles.actionText,
                      row.is_active ? styles.actionTextMute : styles.actionTextOn,
                    ]}
                  >
                    {busy ? 'Updating…' : row.is_active ? 'Deactivate' : 'Activate'}
                  </Text>
                </Pressable>
              ) : (
                <Text style={styles.locked}>Protected</Text>
              )}
            </View>
          </View>
        );
      })}

      <Text style={styles.footnote}>
        For full account edits, use the web portal.
      </Text>
    </ScreenScroll>
  );
}

const styles = StyleSheet.create({
  searchShell: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.line,
    paddingLeft: 12,
    paddingRight: 6,
    paddingVertical: 6,
    marginBottom: spacing.sm,
    gap: 6,
  },
  searchIcon: {
    marginRight: 2,
  },
  searchInput: {
    flex: 1,
    minWidth: 0,
    fontFamily: fonts.sans,
    fontSize: 15,
    color: colors.ink,
    paddingVertical: 10,
  },
  clearBtn: {
    padding: 4,
  },
  searchAction: {
    backgroundColor: colors.azure,
    borderRadius: radii.sm,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  searchActionText: {
    fontFamily: fonts.sansBold,
    color: '#fff',
    fontSize: 13,
  },
  segment: {
    flexDirection: 'row',
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.line,
    padding: 4,
    marginBottom: spacing.sm,
    gap: 4,
  },
  segmentItem: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 10,
    borderRadius: radii.sm,
  },
  segmentItemActive: {
    backgroundColor: colors.navy,
  },
  segmentText: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
    color: colors.inkSoft,
  },
  segmentTextActive: {
    color: '#fff',
  },
  count: {
    fontFamily: fonts.sansMedium,
    fontSize: 13,
    color: colors.muted,
    marginBottom: spacing.sm,
  },
  card: {
    backgroundColor: colors.surface,
    borderRadius: radii.md,
    borderWidth: 1,
    borderColor: colors.line,
    padding: spacing.md,
    marginBottom: 10,
  },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: {
    fontFamily: fonts.sansBold,
    fontSize: 15,
  },
  copy: {
    flex: 1,
    minWidth: 0,
  },
  name: {
    fontFamily: fonts.sansBold,
    color: colors.ink,
    fontSize: 16,
    letterSpacing: -0.2,
  },
  email: {
    fontFamily: fonts.sans,
    color: colors.muted,
    fontSize: 13,
    marginTop: 3,
  },
  cardBottom: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
    marginTop: 14,
    paddingTop: 12,
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: colors.line,
  },
  badges: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    flex: 1,
    minWidth: 0,
  },
  action: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: radii.pill,
    borderWidth: 1,
  },
  actionOn: {
    backgroundColor: colors.successSoft,
    borderColor: '#a7f3d0',
  },
  actionMute: {
    backgroundColor: colors.sandWarm,
    borderColor: colors.line,
  },
  actionText: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
  },
  actionTextOn: {
    color: '#065f46',
  },
  actionTextMute: {
    color: colors.inkSoft,
  },
  locked: {
    fontFamily: fonts.sansMedium,
    fontSize: 12,
    color: colors.muted,
  },
  footnote: {
    fontFamily: fonts.sans,
    fontSize: 12,
    color: colors.muted,
    lineHeight: 18,
    marginTop: spacing.sm,
    marginBottom: spacing.md,
  },
});
