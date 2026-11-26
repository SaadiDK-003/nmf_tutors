<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TutorShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tutor_listing_and_profile_redirect_to_home(): void
    {
        $visible = User::factory()->teacher()->create([
            'name' => 'Visible Tutor',
            'subjects' => 'Qur’an, Arabic',
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $this->get('/tutors')->assertRedirect('/');
        $this->get('/tutors/'.$visible->id)->assertRedirect('/');
    }

    public function test_enrollment_request_is_stored_for_admin(): void
    {
        $tutor = User::factory()->teacher()->create([
            'subjects' => 'Tajweed',
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $this->post('/tutors/enroll', [
            'teacher_id' => $tutor->id,
            'student_name' => 'Sara Student',
            'contact_name' => 'Parent',
            'email' => 'parent@example.com',
            'preferred_subject' => 'Tajweed',
            'message' => 'Looking for twice weekly classes.',
        ])->assertRedirect('/tutors/'.$tutor->id);

        $this->assertDatabaseHas('enrollment_requests', [
            'teacher_id' => $tutor->id,
            'email' => 'parent@example.com',
            'status' => 'new',
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/enrollment-requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/EnrollmentRequests', false)
                ->has('requests', 1));
    }
}
