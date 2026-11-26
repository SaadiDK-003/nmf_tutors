<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortalTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_complete_portal_tour(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
            'portal_tour_completed_at' => null,
        ]);

        $this->actingAs($teacher)
            ->post(route('portal-tour.complete'))
            ->assertRedirect();

        $this->assertNotNull($teacher->fresh()->portal_tour_completed_at);
    }

    public function test_student_can_complete_portal_tour(): void
    {
        $student = User::factory()->student()->create([
            'must_change_password' => false,
            'portal_tour_completed_at' => null,
        ]);

        $this->actingAs($student)
            ->post(route('portal-tour.complete'))
            ->assertRedirect();

        $this->assertNotNull($student->fresh()->portal_tour_completed_at);
    }

    public function test_admin_cannot_complete_portal_tour(): void
    {
        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('portal-tour.complete'))
            ->assertForbidden();
    }

    public function test_guest_cannot_complete_portal_tour(): void
    {
        $this->post(route('portal-tour.complete'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_shares_portal_tour_completed_flag(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
            'portal_tour_completed_at' => null,
        ]);

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.portal_tour_completed', false));

        $teacher->forceFill(['portal_tour_completed_at' => now()])->save();

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.portal_tour_completed', true));
    }

    public function test_completing_tour_twice_keeps_original_timestamp(): void
    {
        $completedAt = now()->subDay();
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
            'portal_tour_completed_at' => $completedAt,
        ]);

        $this->actingAs($teacher)
            ->post(route('portal-tour.complete'))
            ->assertRedirect();

        $this->assertSame(
            $completedAt->toDateTimeString(),
            $teacher->fresh()->portal_tour_completed_at->toDateTimeString(),
        );
    }
}
