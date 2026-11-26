<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\MakeupRequest;
use App\Models\User;
use App\Notifications\ClassReminderNotification;
use App\Notifications\MakeupClassRequestedNotification;
use App\Notifications\MakeupClassScheduledNotification;
use App\Notifications\StudentApplicationReceivedNotification;
use App\Services\EmailNotificationSettings;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailNotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_email_notification_toggles(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/email-notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/EmailNotifications', false)
                ->where('toggles', function ($toggles): bool {
                    $values = collect($toggles);

                    return $values->get('student.class_scheduled') === false
                        && $values->get('student.makeup_scheduled') === true
                        && $values->get('student.assignment_published') === true
                        && $values->get('reminder.mail.teacher.24h') === false
                        && $values->get('reminder.mail.teacher.10m') === true
                        && $values->get('reminder.mail.student.1h') === true;
                })
                ->has('catalog')
                ->has('locked')
                ->has('admin_alert_email'));

        $this->actingAs($admin)
            ->post('/admin/email-notifications', [
                'toggles' => [
                    'student.class_scheduled' => true,
                    'student.makeup_scheduled' => false,
                    'reminder.mail.teacher.24h' => true,
                    'reminder.mail.student.10m' => false,
                ],
                'admin_alert_email' => 'nmftutors@gmail.com',
            ])
            ->assertRedirect(route('admin.email-notifications.edit'));

        $settings = app(EmailNotificationSettings::class);
        $settings->clearCache();

        $this->assertTrue($settings->enabled('student.class_scheduled'));
        $this->assertFalse($settings->enabled('student.makeup_scheduled'));
        $this->assertTrue($settings->enabled('reminder.mail.teacher.24h'));
        $this->assertFalse($settings->enabled('reminder.mail.student.10m'));
        $this->assertTrue($settings->enabled('admin.makeup_requested'));
        $this->assertTrue($settings->enabled('teacher.assignment_submitted'));
    }

    public function test_non_admin_cannot_manage_email_notification_settings(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/email-notifications')
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post('/admin/email-notifications', [
                'toggles' => [
                    'student.class_scheduled' => true,
                ],
                'admin_alert_email' => 'nmftutors@gmail.com',
            ])
            ->assertForbidden();
    }

    public function test_makeup_scheduled_mail_respects_student_and_teacher_toggles(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'teacher.makeup_scheduled' => true,
            'student.makeup_scheduled' => false,
        ]);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Foundations',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $this->actingAs($admin)->post('/admin/sessions', [
            'course_id' => $course->id,
            'title' => 'Live class',
            'notes' => null,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
            'session_kind' => 'proper',
        ])->assertRedirect('/admin/sessions');

        Notification::assertSentTo(
            $teacher,
            MakeupClassScheduledNotification::class,
            fn (MakeupClassScheduledNotification $notification) => in_array('mail', $notification->via($teacher), true)
                && in_array('database', $notification->via($teacher), true),
        );

        Notification::assertSentTo(
            $student,
            MakeupClassScheduledNotification::class,
            fn (MakeupClassScheduledNotification $notification) => ! in_array('mail', $notification->via($student), true)
                && in_array('database', $notification->via($student), true),
        );
    }

    public function test_reminder_mail_respects_role_and_window_toggles_while_in_app_always_sends(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'reminder.mail.teacher.24h' => false,
            'reminder.mail.student.24h' => false,
            'reminder.mail.teacher.1h' => true,
            'reminder.mail.student.1h' => false,
            'reminder.mail.teacher.10m' => true,
            'reminder.mail.student.10m' => true,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Nazra',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $soon = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Ten minute class',
            'starts_at' => now()->addMinutes(10),
            'ends_at' => now()->addMinutes(70),
            'meet_link' => 'https://meet.google.com/demo-room',
            'status' => 'scheduled',
            'reminder_24h_sent_at' => null,
            'reminder_1h_sent_at' => null,
            'reminder_10m_sent_at' => null,
        ]);

        $inOneHour = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'One hour class',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/demo-room-1h',
            'status' => 'scheduled',
            'reminder_24h_sent_at' => null,
            'reminder_1h_sent_at' => null,
            'reminder_10m_sent_at' => null,
        ]);

        $tomorrow = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Tomorrow class',
            'starts_at' => now()->addHours(24),
            'ends_at' => now()->addHours(25),
            'meet_link' => 'https://meet.google.com/demo-room-2',
            'status' => 'scheduled',
            'reminder_24h_sent_at' => null,
            'reminder_1h_sent_at' => null,
            'reminder_10m_sent_at' => null,
        ]);

        $this->artisan('classes:send-reminders')->assertSuccessful();

        Notification::assertSentTo(
            $teacher,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '1h'
                && $notification->session->is($inOneHour)
                && in_array('mail', $notification->via($teacher), true)
                && in_array('database', $notification->via($teacher), true),
        );

        Notification::assertSentTo(
            $student,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '1h'
                && $notification->session->is($inOneHour)
                && ! in_array('mail', $notification->via($student), true)
                && in_array('database', $notification->via($student), true),
        );

        Notification::assertSentTo(
            $student,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '24h'
                && $notification->session->is($tomorrow)
                && ! in_array('mail', $notification->via($student), true)
                && in_array('database', $notification->via($student), true),
        );

        Notification::assertSentTo(
            $teacher,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '10m'
                && $notification->session->is($soon),
        );

        $this->assertNotNull($soon->fresh()->reminder_10m_sent_at);
        $this->assertNotNull($inOneHour->fresh()->reminder_1h_sent_at);
        $this->assertNotNull($tomorrow->fresh()->reminder_24h_sent_at);
    }

    public function test_legacy_reminder_keys_map_to_role_window_email_toggles(): void
    {
        $settingsRow = app(PlatformSettingsService::class)->current();
        $settingsRow->forceFill([
            'email_notifications' => [
                'reminder.window.24h' => true,
                'reminder.window.1h' => true,
                'reminder.window.10m' => false,
                'reminder.mail.teacher' => true,
                'reminder.mail.student' => false,
            ],
        ])->save();

        $settings = app(EmailNotificationSettings::class);
        $settings->clearCache();

        $this->assertTrue($settings->enabled('reminder.mail.teacher.24h'));
        $this->assertTrue($settings->enabled('reminder.mail.teacher.1h'));
        $this->assertFalse($settings->enabled('reminder.mail.teacher.10m'));
        $this->assertFalse($settings->enabled('reminder.mail.student.24h'));
        $this->assertFalse($settings->enabled('reminder.mail.student.1h'));
        $this->assertFalse($settings->enabled('reminder.mail.student.10m'));
    }

    public function test_makeup_admin_mail_respects_toggle(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'admin.makeup_requested' => false,
        ]);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Math',
            'starts_at' => now()->subDays(2)->setTime(16, 0),
            'ends_at' => now()->subDays(2)->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/past',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($student)
            ->from('/student/schedule')
            ->post(route('student.sessions.makeup-request', $session))
            ->assertRedirect('/student/schedule');

        Notification::assertSentTo(
            $admin,
            MakeupClassRequestedNotification::class,
            fn (MakeupClassRequestedNotification $notification) => ! in_array('mail', $notification->via($admin), true)
                && in_array('database', $notification->via($admin), true),
        );

        $this->assertDatabaseHas('makeup_requests', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => MakeupRequest::STATUS_PENDING,
        ]);
    }

    public function test_student_application_admin_mail_respects_toggle(): void
    {
        app(EmailNotificationSettings::class)->update([
            'admin.student_application_received' => false,
        ]);

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->student()->create();

        $notification = new StudentApplicationReceivedNotification($applicant);

        $this->assertSame(['database'], $notification->via($admin));
        $this->assertFalse(app(EmailNotificationSettings::class)->mailAllowed('admin.student_application_received'));
    }
}
