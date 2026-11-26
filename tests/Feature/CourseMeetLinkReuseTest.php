<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Services\GoogleMeetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CourseMeetLinkReuseTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_makeup_can_paste_meet_link_and_lock_it_on_course(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        $admin = User::factory()->admin()->create();
        [$teacher, $course] = $this->teacherWithCourse();
        $starts = now()->addDay()->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Week 1',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHour()->format('Y-m-d\TH:i'),
                'session_kind' => 'proper',
                'meet_link' => 'https://meet.google.com/abc-defg-hij',
                'reuse_meet_link' => '1',
            ])
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'title' => 'Week 1',
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
            'meet_is_demo' => false,
        ]);

        $course->refresh();
        $this->assertTrue($course->reuse_meet_link);
        $this->assertSame('https://meet.google.com/abc-defg-hij', $course->default_meet_link);
    }

    public function test_second_session_inherits_locked_course_meet_link(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        $admin = User::factory()->admin()->create();
        [, $course] = $this->teacherWithCourse();
        $course->forceFill([
            'default_meet_link' => 'https://meet.google.com/locked-room',
            'reuse_meet_link' => true,
        ])->save();

        $starts = now()->addDays(2)->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Week 2',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHour()->format('Y-m-d\TH:i'),
                'session_kind' => 'proper',
                'reuse_meet_link' => '1',
            ])
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'title' => 'Week 2',
            'meet_link' => 'https://meet.google.com/locked-room',
            'meet_is_demo' => false,
        ]);
    }

    public function test_admin_create_uses_google_service_when_configured_and_link_blank(): void
    {
        $mock = Mockery::mock(GoogleMeetService::class);
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('createMeeting')->once()->andReturn([
            'meet_link' => 'https://meet.google.com/api-room',
            'meet_code' => 'api-room',
            'google_event_id' => 'evt-1',
            'meet_is_demo' => false,
        ]);
        $this->app->instance(GoogleMeetService::class, $mock);

        $admin = User::factory()->admin()->create();
        [, $course] = $this->teacherWithCourse();
        $starts = now()->addDay()->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'API Meet',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHour()->format('Y-m-d\TH:i'),
                'session_kind' => 'proper',
            ])
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'title' => 'API Meet',
            'meet_link' => 'https://meet.google.com/api-room',
            'google_event_id' => 'evt-1',
            'meet_is_demo' => false,
        ]);
    }

    public function test_teacher_cannot_create_or_lock_meet_via_store(): void
    {
        [$teacher, $course] = $this->teacherWithCourse();
        $starts = now()->addDay()->seconds(0);

        $this->actingAs($teacher)
            ->post('/teacher/sessions', [
                'course_id' => $course->id,
                'title' => 'Week 1',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHour()->format('Y-m-d\TH:i'),
                'session_kind' => 'proper',
                'meet_link' => 'https://meet.google.com/abc-defg-hij',
                'reuse_meet_link' => '1',
            ])
            ->assertStatus(405);

        $this->assertDatabaseMissing('class_sessions', [
            'course_id' => $course->id,
            'title' => 'Week 1',
        ]);
    }

    /**
     * @return array{0: User, 1: Course}
     */
    private function teacherWithCourse(): array
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        return [$teacher, $course];
    }
}
