<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\MeetJoinGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MeetJoinGate $gate): JsonResponse
    {
        $admin = $request->user();

        $upcoming = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '>=', now()->subHours(2))
            ->orderBy('starts_at')
            ->limit(8)
            ->get()
            ->map(function (ClassSession $session) use ($gate, $admin) {
                $payload = $gate->studentSessionPayload($session);
                $payload['course'] = $session->course?->only(['id', 'title']);
                $payload['teacher'] = $session->teacher?->only(['id', 'name']);
                // Admins may open Meet for support outside the student join window.
                $payload['can_join'] = $gate->userCanAccessMeet($admin, $session);

                return $payload;
            })
            ->values();

        return response()->json([
            'stats' => [
                'users' => User::query()->withoutDevelopers()->count(),
                'teachers' => User::query()->where('role', Role::Teacher)->where('is_active', true)->count(),
                'students' => User::query()->where('role', Role::Student)->where('is_active', true)->count(),
                'courses' => Course::query()->count(),
                'sessions' => ClassSession::query()->where('status', '!=', 'cancelled')->count(),
                'pending_teacher_applications' => User::query()
                    ->where('role', Role::Teacher)
                    ->where('registration_status', RegistrationStatus::Pending)
                    ->count(),
                'pending_student_applications' => User::query()
                    ->where('role', Role::Student)
                    ->where('registration_status', RegistrationStatus::Pending)
                    ->count(),
            ],
            'upcoming_sessions' => $upcoming,
            'meet_join_early_minutes' => $gate->earlyMinutes(),
        ]);
    }
}
