<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\MakeupRequest;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\MeetJoinGate;
use App\Support\StudentSessionMissed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __invoke(Request $request, MeetJoinGate $gate): JsonResponse
    {
        $this->authorize('viewAny', ClassSession::class);

        /** @var User $user */
        $user = $request->user();
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $sessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->whereIn('course_id', $courseIds)
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')
            ->get();

        $attendances = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        $pendingMakeups = MakeupRequest::query()
            ->where('student_id', $user->id)
            ->where('status', MakeupRequest::STATUS_PENDING)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->pluck('class_session_id')
            ->flip();

        $payload = $sessions
            ->map(function (ClassSession $session) use ($gate, $attendances, $pendingMakeups) {
                $attendance = $attendances->get($session->id);
                $base = $gate->studentSessionPayload($session);
                $base['join_url'] = $base['has_meet']
                    ? url('/api/v1/sessions/'.$session->id.'/join')
                    : null;
                $isMissed = StudentSessionMissed::isMissed($session, $attendance);

                return array_merge($base, [
                    'attendance_status' => $attendance?->status,
                    'is_missed' => $isMissed,
                    'makeup_requested' => $pendingMakeups->has($session->id),
                ]);
            })
            ->values();

        return response()->json([
            'sessions' => $payload,
            'meet_join_early_minutes' => $gate->earlyMinutes(),
        ]);
    }
}
