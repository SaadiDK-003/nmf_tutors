<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SplitCourseRequest;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\ApplyCourseWeeklySchedule;
use App\Services\GoogleMeetService;
use App\Support\CourseAssignmentValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        $courseModels = Course::query()
            ->with(['teacher:id,name,email', 'students:id,name,email', 'weeklySchedule'])
            ->withCount('sessions')
            ->orderBy('title')
            ->get();

        $courses = $courseModels->map(function (Course $course) {
            $schedule = $course->weeklySchedule;

            return [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'teacher_id' => $course->teacher_id,
                'teacher' => $course->teacher,
                'students' => $course->students,
                'sessions_count' => $course->sessions_count,
                'default_meet_link' => $course->default_meet_link,
                'reuse_meet_link' => $course->reuse_meet_link,
                'weekly_schedule' => $schedule ? [
                    'days_of_week' => $schedule->normalizedDays(),
                    'time_slots' => $schedule->normalizedTimeSlots(),
                    'start_time' => substr((string) $schedule->start_time, 0, 5),
                    'end_time' => substr((string) $schedule->end_time, 0, 5),
                    'effective_from' => $schedule->effective_from?->toDateString(),
                    'effective_until' => $schedule->effective_until?->toDateString(),
                    'is_active' => $schedule->is_active,
                ] : null,
            ];
        });

        return Inertia::render('Admin/Courses', [
            'courses' => $courses,
            'teachers' => User::query()
                ->where('role', Role::Teacher)
                ->active()
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'students' => User::query()
                ->where('role', Role::Student)
                ->active()
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'studentSubjectTitles' => CourseAssignmentValidator::studentSubjectTitlesFromCourses($courseModels),
            'googleMeetReady' => app(GoogleMeetService::class)->isConfigured(),
            'localMeetDemo' => app()->environment(['local', 'testing']),
        ]);
    }

    public function store(
        StoreCourseRequest $request,
        ApplyCourseWeeklySchedule $applier,
    ): RedirectResponse {
        try {
            $result = DB::transaction(function () use ($request, $applier) {
                $course = Course::query()->create($request->safe()->only(['title', 'description', 'teacher_id']));
                $course->students()->sync($request->validated('student_ids', []));

                return $applier->handle($course, [
                    'time_slots' => $request->validated('time_slots'),
                    'days_of_week' => $request->validated('days_of_week'),
                    'start_time' => $request->validated('start_time'),
                    'end_time' => $request->validated('end_time'),
                    'effective_from' => $request->validated('effective_from'),
                    'effective_until' => $request->validated('effective_until'),
                    'is_active' => $request->boolean('is_active'),
                    'meet_link' => $request->validated('meet_link'),
                ], $request->user());
            });

            $message = sprintf(
                'Course created with weekly timetable. Generated %d upcoming class(es).',
                $result['created'],
            );

            $redirect = redirect()
                ->route('admin.courses.index')
                ->with('success', $message);

            if ($result['conflicts'] !== []) {
                $redirect->with(
                    'warning',
                    'Some dates were skipped due to conflicts: '.implode(' ', array_slice($result['conflicts'], 0, 3)),
                );
            }

            return $redirect;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Failed to create course with weekly schedule.', [
                'exception' => $exception->getMessage(),
            ]);
            report($exception);

            throw ValidationException::withMessages([
                'days_of_week' => 'Could not create this course timetable. Check days, times, and Meet link, then try again.',
            ]);
        }
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);

        $course->update($request->safe()->only(['title', 'description', 'teacher_id']));
        $course->students()->sync($request->validated('student_ids', []));

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Course and assignments updated.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorize('delete', $course);

        $title = $course->title;
        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('success', $title.' was deleted.');
    }

    public function split(SplitCourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);

        $studentIds = array_map('intval', $request->validated('student_ids'));
        $teacherId = (int) $request->validated('teacher_id');

        DB::transaction(function () use ($course, $studentIds, $teacherId): void {
            $newCourse = Course::query()->create([
                'title' => $course->title,
                'description' => $course->description,
                'teacher_id' => $teacherId,
            ]);

            $newCourse->students()->sync($studentIds);
        });

        $teacherName = User::query()->whereKey($teacherId)->value('name') ?? 'the new teacher';

        return redirect()
            ->route('admin.courses.index')
            ->with(
                'success',
                $course->title.' split: new cohort for '.$teacherName.' with '.count($studentIds).' student(s). Existing roster unchanged.',
            );
    }

    public function sessions(Course $course): Response
    {
        $this->authorize('view', $course);

        $course->load(['teacher:id,name', 'students:id,name,email']);

        $now = now();

        $sessions = ClassSession::query()
            ->where('course_id', $course->id)
            ->withCount('recordings')
            ->with(['recordings:id,class_session_id,title,url', 'teacher:id,name'])
            // Past/live first (oldest first), then upcoming (soonest first).
            ->orderByRaw('CASE WHEN starts_at <= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN starts_at <= ? THEN starts_at ELSE NULL END ASC', [$now])
            ->orderByRaw('CASE WHEN starts_at > ? THEN starts_at ELSE NULL END ASC', [$now])
            ->get()
            ->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'title' => $session->title,
                'notes' => $session->notes,
                'topic_covered' => $session->topic_covered,
                'lesson_summary' => $session->lesson_summary,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'status' => $session->status,
                'teacher_attendance_status' => $session->teacherAttendanceStatus(),
                'meet_link' => $session->meet_link,
                'meet_is_demo' => $session->meet_is_demo,
                'recordings_count' => $session->recordings_count,
                'recordings' => $session->recordings,
                'teacher' => $session->teacher,
                'progress_url' => route('progress.show', $session),
            ]);

        return Inertia::render('Admin/CourseSessions', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'teacher' => $course->teacher,
                'students' => $course->students,
            ],
            'sessions' => $sessions,
        ]);
    }
}
