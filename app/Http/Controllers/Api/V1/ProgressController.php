<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $now = now();
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $sessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->whereIn('course_id', $courseIds)
            ->orderByRaw('CASE WHEN starts_at <= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN starts_at <= ? THEN starts_at ELSE NULL END ASC', [$now])
            ->orderByRaw('CASE WHEN starts_at > ? THEN starts_at ELSE NULL END ASC', [$now])
            ->limit(100)
            ->get();

        $tracker = app(SessionAttendanceTracker::class);
        foreach ($sessions as $session) {
            if ($session->ends_at && $session->ends_at->isPast() && $session->status === 'scheduled') {
                $tracker->markMissedForSession($session);
            }
        }

        $attendances = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        return response()->json([
            'sessions' => $sessions->map(function (ClassSession $session) use ($attendances) {
                $attendance = $attendances->get($session->id);

                return [
                    'id' => $session->id,
                    'title' => $session->title,
                    'starts_at' => $session->starts_at?->toIso8601String(),
                    'ends_at' => $session->ends_at?->toIso8601String(),
                    'status' => $session->status,
                    'topic_covered' => $session->topic_covered,
                    'course' => $session->course?->only(['id', 'title']),
                    'teacher' => $session->teacher?->only(['id', 'name']),
                    'my_attendance_status' => $attendance?->status,
                    'has_progress' => filled($session->topic_covered)
                        || filled($session->lesson_summary)
                        || filled($session->tutor_feedback),
                ];
            })->values(),
        ]);
    }

    public function show(Request $request, ClassSession $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorize('view', $session);

        $enrolled = $user->enrolledCourses()->whereKey($session->course_id)->exists();
        abort_unless($enrolled, 403);

        $session->load([
            'course:id,title',
            'teacher:id,name',
            'recordings.addedBy:id,name',
        ]);

        $attendance = SessionAttendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $user->id)
            ->first();

        return response()->json([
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
            'my_attendance' => [
                'status' => $attendance?->status,
                'notes' => $attendance?->notes,
            ],
            'recordings' => $session->recordings->map(fn ($recording) => [
                'id' => $recording->id,
                'title' => $recording->title,
                'url' => $recording->url,
                'created_at' => $recording->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
