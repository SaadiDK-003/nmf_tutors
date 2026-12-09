<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\ClassReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExpoPushNotificationListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_notification_sends_expo_push_when_student_has_token(): void
    {
        Http::fake([
            'exp.host/*' => Http::response([
                'data' => [
                    ['status' => 'ok'],
                ],
            ]),
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Push Course',
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Morning Class',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/push-test',
            'meet_is_demo' => true,
        ]);

        DeviceToken::factory()->create([
            'user_id' => $student->id,
            'token' => 'ExponentPushToken[listener-test]',
            'platform' => 'android',
        ]);

        $student->notify(new ClassReminderNotification($session, '1h'));

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'exp.host/--/api/v2/push/send')) {
                return false;
            }

            $payload = $request->data();
            $message = $payload[0] ?? $payload;

            return ($message['to'] ?? null) === 'ExponentPushToken[listener-test]'
                && ($message['title'] ?? null) === 'Class in 1 hour'
                && str_contains((string) ($message['body'] ?? ''), 'Morning Class')
                && ($message['data']['url'] ?? null) === '/(tabs)/notifications';
        });
    }

    public function test_database_notification_skips_expo_when_student_has_no_token(): void
    {
        Http::fake();

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Silent Course',
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Quiet Class',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/quiet',
            'meet_is_demo' => true,
        ]);

        $student->notify(new ClassReminderNotification($session, '1h'));

        Http::assertNothingSent();
    }
}
