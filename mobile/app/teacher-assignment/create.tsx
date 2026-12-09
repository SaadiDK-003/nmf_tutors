import { Stack, router } from 'expo-router';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import {
  Button,
  ErrorBanner,
  Field,
  LoadingState,
  Screen,
  ScreenScroll,
  SuccessBanner,
} from '@/components/ui';
import { colors, fonts, radii, spacing } from '@/constants/theme';
import { apiRequest, firstError, type ApiError } from '@/lib/api';
import { dueDatePresets, localDateTimeToIso } from '@/lib/datetime';
import { stackHeaderOptions } from '@/lib/navigation';

type Course = { id: number; title: string };

export default function CreateAssignmentScreen() {
  const presets = useMemo(() => dueDatePresets(), []);
  const [courses, setCourses] = useState<Course[]>([]);
  const [courseQuery, setCourseQuery] = useState('');
  const [title, setTitle] = useState('');
  const [instructions, setInstructions] = useState('');
  const [courseId, setCourseId] = useState<number | null>(null);
  const [dueAt, setDueAt] = useState(presets[0]?.value ?? '');
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  const loadCourses = useCallback(async () => {
    try {
      const payload = await apiRequest<{ courses: Course[] }>('/teacher/assignments');
      const list = payload.courses ?? [];
      setCourses(list);
      if (list.length > 0) {
        setCourseId(list[0].id);
      }
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadCourses();
  }, [loadCourses]);

  const visibleCourses = useMemo(() => {
    const q = courseQuery.trim().toLowerCase();
    if (!q) {
      return courses;
    }
    return courses.filter((course) => course.title.toLowerCase().includes(q));
  }, [courses, courseQuery]);

  const submit = async () => {
    if (!title.trim() || !courseId) {
      setError('Title and course are required.');
      return;
    }

    const dueIso = localDateTimeToIso(dueAt);
    if (!dueIso) {
      setError('Use a due date like 2026-12-15 23:59.');
      return;
    }

    setSubmitting(true);
    setError(null);
    setSuccess(null);
    try {
      const result = await apiRequest<{ message?: string; assignment?: { id: number } }>(
        '/teacher/assignments',
        {
          method: 'POST',
          body: JSON.stringify({
            title: title.trim(),
            instructions: instructions.trim() || null,
            course_id: courseId,
            due_at: dueIso,
            status: 'published',
            student_ids: [],
          }),
        },
      );
      setSuccess(result.message || 'Assignment created.');
      const newId = result.assignment?.id;
      if (newId) {
        router.replace(`/teacher-assignment/${newId}`);
      } else {
        router.back();
      }
    } catch (err) {
      setError(firstError(err as ApiError));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <>
      <Stack.Screen options={{ ...stackHeaderOptions, title: 'New assignment' }} />
      {loading ? (
        <Screen variant="stack">
          <LoadingState />
        </Screen>
      ) : (
        <ScreenScroll variant="stack" keyboard>
          {success ? <SuccessBanner message={success} /> : null}
          {error ? <ErrorBanner message={error} /> : null}

          <Field label="Title" value={title} onChangeText={setTitle} placeholder="Homework title" />
          <Field
            label="Instructions"
            multiline
            numberOfLines={5}
            value={instructions}
            onChangeText={setInstructions}
            placeholder="What should students do?"
            style={{ minHeight: 120, textAlignVertical: 'top' }}
          />

          <Text style={styles.label}>Course</Text>
          {courses.length > 6 ? (
            <Field
              label="Find course"
              value={courseQuery}
              onChangeText={setCourseQuery}
              placeholder="Filter by name"
              autoCorrect={false}
            />
          ) : null}
          {courses.length === 0 ? (
            <Text style={styles.hint}>No courses on your account yet. Create courses on the web portal.</Text>
          ) : visibleCourses.length === 0 ? (
            <Text style={styles.hint}>No courses match that filter.</Text>
          ) : (
            <View style={styles.chipList}>
              {visibleCourses.map((course) => {
                const selected = courseId === course.id;
                return (
                  <Pressable
                    key={course.id}
                    onPress={() => setCourseId(course.id)}
                    style={({ pressed }) => [
                      styles.chip,
                      selected && styles.chipSelected,
                      pressed && { opacity: 0.9 },
                    ]}
                  >
                    <Text style={[styles.chipText, selected && styles.chipTextSelected]}>
                      {course.title}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          )}

          <Text style={styles.label}>Due date</Text>
          <View style={styles.chipList}>
            {presets.map((preset) => (
              <Pressable
                key={preset.label}
                onPress={() => setDueAt(preset.value)}
                style={({ pressed }) => [
                  styles.chip,
                  dueAt === preset.value && styles.chipSelected,
                  pressed && { opacity: 0.9 },
                ]}
              >
                <Text style={[styles.chipText, dueAt === preset.value && styles.chipTextSelected]}>
                  {preset.label}
                </Text>
              </Pressable>
            ))}
          </View>

          <Field
            label="Custom due date & time"
            value={dueAt}
            onChangeText={setDueAt}
            placeholder="2026-12-15 23:59"
            autoCapitalize="none"
            autoCorrect={false}
          />
          <Text style={styles.hint}>
            Use a shortcut above, or type date and time like 2026-12-15 23:59. Publishes right away.
          </Text>

          <Button
            title={submitting ? 'Creating…' : 'Create assignment'}
            icon="cloud-upload-outline"
            disabled={submitting || courses.length === 0}
            onPress={submit}
          />
        </ScreenScroll>
      )}
    </>
  );
}

const styles = StyleSheet.create({
  label: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.inkSoft,
    marginTop: spacing.sm,
    marginBottom: 8,
  },
  hint: {
    fontFamily: fonts.sans,
    fontSize: 12,
    color: colors.muted,
    marginBottom: spacing.sm,
  },
  chipList: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: spacing.md,
  },
  chip: {
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: radii.pill,
    borderWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.surface,
  },
  chipSelected: {
    borderColor: colors.azure,
    backgroundColor: 'rgba(29,111,216,0.08)',
  },
  chipText: {
    fontFamily: fonts.sansSemi,
    fontSize: 13,
    color: colors.inkSoft,
  },
  chipTextSelected: {
    color: colors.azureHover,
  },
});
