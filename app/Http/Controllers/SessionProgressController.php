<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSessionProgressRequest;
use App\Http\Requests\UpsertSessionAttendanceRequest;
use App\Models\ClassSession;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\ClassMissedNotification;
use App\Services\SessionAttendanceTracker;
use App\Support\PendingAttendanceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionProgressController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $now = now();

        $attendanceCounts = [
            'attendances as attendances_count',
            'attendances as present_count' => fn ($query) => $query->where('status', 'present'),
            'attendances as late_count' => fn ($query) => $query->where('status', 'late'),
            'attendances as absent_count' => fn ($query) => $query->where('status', 'absent'),
            'attendances as excused_count' => fn ($query) => $query->where('status', 'excused'),
        ];

        $query = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->withCount($attendanceCounts)
            // Past/live first (oldest first), then upcoming (soonest first).
            ->orderByRaw('CASE WHEN starts_at <= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN starts_at <= ? THEN starts_at ELSE NULL END ASC', [$now])
            ->orderByRaw('CASE WHEN starts_at > ? THEN starts_at ELSE NULL END ASC', [$now]);

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } elseif ($user->isStudent()) {
            $courseIds = $user->enrolledCourses()->pluck('courses.id');
            $query->whereIn('course_id', $courseIds);
        }

        $sessions = $query->limit(100)->get();

        // Keep Progress status in sync for ended classes (successful joins used to stay "scheduled").
        $tracker = app(SessionAttendanceTracker::class);
        foreach ($sessions as $session) {
            if ($session->ends_at && $session->ends_at->isPast() && $session->status === 'scheduled') {
                $tracker->markMissedForSession($session);
            }
        }
        $sessions->loadCount($attendanceCounts);

        return Inertia::render('Progress/Index', [
            'sessions' => $sessions->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'title' => $session->title,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'status' => $session->status,
                'topic_covered' => $session->topic_covered,
                'course' => $session->course,
                'teacher' => $session->teacher,
                'attendances_count' => (int) $session->attendances_count,
                'present_count' => (int) $session->present_count,
                'late_count' => (int) $session->late_count,
                'absent_count' => (int) $session->absent_count,
                'excused_count' => (int) $session->excused_count,
                'has_progress' => filled($session->topic_covered) || filled($session->lesson_summary) || filled($session->tutor_feedback),
            ]),
            'canManage' => $user->isAdmin() || $user->isTeacher(),
            'canEditAttendance' => $user->isAdmin(),
            'filterDefaults' => [
                'when' => 'past',
            ],
        ]);
    }

    public function show(Request $request, ClassSession $session): Response
    {
        $user = $request->user();
        $this->authorizeView($user, $session);

        $session->load([
            'course.students:id,name,email',
            'teacher:id,name',
            'attendances',
            'recordings.addedBy:id,name',
        ]);

        $canManage = $user->isAdmin() || ($user->isTeacher() && $session->teacher_id === $user->id);
        $canEditAttendance = $user->isAdmin();

        $attendanceByStudent = $session->attendances->keyBy('student_id');
        $students = ($session->course?->students ?? collect())->map(function ($student) use ($attendanceByStudent, $canManage) {
            $row = $attendanceByStudent->get($student->id);

            $payload = [
                'id' => $student->id,
                'name' => $student->name,
                'status' => $row?->status ?? 'present',
                'notes' => $row?->notes,
            ];

            if ($canManage) {
                $payload['email'] = $student->email;
            }

            return $payload;
        })->values();

        return Inertia::render('Progress/Show', [
            'session' => [
                'id' => $session->id,
                'title' => $session->title,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'status' => $session->status,
                'notes' => $session->notes,
                'topic_covered' => $session->topic_covered,
                'lesson_summary' => $session->lesson_summary,
                'tutor_feedback' => $session->tutor_feedback,
                'course' => $session->course?->only(['id', 'title']),
                'teacher' => $session->teacher?->only(['id', 'name']),
            ],
            'students' => $students,
            'recordings' => $session->recordings->map(fn ($recording) => [
                'id' => $recording->id,
                'title' => $recording->title,
                'url' => $recording->url,
                'created_at' => $recording->created_at?->toIso8601String(),
                'added_by' => $recording->addedBy?->only(['id', 'name']),
            ])->values(),
            'canManage' => $canManage,
            'canEditAttendance' => $canEditAttendance,
        ]);
    }

    public function updateProgress(UpdateSessionProgressRequest $request, ClassSession $session): RedirectResponse
    {
        $session->update($request->validated());

        return back()->with('success', 'Lesson progress saved.');
    }

    public function updateAttendance(
        UpsertSessionAttendanceRequest $request,
        ClassSession $session,
        PendingAttendanceSession $pendingAttendance,
    ): RedirectResponse {
        $allowedStudentIds = $session->course?->students()->pluck('users.id') ?? collect();
        $newlyAbsentStudentIds = [];

        foreach ($request->input('attendances', []) as $row) {
            $studentId = (int) $row['student_id'];
            if (! $allowedStudentIds->contains($studentId)) {
                continue;
            }

            $previousStatus = SessionAttendance::query()
                ->where('class_session_id', $session->id)
                ->where('student_id', $studentId)
                ->value('status');

            $status = (string) $row['status'];

            SessionAttendance::query()->updateOrCreate(
                [
                    'class_session_id' => $session->id,
                    'student_id' => $studentId,
                ],
                [
                    'status' => $status,
                    'notes' => $row['notes'] ?? null,
                    'marked_by' => $request->user()->id,
                ],
            );

            if ($status === 'absent' && $previousStatus !== 'absent') {
                $newlyAbsentStudentIds[] = $studentId;
            }
        }

        if ($session->status === 'scheduled') {
            $session->update(['status' => 'completed']);
        }

        $pendingAttendance->clearSkip($request, $session->id);

        if ($newlyAbsentStudentIds !== []) {
            User::query()
                ->whereIn('id', array_unique($newlyAbsentStudentIds))
                ->get()
                ->each(fn (User $student) => $student->notify(new ClassMissedNotification($session)));
        }

        return back()->with('success', 'Attendance saved.');
    }

    public function dismissAttendancePrompt(
        Request $request,
        ClassSession $session,
        PendingAttendanceSession $pendingAttendance,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user?->isTeacher() || $session->teacher_id !== $user->id) {
            abort(403);
        }

        $pendingAttendance->skip($request, $session->id);

        return back();
    }

    private function authorizeView($user, ClassSession $session): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isTeacher() && $session->teacher_id === $user->id) {
            return;
        }

        if ($user->isStudent() && $user->enrolledCourses()->whereKey($session->course_id)->exists()) {
            return;
        }

        abort(403);
    }
}
