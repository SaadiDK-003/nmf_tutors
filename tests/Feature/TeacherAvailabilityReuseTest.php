<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherAvailabilityReuseTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_update_own_availability(): void
    {
        $teacher = User::factory()->teacher()->create([
            'availability' => null,
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->put('/teacher/availability', [
                'availability' => [
                    ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
                    ['day' => 'wed', 'start' => '16:00', 'end' => '19:00'],
                ],
            ])
            ->assertRedirect('/teacher/availability');

        $teacher->refresh();

        $this->assertSame(
            [
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
                ['day' => 'wed', 'start' => '16:00', 'end' => '19:00'],
            ],
            $teacher->availabilitySlots(),
        );
    }

    public function test_admin_can_update_teacher_availability_on_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'availability' => null,
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put('/admin/users/'.$teacher->id, [
                'name' => $teacher->name,
                'email' => $teacher->email,
                'role' => 'teacher',
                'is_active' => '1',
                'availability' => [
                    ['day' => 'fri', 'start' => '09:00', 'end' => '12:00'],
                ],
            ])
            ->assertRedirect('/admin/users');

        $teacher->refresh();

        $this->assertSame('Fri 9:00 AM–12:00 PM', $teacher->availabilityLabel());
    }

    public function test_teacher_availability_label_formats_structured_weekend_slots(): void
    {
        $tutor = User::factory()->teacher()->create([
            'subjects' => 'Tajweed',
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
            'availability' => json_encode([
                ['day' => 'sat', 'start' => '14:00', 'end' => '16:00'],
                ['day' => 'sun', 'start' => '14:00', 'end' => '16:00'],
            ]),
        ]);

        $this->assertSame('Sat & Sun 2:00–4:00 PM', $tutor->availabilityLabel());
    }

    public function test_scheduling_outside_availability_succeeds_without_warning(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'name' => 'Amina Teacher',
            'availability' => json_encode([
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ]),
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $course = Course::query()->create([
            'title' => 'Foundations',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $day = now()->next('tuesday')->setTime(10, 0)->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Outside window',
                'notes' => null,
                'starts_at' => $day->format('Y-m-d H:i:s'),
                'ends_at' => $day->copy()->addHour()->format('Y-m-d H:i:s'),
                'meet_link' => 'https://meet.google.com/outside-avail',
                'session_kind' => 'proper',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $this->assertDatabaseHas('class_sessions', [
            'title' => 'Outside window',
            'course_id' => $course->id,
        ]);
    }

    public function test_admin_scheduling_never_flashes_availability_warning(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'availability' => json_encode([
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ]),
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
        ]);

        $course = Course::query()->create([
            'title' => 'Foundations',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $day = now()->next('monday')->setTime(16, 30)->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Inside window',
                'notes' => null,
                'starts_at' => $day->format('Y-m-d H:i:s'),
                'ends_at' => $day->copy()->addHour()->format('Y-m-d H:i:s'),
                'meet_link' => 'https://meet.google.com/inside-avail',
                'session_kind' => 'proper',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');
    }
}
