<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseMeetLinkResolver;
use App\Services\GoogleMeetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CourseLocalMeetDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_course_create_uses_demo_meet_when_google_is_not_configured(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        $this->assertFalse(app(GoogleMeetService::class)->isConfigured());
        $this->assertTrue(app(CourseMeetLinkResolver::class)->allowsLocalDemoMeet());

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'Local Demo Subject',
                'teacher_id' => $teacher->id,
                'student_ids' => [$student->id],
                'days_of_week' => ['mon', 'tue', 'wed'],
                'meet_link' => null,
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $course = Course::query()->where('title', 'Local Demo Subject')->firstOrFail();
        $this->assertNotNull($course->default_meet_link);
        $this->assertStringStartsWith('https://meet.google.com/', $course->default_meet_link);
        $this->assertTrue($course->reuse_meet_link);
        $this->assertGreaterThan(0, ClassSession::query()->where('course_id', $course->id)->count());

        Carbon::setTestNow();
    }

    public function test_local_falls_back_to_demo_when_configured_google_api_fails(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Broken Google Subject',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $google = $this->createMock(GoogleMeetService::class);
        $google->method('isConfigured')->willReturn(true);
        $google->method('createMeeting')->willThrowException(new \RuntimeException('Unable to create Google Meet room.'));
        $google->method('createDemoMeeting')->willReturn([
            'meet_link' => 'https://meet.google.com/demo-fall-back',
            'meet_code' => 'demo-fall-back',
            'google_event_id' => null,
            'meet_is_demo' => true,
        ]);

        $this->app->instance(GoogleMeetService::class, $google);

        $link = app(CourseMeetLinkResolver::class)->ensureCourseFixedLink(
            $course,
            null,
            $course->title,
            now()->addDay(),
            now()->addDay()->addHour(),
        );

        $this->assertSame('https://meet.google.com/demo-fall-back', $link);
        $course->refresh();
        $this->assertSame('https://meet.google.com/demo-fall-back', $course->default_meet_link);
        $this->assertTrue($course->reuse_meet_link);
    }

    public function test_production_like_env_blocks_demo_meet_fallback(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        $this->app['env'] = 'production';

        $this->assertFalse(app(CourseMeetLinkResolver::class)->allowsLocalDemoMeet());

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Prod Blocked Subject',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $this->expectException(ValidationException::class);

        try {
            app(CourseMeetLinkResolver::class)->ensureCourseFixedLink(
                $course,
                null,
                $course->title,
                now()->addDay(),
                now()->addDay()->addHour(),
            );
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
