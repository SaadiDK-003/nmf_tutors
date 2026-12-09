<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\User;
use App\Services\MeetJoinGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __invoke(Request $request, MeetJoinGate $gate): JsonResponse
    {
        $this->authorize('viewAny', ClassSession::class);

        /** @var User $user */
        $user = $request->user();

        $sessions = $user->taughtSessions()
            ->with([
                'course:id,title,default_meet_link,reuse_meet_link',
                'course.students:id,name,email',
            ])
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')
            ->get()
            ->map(function (ClassSession $session) use ($gate) {
                $payload = $gate->studentSessionPayload($session);
                $payload['join_url'] = $payload['has_meet']
                    ? url('/api/v1/teacher/sessions/'.$session->id.'/join')
                    : null;
                $payload['course'] = $session->course?->only(['id', 'title']);
                $payload['students'] = $session->course?->students
                    ?->map(fn (User $student) => $student->only(['id', 'name', 'email']))
                    ->values() ?? [];

                return $payload;
            })
            ->values();

        return response()->json([
            'sessions' => $sessions,
            'meet_join_early_minutes' => $gate->earlyMinutes(),
        ]);
    }
}
