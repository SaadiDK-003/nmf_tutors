<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\StudentRegistrationPreference;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PruneRejectedApplicationsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_prunes_rejected_applications_older_than_retention_window(): void
    {
        Carbon::setTestNow('2026-11-17 12:00:00');

        $admin = User::factory()->admin()->create();

        $oldStudent = User::factory()->student()->create([
            'email' => 'old.rejected.student@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Rejected,
            'registration_reviewed_at' => now()->subHours(73),
            'deactivated_at' => now()->subHours(73),
        ]);

        StudentRegistrationPreference::query()->create([
            'user_id' => $oldStudent->id,
            'programme_id' => null,
            'level_id' => null,
            'subject_ids' => null,
        ]);

        $oldTeacher = User::factory()->teacher()->create([
            'email' => 'old.rejected.teacher@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Rejected,
            'registration_reviewed_at' => now()->subHours(72),
            'deactivated_at' => now()->subHours(72),
        ]);

        $recentRejected = User::factory()->student()->create([
            'email' => 'recent.rejected@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Rejected,
            'registration_reviewed_at' => now()->subHours(71),
            'deactivated_at' => now()->subHours(71),
        ]);

        $pending = User::factory()->student()->create([
            'email' => 'pending.student@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'registration_reviewed_at' => null,
        ]);

        $approved = User::factory()->student()->create([
            'email' => 'approved.student@example.com',
            'is_active' => true,
            'registration_status' => RegistrationStatus::Approved,
            'registration_reviewed_at' => now()->subDays(10),
        ]);

        app(AuditLogger::class)->log($admin, 'student.rejected', $oldStudent, [
            'email' => $oldStudent->email,
        ]);
        app(AuditLogger::class)->log($admin, 'teacher.rejected', $oldTeacher, [
            'email' => $oldTeacher->email,
        ]);

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TeacherApplicationRejectedNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $oldTeacher->id,
            'data' => json_encode(['message' => 'Rejected']),
            'created_at' => now()->subHours(72),
            'updated_at' => now()->subHours(72),
        ]);

        $this->artisan('nmf:prune-rejected-applications')
            ->expectsOutputToContain('Deleted 2 rejected application(s).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $oldStudent->id]);
        $this->assertDatabaseMissing('users', ['id' => $oldTeacher->id]);
        $this->assertDatabaseMissing('student_registration_preferences', ['user_id' => $oldStudent->id]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $oldTeacher->id,
            'notifiable_type' => User::class,
        ]);

        $this->assertDatabaseHas('users', ['id' => $recentRejected->id]);
        $this->assertDatabaseHas('users', ['id' => $pending->id]);
        $this->assertDatabaseHas('users', ['id' => $approved->id]);

        $this->assertSame(2, AuditLog::query()->whereIn('action', ['student.rejected', 'teacher.rejected'])->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student.rejected',
            'subject_id' => $oldStudent->id,
        ]);
    }

    public function test_dry_run_does_not_delete(): void
    {
        Carbon::setTestNow('2026-11-17 12:00:00');

        $user = User::factory()->student()->create([
            'email' => 'dry.run.rejected@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Rejected,
            'registration_reviewed_at' => now()->subHours(80),
            'deactivated_at' => now()->subHours(80),
        ]);

        $this->artisan('nmf:prune-rejected-applications', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run: 1 rejected application(s) would be deleted')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_skips_rejected_student_still_enrolled_in_a_course(): void
    {
        Carbon::setTestNow('2026-11-17 12:00:00');

        $teacher = User::factory()->teacher()->create([
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $rejectedEnrolled = User::factory()->student()->create([
            'email' => 'enrolled.rejected@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Rejected,
            'registration_reviewed_at' => now()->subHours(100),
            'deactivated_at' => now()->subHours(100),
        ]);

        $course = Course::query()->create([
            'title' => 'Edge Case Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$rejectedEnrolled->id]);

        $this->artisan('nmf:prune-rejected-applications')
            ->expectsOutputToContain('No rejected applications older than 72 hours.')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $rejectedEnrolled->id]);
    }

    public function test_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'nmf:prune-rejected-applications'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
