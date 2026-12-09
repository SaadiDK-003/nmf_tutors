import { Ionicons } from '@expo/vector-icons';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { isSessionOngoing } from '@/lib/session';
import {
  WEEKDAY_LABELS,
  addMonths,
  buildMonthCells,
  dayKey,
  dayMarkersForSessions,
  groupSessionsByDay,
  monthLabel,
  sameDay,
  startOfDay,
  type DayMarker,
  type TimetableSession,
} from '@/lib/timetable';

const MARKER_COLORS: Record<DayMarker, string> = {
  live: colors.success,
  missed: colors.danger,
  upcoming: colors.azure,
  past: colors.muted,
};

type Props<T extends TimetableSession> = {
  month: Date;
  onMonthChange: (next: Date) => void;
  selectedDay: Date | null;
  onSelectDay: (day: Date) => void;
  sessions: T[];
  now?: Date;
};

export function MonthCalendar<T extends TimetableSession>({
  month,
  onMonthChange,
  selectedDay,
  onSelectDay,
  sessions,
  now = new Date(),
}: Props<T>) {
  const today = startOfDay(now);
  const cells = buildMonthCells(month);
  const byDay = groupSessionsByDay(sessions);
  const monthIndex = month.getMonth();

  const monthHasClasses = cells.some(
    (day) => day.getMonth() === monthIndex && (byDay.get(dayKey(day))?.length ?? 0) > 0,
  );

  return (
    <View style={styles.wrap}>
      <View style={styles.header}>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Previous month"
          onPress={() => onMonthChange(addMonths(month, -1))}
          style={({ pressed }) => [styles.navBtn, pressed && styles.pressed]}
        >
          <Ionicons name="chevron-back" size={20} color={colors.ink} />
        </Pressable>
        <View style={styles.headerCenter}>
          <Text style={styles.monthTitle}>{monthLabel(month)}</Text>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              const jump = startOfDay(new Date());
              onMonthChange(new Date(jump.getFullYear(), jump.getMonth(), 1));
              onSelectDay(jump);
            }}
            style={({ pressed }) => pressed && styles.pressed}
          >
            <Text style={styles.todayLink}>Today</Text>
          </Pressable>
        </View>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Next month"
          onPress={() => onMonthChange(addMonths(month, 1))}
          style={({ pressed }) => [styles.navBtn, pressed && styles.pressed]}
        >
          <Ionicons name="chevron-forward" size={20} color={colors.ink} />
        </Pressable>
      </View>

      <View style={styles.weekRow}>
        {WEEKDAY_LABELS.map((label) => (
          <Text key={label} style={styles.weekday}>
            {label}
          </Text>
        ))}
      </View>

      <View style={styles.grid}>
        {cells.map((day) => {
          const inMonth = day.getMonth() === monthIndex;
          const key = dayKey(day);
          const daySessions = byDay.get(key) ?? [];
          const selected = selectedDay ? sameDay(day, selectedDay) : false;
          const isToday = sameDay(day, today);
          const markers = dayMarkersForSessions(daySessions, now, isSessionOngoing);

          return (
            <Pressable
              key={key}
              accessibilityRole="button"
              accessibilityLabel={`${day.toDateString()}, ${daySessions.length} classes`}
              onPress={() => onSelectDay(day)}
              style={({ pressed }) => [
                styles.cell,
                !inMonth && styles.cellMuted,
                isToday && styles.cellToday,
                selected && styles.cellSelected,
                pressed && styles.pressed,
              ]}
            >
              <Text
                style={[
                  styles.dayNum,
                  !inMonth && styles.dayNumMuted,
                  isToday && styles.dayNumToday,
                  selected && styles.dayNumSelected,
                ]}
              >
                {day.getDate()}
              </Text>
              <View style={styles.dots}>
                {markers.slice(0, 3).map((marker) => (
                  <View
                    key={`${key}-${marker}`}
                    style={[styles.dot, { backgroundColor: MARKER_COLORS[marker] }]}
                  />
                ))}
              </View>
            </Pressable>
          );
        })}
      </View>

      {!monthHasClasses ? (
        <Text style={styles.emptyMonth}>No classes in this month</Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    backgroundColor: colors.surface,
    borderRadius: radii.lg,
    borderWidth: 1,
    borderColor: 'rgba(226, 232, 240, 0.95)',
    padding: spacing.md,
    marginBottom: spacing.md,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.sm,
  },
  headerCenter: {
    flex: 1,
    alignItems: 'center',
    gap: 4,
  },
  monthTitle: {
    fontFamily: fonts.sansBold,
    fontSize: 17,
    color: colors.ink,
    letterSpacing: -0.2,
  },
  todayLink: {
    fontFamily: fonts.sansSemi,
    fontSize: 12,
    color: colors.azure,
  },
  navBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.sand,
  },
  weekRow: {
    flexDirection: 'row',
    marginBottom: 4,
  },
  weekday: {
    flex: 1,
    textAlign: 'center',
    fontFamily: fonts.sansSemi,
    fontSize: 11,
    color: colors.muted,
    textTransform: 'uppercase',
    letterSpacing: 0.3,
  },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
  },
  cell: {
    width: `${100 / 7}%`,
    aspectRatio: 0.92,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 12,
    paddingVertical: 4,
  },
  cellMuted: {
    opacity: 0.45,
  },
  cellToday: {
    backgroundColor: colors.azureSoft,
  },
  cellSelected: {
    backgroundColor: colors.navy,
  },
  dayNum: {
    fontFamily: fonts.sansSemi,
    fontSize: 14,
    color: colors.ink,
  },
  dayNumMuted: {
    color: colors.muted,
  },
  dayNumToday: {
    color: colors.azureHover,
  },
  dayNumSelected: {
    color: '#fff',
  },
  dots: {
    flexDirection: 'row',
    gap: 3,
    marginTop: 4,
    minHeight: 6,
  },
  dot: {
    width: 5,
    height: 5,
    borderRadius: 3,
  },
  emptyMonth: {
    marginTop: spacing.sm,
    textAlign: 'center',
    fontFamily: fonts.sans,
    fontSize: 13,
    color: colors.muted,
  },
  pressed: {
    opacity: 0.85,
  },
});
