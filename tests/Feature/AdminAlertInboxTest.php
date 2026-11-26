<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Models\User;
use App\Notifications\MakeupClassRequestedNotification;
use App\Notifications\StudentApplicationReceivedNotification;
use App\Notifications\TeacherApplicationReceivedNotification;
use App\Services\AdminAlertNotifier;
use App\Services\EmailNotificationSettings;
use App\Services\RegistrationFormService;
use Database\Seeders\RegistrationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAlertInboxTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{programme: RegistrationProgramme, level: RegistrationLevel, subjects: list<string>, tuition: list<string>}
     */
    protected function seededStudentBase(): array
    {
        $this->seed(RegistrationCatalogSeeder::class);
        app(RegistrationFormService::class)->ensureDefaults();

        $programme = RegistrationProgramme::query()->where('name', 'Cambridge O Level')->firstOrFail();
        $level = RegistrationLevel::query()
            ->where('programme_id', $programme->id)
            ->where('name', 'Grade 9')
            ->firstOrFail();
        $subjects = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(2)
            ->pluck('value')
            ->all();
        $tuition = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_TUITION_SUPPORT))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(1)
            ->pluck('value')
            ->all();

        return compact('programme', 'level', 'subjects', 'tuition');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validTeacherPayload(array $overrides = []): array
    {
        $this->seed(RegistrationCatalogSeeder::class);
        app(RegistrationFormService::class)->ensureDefaults();

        $math = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('value', 'mathematics')
            ->firstOrFail();
        $bachelors = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_QUALIFICATIONS))
            ->where('value', 'bachelors-degree')
            ->firstOrFail();
        $experience = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_EXPERIENCE))
            ->where('value', '3-5-years')
            ->firstOrFail();
        $igcse = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE))
            ->where('value', 'cambridge-igcse')
            ->firstOrFail();
        $secondary = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_TEACHING_LEVELS))
            ->where('value', 'secondary')
            ->firstOrFail();

        return array_merge([
            'name' => 'Alert Tutor',
            'phone' => '+923001234567',
            'email' => 'alert.tutor@example.com',
            'city' => 'Lahore',
            'country' => 'Pakistan',
            'degree_title' => 'BSc Mathematics',
            'cv' => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            'profile_photo' => UploadedFile::fake()->create('photo.jpg', 80, 'image/jpeg'),
            'subjects' => [$math->value],
            'qualifications' => $bachelors->value,
            'curriculum_expertise' => [$igcse->value],
            'teaching_levels' => [$secondary->value],
            'experience' => $experience->value,
            'availability' => [
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ],
            'agree_teacher_agreement' => '1',
            'agree_no_private_solicitation' => '1',
            'agree_info_accurate' => '1',
        ], $overrides);
    }

    public function test_email_settings_page_exposes_and_saves_admin_alert_inbox(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'mohsin.zaki@nmftutors.com',
        ]);

        $this->actingAs($admin)
            ->get('/admin/email-notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/EmailNotifications', false)
                ->where('admin_alert_email', AdminAlertNotifier::DEFAULT_ALERT_EMAIL));

        $this->actingAs($admin)
            ->post('/admin/email-notifications', [
                'toggles' => app(EmailNotificationSettings::class)->all(),
                'admin_alert_email' => 'nmftutors@gmail.com',
            ])
            ->assertRedirect(route('admin.email-notifications.edit'));

        $this->assertSame('nmftutors@gmail.com', app(AdminAlertNotifier::class)->alertEmail());
        $this->assertSame('mohsin.zaki@nmftutors.com', $admin->fresh()->email);
    }

    public function test_teacher_application_mails_shared_inbox_once_and_alerts_each_admin(): void
    {
        Notification::fake();
        Storage::fake('public');

        app(AdminAlertNotifier::class)->updateAlertEmail('nmftutors@gmail.com');

        $adminA = User::factory()->admin()->create(['email' => 'mohsin.zaki@nmftutors.com']);
        $adminB = User::factory()->admin()->create(['email' => 'muhammad.faizan@nmftutors.com']);

        $this->post('/register/teacher', $this->validTeacherPayload())
            ->assertRedirect('/login');

        Notification::assertSentTo(
            $adminA,
            TeacherApplicationReceivedNotification::class,
            fn ($notification, $channels) => $channels === ['database'],
        );
        Notification::assertSentTo(
            $adminB,
            TeacherApplicationReceivedNotification::class,
            fn ($notification, $channels) => $channels === ['database'],
        );
        Notification::assertSentOnDemandTimes(TeacherApplicationReceivedNotification::class, 1);
        Notification::assertSentOnDemand(
            TeacherApplicationReceivedNotification::class,
            function (TeacherApplicationReceivedNotification $notification, array $channels, object $notifiable): bool {
                return $channels === ['mail']
                    && ($notifiable->routes['mail'] ?? null) === ['nmftutors@gmail.com' => 'Admin'];
            },
        );
    }

    public function test_student_application_mails_shared_inbox_not_admin_login_emails(): void
    {
        Notification::fake();

        app(AdminAlertNotifier::class)->updateAlertEmail('nmftutors@gmail.com');

        $admin = User::factory()->admin()->create(['email' => 'mohsin.zaki@nmftutors.com']);
        $base = $this->seededStudentBase();

        $this->post('/register/student', [
            'name' => 'Alert Student',
            'email' => 'alert.student@example.com',
            'age' => 14,
            'school_name' => 'Test School',
            'country' => 'Pakistan',
            'city' => 'Karachi',
            'parent_name' => 'Parent',
            'parent_whatsapp' => '+923009999999',
            'programme_id' => $base['programme']->id,
            'level_id' => $base['level']->id,
            'subjects' => $base['subjects'],
            'tuition_support_types' => $base['tuition'],
            'preferred_availability' => [
                ['day' => 'mon', 'start' => '16:00', 'end' => '18:00'],
            ],
            'timezone' => 'Asia/Karachi',
        ])->assertRedirect('/login');

        Notification::assertSentTo(
            $admin,
            StudentApplicationReceivedNotification::class,
            fn ($notification, $channels) => $channels === ['database'],
        );
        Notification::assertSentOnDemandTimes(StudentApplicationReceivedNotification::class, 1);
        Notification::assertSentOnDemand(
            StudentApplicationReceivedNotification::class,
            function ($notification, array $channels, object $notifiable): bool {
                return ($notifiable->routes['mail'] ?? null) === ['nmftutors@gmail.com' => 'Admin']
                    && $channels === ['mail'];
            },
        );
    }

    public function test_makeup_request_emails_shared_inbox_and_teacher(): void
    {
        Notification::fake();

        app(AdminAlertNotifier::class)->updateAlertEmail('nmftutors@gmail.com');

        $admin = User::factory()->admin()->create(['email' => 'mohsin.zaki@nmftutors.com']);
        $teacher = User::factory()->teacher()->create(['email' => 'teacher@example.com']);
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
            fn ($notification, $channels) => $channels === ['database'],
        );
        Notification::assertSentTo($teacher, MakeupClassRequestedNotification::class);
        Notification::assertSentOnDemandTimes(MakeupClassRequestedNotification::class, 1);
        Notification::assertSentOnDemand(
            MakeupClassRequestedNotification::class,
            function ($notification, array $channels, object $notifiable): bool {
                return ($notifiable->routes['mail'] ?? null) === ['nmftutors@gmail.com' => 'Admin'];
            },
        );
    }
}
