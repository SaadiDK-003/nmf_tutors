<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\MakeupClassScheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlatformPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->teacher()->inactive()->create([
            'email' => 'gone@example.com',
        ]);

        $this->post('/login', [
            'email' => 'gone@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_role_isolation_blocks_cross_portal_access(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($teacher)->get('/admin/users')->assertForbidden();
        $this->actingAs($student)->get('/teacher/sessions')->assertForbidden();
        $this->actingAs($teacher)->get('/student/schedule')->assertForbidden();
    }

    public function test_admin_can_deactivate_teacher_and_assign_course(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post("/admin/users/{$teacher->id}/deactivate")
            ->assertRedirect();

        $this->assertFalse($teacher->fresh()->is_active);

        $this->actingAs($admin)
            ->post("/admin/users/{$teacher->id}/activate")
            ->assertRedirect();

        $this->assertTrue($teacher->fresh()->is_active);

        $this->actingAs($admin)->post('/admin/courses', $this->courseTimetablePayload([
            'title' => 'Tajweed',
            'description' => 'Live practice',
            'teacher_id' => $teacher->id,
            'student_ids' => [$student->id],
            'meet_link' => 'https://meet.google.com/tajweed-room',
        ]))->assertRedirect('/admin/courses');

        $course = Course::query()->where('title', 'Tajweed')->firstOrFail();
        $this->assertTrue($course->students()->whereKey($student->id)->exists());
    }

    public function test_admin_can_delete_teacher_and_student_and_reuse_email(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'email' => 'delete.teacher@example.com',
        ]);
        $student = User::factory()->student()->create([
            'email' => 'delete.student@example.com',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/users/{$teacher->id}")
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);

        $this->actingAs($admin)
            ->delete("/admin/users/{$student->id}")
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $student->id]);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Reused Teacher',
                'email' => 'delete.teacher@example.com',
                'password' => 'password',
                'role' => Role::Teacher->value,
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'email' => 'delete.teacher@example.com',
            'name' => 'Reused Teacher',
        ]);
    }

    public function test_users_directory_hides_super_admins_and_lists_support(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Listed']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Other Super']);
        $support = User::factory()->support()->create(['name' => 'Support Listed']);
        $teacher = User::factory()->teacher()->create(['name' => 'Teacher Listed']);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users', false)
                ->has('users', 2)
                ->where('users', fn ($users) => collect($users)->pluck('name')->sort()->values()->all() === [
                    'Support Listed',
                    'Teacher Listed',
                ]));

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_super_admin_can_delete_support_but_not_other_supers(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $this->actingAs($admin)
            ->delete("/admin/users/{$otherAdmin->id}")
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete("/admin/users/{$support->id}")
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseMissing('users', ['id' => $support->id]);
    }

    public function test_support_staff_cannot_delete_other_support_accounts(): void
    {
        $support = User::factory()->support()->create();
        $otherSupport = User::factory()->support()->create();

        $this->actingAs($support)
            ->delete("/admin/users/{$otherSupport->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherSupport->id]);
    }

    public function test_support_staff_cannot_promote_teacher_to_admin(): void
    {
        $support = User::factory()->support()->create();
        $teacher = User::factory()->teacher()->create([
            'name' => 'Keep Teacher',
            'email' => 'keep.teacher@example.com',
        ]);

        $this->actingAs($support)
            ->put("/admin/users/{$teacher->id}", [
                'name' => 'Keep Teacher',
                'email' => 'keep.teacher@example.com',
                'role' => Role::Admin->value,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $teacher->refresh();
        $this->assertTrue($teacher->isTeacher());
        $this->assertFalse($teacher->isSuperAdmin());
    }

    public function test_non_admin_cannot_delete_users(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($teacher)
            ->delete("/admin/users/{$student->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_scheduling_sends_notifications_and_saves_meet_link(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $course = Course::query()->create([
            'title' => 'Foundations',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $this->actingAs($admin)->post('/admin/sessions', [
            'course_id' => $course->id,
            'title' => 'Live class',
            'notes' => 'Bring mushaf',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
        ])->assertRedirect('/admin/sessions');

        $session = ClassSession::query()->where('title', 'Live class')->firstOrFail();
        $this->assertSame('https://meet.google.com/abc-defg-hij', $session->meet_link);

        Notification::assertSentTo($teacher, MakeupClassScheduledNotification::class);
        Notification::assertSentTo($student, MakeupClassScheduledNotification::class);
    }

    public function test_security_api_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.role', Role::Admin->value)
            ->assertJsonPath('guards.role_isolated', true);
    }

    public function test_forgot_password_page_is_available(): void
    {
        $this->get('/forgot-password')->assertOk();
    }
}
