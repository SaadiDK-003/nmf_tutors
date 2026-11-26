<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Validation\Validator;

class CourseAssignmentValidator
{
    public static function normalizeTitle(?string $title): string
    {
        return mb_strtolower(trim((string) $title));
    }

    public static function apply(Validator $validator, ?int $ignoreCourseId = null): void
    {
        $validator->after(function (Validator $validator) use ($ignoreCourseId): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->getData();
            $title = self::normalizeTitle($data['title'] ?? null);
            $teacherId = isset($data['teacher_id']) ? (int) $data['teacher_id'] : null;
            /** @var list<int|string> $studentIds */
            $studentIds = array_values(array_filter((array) ($data['student_ids'] ?? [])));

            if ($title === '' || ! $teacherId) {
                return;
            }

            $duplicateTeacherCourse = Course::query()
                ->when($ignoreCourseId, fn ($query) => $query->whereKeyNot($ignoreCourseId))
                ->where('teacher_id', $teacherId)
                ->whereRaw('LOWER(TRIM(title)) = ?', [$title])
                ->exists();

            if ($duplicateTeacherCourse) {
                $validator->errors()->add(
                    'title',
                    'This teacher already has a course with that title. Use a different title or edit the existing course.',
                );
            }

            if ($studentIds === []) {
                return;
            }

            $conflicts = Course::query()
                ->when($ignoreCourseId, fn ($query) => $query->whereKeyNot($ignoreCourseId))
                ->whereRaw('LOWER(TRIM(title)) = ?', [$title])
                ->whereHas('students', fn ($query) => $query->whereIn('users.id', $studentIds))
                ->with(['students:id,name'])
                ->get();

            if ($conflicts->isEmpty()) {
                return;
            }

            $blockedNames = $conflicts
                ->flatMap(fn (Course $course) => $course->students)
                ->filter(fn ($student) => in_array($student->id, array_map('intval', $studentIds), true))
                ->unique('id')
                ->pluck('name')
                ->values();

            if ($blockedNames->isNotEmpty()) {
                $validator->errors()->add(
                    'student_ids',
                    'Already enrolled in this subject: '.$blockedNames->implode(', ').'. Assign them to a different subject, or another teacher’s cohort only if they are not already in this title.',
                );
            }
        });
    }

    /**
     * @param  iterable<int, Course>  $courses
     * @return array<string, list<string>>
     */
    public static function studentSubjectTitlesFromCourses(iterable $courses): array
    {
        $map = [];

        foreach ($courses as $course) {
            $title = trim((string) $course->title);
            if ($title === '') {
                continue;
            }

            foreach ($course->students as $student) {
                $map[(string) $student->id] ??= [];
                if (! in_array($title, $map[(string) $student->id], true)) {
                    $map[(string) $student->id][] = $title;
                }
            }
        }

        return $map;
    }
}
