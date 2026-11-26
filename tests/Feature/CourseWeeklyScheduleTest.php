<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use App\Models\User;
use App\Notifications\CourseScheduleSetNotification;
use App\Services\EmailNotificationSettings;
use App\Services\GoogleMeetService;
use App\Support\CourseWeeklyScheduleRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class CourseWeeklyScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_weekly_schedule_and_materialize_sessions(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Mathematics',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon', 'tue', 'wed'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => '2026-11-09',
                'effective_until' => null,
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/fixed-room',
            ]))
            ->assertRedirect(route('admin.courses.index'));

        $course->refresh();
        $this->assertTrue($course->reuse_meet_link);
        $this->assertSame('https://meet.google.com/fixed-room', $course->default_meet_link);
        $this->assertNotNull($course->weeklySchedule);
        $this->assertTrue($course->weeklySchedule->is_active);

        $sessions = ClassSession::query()
            ->where('course_id', $course->id)
            ->where('source', 'schedule')
            ->orderBy('starts_at')
            ->get();

        $this->assertGreaterThanOrEqual(3, $sessions->count());
        $this->assertTrue($sessions->every(fn (ClassSession $s) => $s->meet_link === 'https://meet.google.com/fixed-room'));
        $this->assertTrue($sessions->contains(fn (ClassSession $s) => $s->occurrence_date?->toDateString() === '2026-11-09'));
        $this->assertTrue($sessions->contains(fn (ClassSession $s) => $s->occurrence_date?->toDateString() === '2026-11-10'));
        $this->assertTrue($sessions->contains(fn (ClassSession $s) => $s->occurrence_date?->toDateString() === '2026-11-11'));

        Notification::assertSentTo($teacher, CourseScheduleSetNotification::class);
        Notification::assertSentTo($student, CourseScheduleSetNotification::class);

        Carbon::setTestNow();
    }

    public function test_admin_can_set_different_times_per_weekday(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Mathematics',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['tue', 'thu'],
                'time_slots' => [
                    ['day' => 'tue', 'start' => '16:00', 'end' => '17:00'],
                    ['day' => 'thu', 'start' => '19:00', 'end' => '20:00'],
                ],
                'effective_from' => '2026-11-09',
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/fixed-room',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors();

        $schedule = $course->fresh()->weeklySchedule;
        $this->assertNotNull($schedule);
        $this->assertSame(
            [
                ['day' => 'tue', 'start' => '16:00', 'end' => '17:00'],
                ['day' => 'thu', 'start' => '19:00', 'end' => '20:00'],
            ],
            $schedule->normalizedTimeSlots(),
        );

        $tuesday = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-10')
            ->firstOrFail();
        $thursday = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-12')
            ->firstOrFail();

        $this->assertSame('16:00', $tuesday->starts_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertSame('17:00', $tuesday->ends_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertSame('19:00', $thursday->starts_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertSame('20:00', $thursday->ends_at->timezone(config('app.timezone'))->format('H:i'));

        Notification::assertSentTo($teacher, CourseScheduleSetNotification::class, function (CourseScheduleSetNotification $notification) use ($teacher): bool {
            $payload = $notification->toArray($teacher);
            $body = (string) $payload['body'];

            return $payload['action_label'] === 'Open timetable'
                && $payload['action_url'] === '/teacher/sessions'
                && str_contains($body, 'Tue 16:00–17:00')
                && str_contains($body, 'Thu 19:00–20:00')
                && ! str_contains($body, 'Tue 16:00–17:00 · Thu 16:00–17:00');
        });

        Carbon::setTestNow();
    }

    public function test_admin_can_override_single_day_without_changing_other_weeks(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        [$course] = $this->courseWithSchedule($admin);

        $monday = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-09')
            ->firstOrFail();

        $nextMonday = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-16')
            ->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/sessions/{$monday->id}", [
                'title' => $monday->title,
                'notes' => 'Emergency move',
                'starts_at' => '2026-11-09T19:30',
                'ends_at' => '2026-11-09T21:30',
                'meet_link' => $course->default_meet_link,
                'status' => 'scheduled',
            ])
            ->assertRedirect();

        $monday->refresh();
        $nextMonday->refresh();

        $this->assertTrue($monday->is_time_override);
        $this->assertSame('19:30', $monday->starts_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertFalse($nextMonday->is_time_override);
        $this->assertSame('16:00', $nextMonday->starts_at->timezone(config('app.timezone'))->format('H:i'));

        Carbon::setTestNow();
    }

    public function test_pattern_change_regenerates_future_but_keeps_overrides(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        [$course] = $this->courseWithSchedule($admin);

        $monday = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-09')
            ->firstOrFail();

        $monday->forceFill([
            'starts_at' => Carbon::parse('2026-11-09 19:30:00', config('app.timezone')),
            'ends_at' => Carbon::parse('2026-11-09 21:30:00', config('app.timezone')),
            'is_time_override' => true,
        ])->save();

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", [
                'days_of_week' => ['tue', 'thu'],
                'start_time' => '17:00',
                'end_time' => '19:00',
                'effective_from' => '2026-11-09',
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/fixed-room',
            ])
            ->assertRedirect(route('admin.courses.index'));

        $monday->refresh();
        $this->assertTrue($monday->is_time_override);
        $this->assertSame('scheduled', $monday->status);
        $this->assertSame('19:30', $monday->starts_at->timezone(config('app.timezone'))->format('H:i'));

        $this->assertNull(
            ClassSession::query()
                ->where('course_id', $course->id)
                ->whereDate('occurrence_date', '2026-11-11')
                ->where('status', 'scheduled')
                ->where('is_time_override', false)
                ->first(),
        );

        $this->assertNotNull(
            ClassSession::query()
                ->where('course_id', $course->id)
                ->whereDate('occurrence_date', '2026-11-10')
                ->where('source', 'schedule')
                ->where('status', 'scheduled')
                ->first(),
        );

        $thu = ClassSession::query()
            ->where('course_id', $course->id)
            ->whereDate('occurrence_date', '2026-11-12')
            ->firstOrFail();
        $this->assertSame('17:00', $thu->starts_at->timezone(config('app.timezone'))->format('H:i'));

        Carbon::setTestNow();
    }

    public function test_deactivating_schedule_cancels_future_generated_sessions(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        [$course] = $this->courseWithSchedule($admin);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", [
                'days_of_week' => ['mon', 'tue', 'wed'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => '2026-11-09',
                'is_active' => '0',
                'meet_link' => 'https://meet.google.com/fixed-room',
            ])
            ->assertRedirect(route('admin.courses.index'));

        $this->assertFalse($course->fresh()->weeklySchedule->is_active);
        $this->assertSame(
            0,
            ClassSession::query()
                ->where('course_id', $course->id)
                ->where('source', 'schedule')
                ->where('status', 'scheduled')
                ->count(),
        );

        Carbon::setTestNow();
    }

    public function test_teacher_cannot_create_sessions(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->post('/teacher/sessions', [
                'course_id' => $course->id,
                'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDay()->addHour()->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/x',
            ])
            ->assertStatus(405);
    }

    public function test_materialize_command_extends_horizon(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        [$course] = $this->courseWithSchedule($admin);

        $before = ClassSession::query()->where('course_id', $course->id)->count();

        Carbon::setTestNow(Carbon::parse('2026-11-16 10:00:00', config('app.timezone')));
        $this->artisan('nmf:materialize-course-schedules')->assertSuccessful();

        $after = ClassSession::query()->where('course_id', $course->id)->count();
        $this->assertGreaterThanOrEqual($before, $after);

        $latest = ClassSession::query()
            ->where('course_id', $course->id)
            ->orderByDesc('starts_at')
            ->first();
        $this->assertTrue(
            $latest->starts_at->gte(Carbon::parse('2026-12-28', config('app.timezone'))),
        );

        Carbon::setTestNow();
    }

    public function test_active_schedule_requires_meet_link_outside_local_demo_envs(): void
    {
        $this->app['env'] = 'production';

        $mock = Mockery::mock(GoogleMeetService::class);
        $mock->shouldReceive('isConfigured')->andReturn(false);
        $this->app->instance(GoogleMeetService::class, $mock);

        try {
            $validator = Validator::make([
                'days_of_week' => ['mon'],
                'time_slots' => [
                    ['day' => 'mon', 'start' => '16:00', 'end' => '18:00'],
                ],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => now()->toDateString(),
                'is_active' => '1',
                'meet_link' => null,
            ], [
                'is_active' => ['nullable'],
                'meet_link' => ['nullable', 'string'],
                'time_slots' => ['nullable', 'array'],
            ]);

            CourseWeeklyScheduleRules::applyAfter($validator);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('meet_link', $validator->errors()->toArray());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_weekly_schedule_auto_creates_meet_link_when_google_configured(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $mock = Mockery::mock(GoogleMeetService::class);
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('createMeeting')->once()->andReturn([
            'meet_link' => 'https://meet.google.com/auto-fixed',
            'meet_code' => 'auto-fixed',
            'google_event_id' => 'evt-fixed',
            'meet_is_demo' => false,
        ]);
        $this->app->instance(GoogleMeetService::class, $mock);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Physics',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", [
                'days_of_week' => ['mon', 'wed', 'fri'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => '2026-11-09',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors();

        $course->refresh();
        $this->assertTrue($course->reuse_meet_link);
        $this->assertSame('https://meet.google.com/auto-fixed', $course->default_meet_link);
        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'meet_link' => 'https://meet.google.com/auto-fixed',
            'source' => 'schedule',
        ]);

        Carbon::setTestNow();
    }

    public function test_create_course_with_timetable_and_auto_meet(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $mock = Mockery::mock(GoogleMeetService::class);
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('createMeeting')->once()->andReturn([
            'meet_link' => 'https://meet.google.com/create-auto',
            'meet_code' => 'create-auto',
            'google_event_id' => 'evt-create',
            'meet_is_demo' => false,
        ]);
        $this->app->instance(GoogleMeetService::class, $mock);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'Mathematics',
                'teacher_id' => $teacher->id,
                'student_ids' => [$student->id],
                'days_of_week' => ['mon', 'tue', 'wed'],
                'meet_link' => null,
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $course = Course::query()->where('title', 'Mathematics')->firstOrFail();
        $this->assertSame('https://meet.google.com/create-auto', $course->default_meet_link);
        $this->assertNotNull($course->weeklySchedule);
        $this->assertTrue($course->weeklySchedule->is_active);
        $this->assertGreaterThan(0, ClassSession::query()->where('course_id', $course->id)->count());

        Carbon::setTestNow();
    }

    public function test_schedule_save_succeeds_when_mail_fails(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        app(EmailNotificationSettings::class)->update([
            'teacher.course_schedule_set' => true,
            'student.course_schedule_set' => true,
        ]);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'English',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        Notification::shouldReceive('sendNow')
            ->twice()
            ->andReturnUsing(function ($notifiables, $notification, $channels = null) {
                if ($channels === ['database']) {
                    foreach (Collection::wrap($notifiables) as $notifiable) {
                        $notifiable->notifications()->create([
                            'id' => (string) Str::uuid(),
                            'type' => $notification::class,
                            'data' => $notification->toArray($notifiable),
                            'read_at' => null,
                        ]);
                    }

                    return null;
                }

                throw new \RuntimeException('SMTP unavailable');
            });

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->put("/admin/courses/{$course->id}/weekly-schedule", [
                'days_of_week' => ['mon', 'tue', 'wed'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => '2026-11-09',
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/atg-wvow-ycj',
            ])
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertNotNull($course->fresh()->weeklySchedule);
        $this->assertTrue(
            $teacher->fresh()->notifications->contains(
                fn ($notification) => ($notification->data['type'] ?? null) === 'course_schedule_set',
            ),
        );

        Carbon::setTestNow();
    }

    public function test_admin_can_save_overnight_weekly_slot_and_materialize_next_day_end(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Overnight Math',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'start_time' => '23:00',
                'end_time' => '00:30',
                'time_slots' => [
                    ['day' => 'mon', 'start' => '23:00', 'end' => '00:30'],
                ],
                'effective_from' => '2026-11-09',
                'effective_until' => null,
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/overnight-room',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors();

        $session = ClassSession::query()
            ->where('course_id', $course->id)
            ->where('source', 'schedule')
            ->whereDate('occurrence_date', '2026-11-09')
            ->first();

        $this->assertNotNull($session);
        $this->assertSame('2026-11-09', $session->occurrence_date?->toDateString());
        $this->assertSame('23:00', $session->starts_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertSame('2026-11-09', $session->starts_at->timezone(config('app.timezone'))->toDateString());
        $this->assertSame('00:30', $session->ends_at->timezone(config('app.timezone'))->format('H:i'));
        $this->assertSame('2026-11-10', $session->ends_at->timezone(config('app.timezone'))->toDateString());

        Carbon::setTestNow();
    }

    public function test_overnight_slot_shorter_than_minimum_duration_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Short Overnight',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.courses.index'))
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'start_time' => '23:45',
                'end_time' => '00:00',
                'time_slots' => [
                    ['day' => 'mon', 'start' => '23:45', 'end' => '00:00'],
                ],
                'effective_from' => now()->toDateString(),
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/short-overnight',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasErrors('time_slots.0.end');
    }

    public function test_overnight_slot_longer_than_max_duration_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Long Overnight',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.courses.index'))
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'start_time' => '18:00',
                'end_time' => '17:00',
                'time_slots' => [
                    ['day' => 'mon', 'start' => '18:00', 'end' => '17:00'],
                ],
                'effective_from' => now()->toDateString(),
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/long-overnight',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasErrors('time_slots.0.end');
    }

    public function test_swapped_same_evening_times_are_rejected_as_too_long(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Swapped Evening',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.courses.index'))
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'time_slots' => [
                    ['day' => 'mon', 'start' => '18:00', 'end' => '17:00'],
                ],
                'effective_from' => now()->toDateString(),
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/swapped-evening',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasErrors('time_slots.0.end');
    }

    public function test_short_overnight_slot_within_max_duration_is_accepted(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00:00', config('app.timezone')));

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Late Night Tutoring',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'time_slots' => [
                    ['day' => 'mon', 'start' => '23:30', 'end' => '01:00'],
                ],
                'effective_from' => '2026-11-09',
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/late-night',
            ]))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHasNoErrors();

        Carbon::setTestNow();
    }

    /**
     * @return array{0: Course, 1: CourseWeeklySchedule}
     */
    private function courseWithSchedule(User $admin): array
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Mathematics',
            'teacher_id' => $teacher->id,
            'default_meet_link' => 'https://meet.google.com/fixed-room',
            'reuse_meet_link' => true,
        ]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$course->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon', 'tue', 'wed'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'effective_from' => '2026-11-09',
                'is_active' => '1',
                'meet_link' => 'https://meet.google.com/fixed-room',
            ]))
            ->assertRedirect(route('admin.courses.index'));

        return [$course->fresh(['weeklySchedule']), $course->weeklySchedule];
    }
}
