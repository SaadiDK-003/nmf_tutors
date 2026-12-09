<?php

namespace App\Http\Controllers\Api\V1\Teacher;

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

        $courses = $user->taughtCourses()
            ->with(['students:id,name'])
            ->withCount('students')
            ->orderBy('title')
            ->get(['id', 'title', 'description'])
            ->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'students_count' => $course->students_count,
                'students' => $course->students
                    ->map(fn (User $student) => $student->only(['id', 'name']))
                    ->values(),
            ])
            ->values();

        $upcomingSessions = $user->taughtSessions()
            ->with(['course:id,title', 'course.students:id,name'])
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
            ? url('/api/v1/teacher/sessions/'.$session->id.'/join')
            : null;
        $payload['course'] = $session->course?->only(['id', 'title']);
        $payload['students'] = $session->course?->students
            ?->map(fn (User $student) => $student->only(['id', 'name']))
            ->values() ?? [];

        return $payload;
    }
}
