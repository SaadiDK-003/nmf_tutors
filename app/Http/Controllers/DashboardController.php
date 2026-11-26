<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\MeetJoinGate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        return match ($user->role) {
            Role::Admin => $this->adminDashboard(),
            Role::Teacher => $this->teacherDashboard($user),
            Role::Student => $this->studentDashboard($user),
            Role::Developer => redirect()->route('admin.developer.show'),
        };
    }

    protected function adminDashboard(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'users' => User::query()->withoutDevelopers()->count(),
                'teachers' => User::query()->where('role', Role::Teacher)->count(),
                'students' => User::query()->where('role', Role::Student)->count(),
                'courses' => Course::query()->count(),
                'sessions' => ClassSession::query()->count(),
            ],
            'upcomingSessions' => ClassSession::query()
                ->with([
                    'course:id,title',
                    'course.students:id,name',
                    'teacher:id,name',
                ])
                ->tap(fn (Builder $query) => $this->scopeLiveNow($query))
                ->orderBy('starts_at')
                ->limit(8)
                ->get(),
        ]);
    }

    protected function teacherDashboard(User $user): Response
    {
        return Inertia::render('Teacher/Dashboard', [
            'courses' => $user->taughtCourses()
                ->with(['students:id,name'])
                ->withCount('students')
                ->orderBy('title')
                ->get(['id', 'title', 'description']),
            'upcomingSessions' => $user->taughtSessions()
                ->with(['course:id,title', 'course.students:id,name'])
                ->tap(fn (Builder $query) => $this->scopeLiveNow($query))
                ->orderBy('starts_at')
                ->limit(10)
                ->get(),
        ]);
    }

    protected function studentDashboard(User $user): Response
    {
        $courseIds = $user->enrolledCourses()->pluck('courses.id');
        $gate = app(MeetJoinGate::class);

        return Inertia::render('Student/Dashboard', [
            'courses' => $user->enrolledCourses()
                ->with('teacher:id,name')
                ->orderBy('title')
                ->get(['courses.id', 'courses.title', 'courses.description', 'courses.teacher_id']),
            'upcomingSessions' => ClassSession::query()
                ->with(['course:id,title', 'teacher:id,name'])
                ->whereIn('course_id', $courseIds)
                ->tap(fn (Builder $query) => $this->scopeLiveNow($query))
                ->orderBy('starts_at')
                ->limit(10)
                ->get()
                ->map(fn (ClassSession $session) => $gate->studentSessionPayload($session))
                ->values(),
        ]);
    }

    /**
     * Classes that are live now, or within the Meet join-early window before start.
     *
     * @param  Builder<ClassSession>  $query
     * @return Builder<ClassSession>
     */
    protected function scopeLiveNow(Builder $query): Builder
    {
        $now = now();
        $early = app(MeetJoinGate::class)->earlyMinutes();

        return $query
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now->copy()->addMinutes($early))
            ->where('ends_at', '>=', $now);
    }
}
