<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseMeetLinkRotator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MeetLinkRotationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.refresh_token' => 'test-refresh',
            'services.google.access_token' => null,
        ]);
    }

    public function test_rotates_course_link_after_class_ends_and_updates_upcoming_sessions(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'oauth2.googleapis.com/token')) {
                return Http::response(['access_token' => 'ya29.test'], 200);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), 'spaces/old-meet-lnk')) {
                return Http::response([
                    'name' => 'spaces/oldSpace',
                    'meetingCode' => 'old-meet-lnk',
                    'config' => ['accessType' => 'OPEN'],
                ], 200);
            }

            if ($request->method() === 'PATCH' && str_contains($request->url(), 'spaces/oldSpace')) {
                return Http::response([
                    'name' => 'spaces/oldSpace',
                    'config' => ['accessType' => 'RESTRICTED'],
                ], 200);
            }

            if ($request->method() === 'POST' && $request->url() === 'https://meet.googleapis.com/v2/spaces') {
                return Http::response([
                    'name' => 'spaces/newSpace',
                    'meetingUri' => 'https://meet.google.com/new-meet-lnk',
                    'meetingCode' => 'new-meet-lnk',
                    'config' => ['accessType' => 'OPEN'],
                ], 200);
            }

            return Http::response(['error' => 'unexpected '.$request->method().' '.$request->url()], 500);
        });

        [$course, $ended, $upcoming] = $this->courseWithEndedAndUpcoming(
            oldLink: 'https://meet.google.com/old-meet-lnk',
        );

        $result = app(CourseMeetLinkRotator::class)->rotateEndedSessions();

        $this->assertSame(1, $result['rotated']);
        $this->assertSame(0, $result['failed']);

        $course->refresh();
        $ended->refresh();
        $upcoming->refresh();

        $this->assertSame('https://meet.google.com/new-meet-lnk', $course->default_meet_link);
        $this->assertTrue($course->reuse_meet_link);
        $this->assertSame('https://meet.google.com/old-meet-lnk', $ended->meet_link);
        $this->assertSame('https://meet.google.com/new-meet-lnk', $upcoming->meet_link);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && data_get($request->data(), 'config.accessType') === 'RESTRICTED');

        $this->artisan('meet:rotate-after-class')->assertSuccessful();
    }

    public function test_skips_rotation_while_another_session_is_live(): void
    {
        Http::fake();

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Live Overlap Course',
            'teacher_id' => $teacher->id,
            'default_meet_link' => 'https://meet.google.com/liv-eovr-lap',
            'reuse_meet_link' => true,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Just ended',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subMinutes(5),
            'meet_link' => 'https://meet.google.com/liv-eovr-lap',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Still live',
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'meet_link' => 'https://meet.google.com/liv-eovr-lap',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $result = app(CourseMeetLinkRotator::class)->rotateEndedSessions();

        $this->assertSame(0, $result['rotated']);
        $this->assertGreaterThan(0, $result['skipped']);
        $this->assertSame('https://meet.google.com/liv-eovr-lap', $course->fresh()->default_meet_link);
        Http::assertNothingSent();
    }

    public function test_skips_when_course_link_already_rotated(): void
    {
        Http::fake();

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Already Rotated',
            'teacher_id' => $teacher->id,
            'default_meet_link' => 'https://meet.google.com/new-alrd-rot',
            'reuse_meet_link' => true,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Ended with old link',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/old-alrd-rot',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $result = app(CourseMeetLinkRotator::class)->rotateEndedSessions();

        $this->assertSame(0, $result['rotated']);
        $this->assertSame('https://meet.google.com/new-alrd-rot', $course->fresh()->default_meet_link);
        Http::assertNothingSent();
    }

    /**
     * @return array{0: Course, 1: ClassSession, 2: ClassSession}
     */
    private function courseWithEndedAndUpcoming(string $oldLink): array
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Rotate Demo Course',
            'teacher_id' => $teacher->id,
            'default_meet_link' => $oldLink,
            'reuse_meet_link' => true,
        ]);

        $ended = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Ended class',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subMinutes(10),
            'meet_link' => $oldLink,
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $upcoming = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Next class',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => $oldLink,
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        return [$course, $ended, $upcoming];
    }
}
