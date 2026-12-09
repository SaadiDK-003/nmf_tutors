<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\User;
use App\Services\MeetJoinGate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MeetJoinGate $gate): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $courses = $user->enrolledCourses()
            ->with('teacher:id,name')
            ->orderBy('title')
            ->get(['courses.id', 'courses.title', 'courses.description', 'courses.teacher_id'])
            ->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'teacher' => $course->teacher?->only(['id', 'name']),
            ])
            ->values();

        $upcomingSessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->whereIn('course_id', $courseIds)
            ->tap(fn (Builder $query) => $this->scopeLiveNow($query, $gate))
            ->orderBy('starts_at')
            ->limit(10)
            ->get()
            ->map(fn (ClassSession $session) => $this->sessionPayload($gate, $session))
            ->values();

        return response()->json([
            'courses' => $courses,
            'upcoming_sessions' => $upcomingSessions,
            'meet_join_early_minutes' => $gate->earlyMinutes(),
        ]);
    }

    /**
     * @param  Builder<ClassSession>  $query
     * @return Builder<ClassSession>
     */
    protected function scopeLiveNow(Builder $query, MeetJoinGate $gate): Builder
    {
        $now = now();
        $early = $gate->earlyMinutes();

        return $query
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now->copy()->addMinutes($early))
            ->where('ends_at', '>=', $now);
    }

    /**
     * @return array<string, mixed>
     */
    protected function sessionPayload(MeetJoinGate $gate, ClassSession $session): array
    {
        $payload = $gate->studentSessionPayload($session);
        $payload['join_url'] = $payload['has_meet']
            ? url('/api/v1/sessions/'.$session->id.'/join')
            : null;

        return $payload;
    }
}
