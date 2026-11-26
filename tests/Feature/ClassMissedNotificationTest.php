<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassMissedNotification;
use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClassMissedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_student_absent_sends_missed_notification_with_mail_when_enabled(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'student.missed_class' => true,
        ]);

        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", [
                'attendances' => [
                    ['student_id' => $present->id, 'status' => 'present'],
                    ['student_id' => $absent->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $absent,
            ClassMissedNotification::class,
            fn (ClassMissedNotification $notification) => in_array('mail', $notification->via($absent), true)
                && in_array('database', $notification->via($absent), true),
        );

        Notification::assertNotSentTo($present, ClassMissedNotification::class);
    }

    public function test_missed_class_mail_respects_toggle_off_but_still_stores_database_alert(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'student.missed_class' => false,
        ]);

        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", [
                'attendances' => [
                    ['student_id' => $present->id, 'status' => 'present'],
                    ['student_id' => $absent->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $absent,
            ClassMissedNotification::class,
            fn (ClassMissedNotification $notification) => ! in_array('mail', $notification->via($absent), true)
                && in_array('database', $notification->via($absent), true),
        );
    }

    public function test_re_saving_absent_does_not_send_another_missed_notification(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'student.missed_class' => true,
        ]);

        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $payload = [
            'attendances' => [
                ['student_id' => $present->id, 'status' => 'present'],
                ['student_id' => $absent->id, 'status' => 'absent'],
            ],
        ];

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", $payload)
            ->assertRedirect();

        Notification::assertSentToTimes($absent, ClassMissedNotification::class, 1);

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", $payload)
            ->assertRedirect();

        Notification::assertSentToTimes($absent, ClassMissedNotification::class, 1);
    }

    public function test_changing_present_to_absent_sends_missed_notification(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'student.missed_class' => true,
        ]);

        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", [
                'attendances' => [
                    ['student_id' => $present->id, 'status' => 'present'],
                    ['student_id' => $absent->id, 'status' => 'present'],
                ],
            ])
            ->assertRedirect();

        Notification::assertNotSentTo($absent, ClassMissedNotification::class);

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance", [
                'attendances' => [
                    ['student_id' => $present->id, 'status' => 'present'],
                    ['student_id' => $absent->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect();

        Notification::assertSentToTimes($absent, ClassMissedNotification::class, 1);
    }

    /**
     * @return array{0: User, 1: User, 2: User, 3: ClassSession}
     */
    private function teacherWithEndedClass(): array
    {
        $teacher = User::factory()->teacher()->create();
        $present = User::factory()->student()->create(['name' => 'Omar Student']);
        $absent = User::factory()->student()->create(['name' => 'Saad Student']);
        $course = Course::query()->create([
            'title' => 'HTML Basics',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$present->id, $absent->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'HTML Basics',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        return [$teacher, $present, $absent, $session];
    }
}
