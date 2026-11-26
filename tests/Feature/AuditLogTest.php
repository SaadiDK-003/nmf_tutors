<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_user_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'New Teacher',
                'email' => 'new-teacher@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'teacher',
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.created',
        ]);
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'name' => 'Amina Teacher',
            'email' => 'teacher@nmf.test',
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'user.activated',
            'subject_type' => $teacher->getMorphClass(),
            'subject_id' => $teacher->id,
            'properties' => [
                'email' => 'teacher@nmf.test',
                'role' => 'teacher',
                'admin_role' => null,
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs', false)
                ->has('logs', 1)
                ->where('logs.0.action', 'user.activated')
                ->where('logs.0.action_label', 'User activated')
                ->where('logs.0.subject_label', 'Amina Teacher')
                ->where('logs.0.user.name', $admin->name)
                ->missing('logs.0.user.email')
                ->where('logs.0.details.0.label', 'Email')
                ->where('logs.0.details.0.value', 'teacher@nmf.test')
                ->missing('logs.0.subject_type')
                ->missing('logs.0.properties'));
    }

    public function test_course_schedule_audit_formats_time_slots_for_humans(): void
    {
        $admin = User::factory()->admin()->create();

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'course.schedule.upserted',
            'subject_type' => 'App\\Models\\Course',
            'subject_id' => 14,
            'properties' => [
                'days_of_week' => ['mon', 'wed', 'sat'],
                'time_slots' => [
                    ['day' => 'mon', 'start' => '19:30', 'end' => '20:30'],
                    ['day' => 'wed', 'start' => '20:00', 'end' => '21:00'],
                    ['day' => 'sat', 'start' => '14:00', 'end' => '15:30'],
                ],
                'is_active' => true,
                'created_sessions' => 37,
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs', false)
                ->where('logs.0.action', 'course.schedule.upserted')
                ->where('logs.0.action_label', 'Course Schedule Upserted')
                ->where('logs.0.details.0.label', 'Days')
                ->where('logs.0.details.0.value', 'Mon, Wed, Sat')
                ->where('logs.0.details.1.label', 'Time slots')
                ->where(
                    'logs.0.details.1.value',
                    'Mon 7:30–8:30 PM; Wed 8:00–9:00 PM; Sat 2:00–3:30 PM',
                ));
    }

    public function test_admin_sees_registration_applied_audit_labels(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'name' => 'Saad Applicant',
            'email' => 'saad.applicant@example.com',
        ]);

        AuditLog::query()->create([
            'user_id' => null,
            'action' => 'teacher.applied',
            'subject_type' => $applicant->getMorphClass(),
            'subject_id' => $applicant->id,
            'properties' => [
                'email' => 'saad.applicant@example.com',
                'subjects' => 'Mathematics, Physics',
                'review_url' => '/admin/teacher-applications?applicant='.$applicant->id,
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs', false)
                ->has('logs', 1)
                ->where('logs.0.action', 'teacher.applied')
                ->where('logs.0.action_label', 'Teacher applied')
                ->where('logs.0.action_tone', 'emerald')
                ->where('logs.0.subject_label', 'Saad Applicant')
                ->where('logs.0.user', null)
                ->where('logs.0.details', fn ($details) => collect($details)->contains(
                    fn ($row) => ($row['label'] ?? null) === 'Subjects' && ($row['value'] ?? null) === 'Mathematics, Physics',
                )));
    }

    public function test_teacher_cannot_view_audit_logs(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }

    public function test_support_staff_cannot_view_audit_logs(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }
}
