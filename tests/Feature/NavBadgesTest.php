<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NavBadgesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_pending_applicant_and_open_support_badges(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();

        User::factory()->teacher()->create([
            'name' => 'Pending Teacher',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);
        User::factory()->student()->create([
            'name' => 'Pending Student',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);
        User::factory()->teacher()->create([
            'registration_status' => RegistrationStatus::Approved,
        ]);

        SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'open',
        ]);
        SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('navBadges.support', 1)
                ->where('navBadges.teacher_applicants', 1)
                ->where('navBadges.student_applicants', 1));
    }

    public function test_teacher_sees_only_own_open_support_badge_and_zero_applicant_badges(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();

        User::factory()->teacher()->create([
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);
        User::factory()->student()->create([
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);

        SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'open',
        ]);
        SupportTicket::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'status' => 'open',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('navBadges.support', 1)
                ->where('navBadges.teacher_applicants', 0)
                ->where('navBadges.student_applicants', 0));
    }

    public function test_admin_opening_support_ticket_clears_open_badge(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $ticket = SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.support', 1));

        $this->actingAs($admin)
            ->get('/support/'.$ticket->id)
            ->assertOk();

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'in_progress',
            'assigned_admin_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.support', 0));
    }

    public function test_rejecting_teacher_applicant_reduces_badge(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'name' => 'Rejectable Teacher',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
            'role' => Role::Teacher,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.teacher_applicants', 1));

        $this->actingAs($admin)
            ->post('/admin/teacher-applications/'.$applicant->id.'/reject', [
                'registration_notes' => 'Not a fit for current openings this term.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.teacher_applicants', 0));
    }

    public function test_rejecting_student_applicant_reduces_badge(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->student()->create([
            'name' => 'Rejectable Student',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.student_applicants', 1));

        $this->actingAs($admin)
            ->post('/admin/student-applications/'.$applicant->id.'/reject', [
                'registration_notes' => 'Unable to place this student right now.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navBadges.student_applicants', 0));
    }
}
