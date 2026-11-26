<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EarlyTeacherJoinsCancelledVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelled_sessions_are_excluded_from_early_joins_and_class_attendance(): void
    {
        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);

        $developer = User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
            'is_active' => true,
        ]);
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Moaaz Shah Math classes',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        app(PlatformSettingsService::class)->current()->forceFill([
            'meet_join_early_minutes' => 1,
        ])->save();
        app(PlatformSettingsService::class)->forgetCache();

        $cancelled = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Moaaz Shah Math classes',
            'starts_at' => now()->subDays(4)->setTime(15, 0),
            'ends_at' => now()->subDays(4)->setTime(16, 0),
            'meet_link' => 'https://meet.google.com/cancelled-early',
            'status' => 'cancelled',
            'teacher_joined_at' => now()->subDays(6),
        ]);

        $activeEarly = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Moaaz Shah Math classes',
            'starts_at' => now()->addDay()->setTime(15, 0),
            'ends_at' => now()->addDay()->setTime(16, 0),
            'meet_link' => 'https://meet.google.com/active-early',
            'status' => 'scheduled',
            'teacher_joined_at' => now()->subHour(),
        ]);

        $this->actingAs($developer)
            ->get('/admin/developer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/DeveloperPortal', false)
                ->where('early_teacher_joins', function ($rows) use ($cancelled, $activeEarly) {
                    $rows = collect($rows);

                    return $rows->every(fn ($row) => (int) $row['id'] !== $cancelled->id)
                        && $rows->contains(fn ($row) => (int) $row['id'] === $activeEarly->id);
                }));

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query([
                'from' => now()->subDays(10)->toDateString(),
                'to' => now()->toDateString(),
                'teacher_id' => $teacher->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->where('sessions', fn ($sessions) => collect($sessions)->every(
                    fn ($session) => (int) $session['id'] !== $cancelled->id
                )));
    }

    public function test_ended_past_classes_are_excluded_from_early_joins_and_clear(): void
    {
        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);

        $developer = User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
            'is_active' => true,
        ]);
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Past early join course',
            'teacher_id' => $teacher->id,
        ]);

        app(PlatformSettingsService::class)->current()->forceFill([
            'meet_join_early_minutes' => 1,
        ])->save();
        app(PlatformSettingsService::class)->forgetCache();

        $pastEarly = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Already finished early join',
            'starts_at' => now()->subDays(2)->setTime(20, 0),
            'ends_at' => now()->subDays(2)->setTime(21, 0),
            'meet_link' => 'https://meet.google.com/past-early',
            'status' => 'completed',
            'teacher_joined_at' => now()->subDays(2)->setTime(19, 2),
        ]);

        $this->actingAs($developer)
            ->get('/admin/developer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/DeveloperPortal', false)
                ->where('early_teacher_joins', fn ($rows) => collect($rows)->every(
                    fn ($row) => (int) $row['id'] !== $pastEarly->id
                )));

        $this->actingAs($developer)
            ->post('/admin/developer/clear-early-joins', [
                'confirm' => true,
            ])
            ->assertRedirect(route('admin.developer.show'));

        $this->assertNotNull($pastEarly->fresh()->teacher_joined_at);
    }
}
