<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Models\StudentRegistrationPreference;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Services\RegistrationFormService;
use Database\Seeders\RegistrationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{programme: RegistrationProgramme, level: RegistrationLevel, subjects: list<string>, tuition: list<string>, timezone: string}
     */
    protected function seededRegistrationPayload(): array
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

        $timezone = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_TIMEZONES))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->value('value');

        $this->assertNotEmpty($subjects);
        $this->assertNotEmpty($tuition);
        $this->assertNotEmpty($timezone);

        return compact('programme', 'level', 'subjects', 'tuition', 'timezone');
    }

    /**
     * @param  array{programme: RegistrationProgramme, level: RegistrationLevel, subjects: list<string>, tuition: list<string>, timezone: string}  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validStudentPayload(array $base, array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Student',
            'email' => 'new.student@example.com',
            'age' => 15,
            'school_name' => 'City Grammar',
            'country' => 'Pakistan',
            'city' => 'Karachi',
            'parent_name' => 'Parent Guardian',
            'parent_whatsapp' => '+923001234567',
            'student_whatsapp' => '+923009876543',
            'alternate_contact' => null,
            'programme_id' => $base['programme']->id,
            'level_id' => $base['level']->id,
            'subjects' => $base['subjects'],
            'tuition_support_types' => $base['tuition'],
            'preferred_availability' => [
                ['day' => 'mon', 'start' => '16:00', 'end' => '18:00'],
                ['day' => 'tue', 'start' => '15:00', 'end' => '17:00'],
            ],
            'timezone' => 'Asia/Karachi',
            'additional_requirements' => 'Needs exam prep focus',
        ], $overrides);
    }

    public function test_guest_can_view_and_submit_student_registration_with_personal_email(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->get('/register/student')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/RegisterStudent', false)
                ->has('fields')
                ->has('catalogs.taxonomy')
                ->has('catalogs.subjects')
                ->has('catalogs.tuition_support_types')
                ->has('catalogs.timezones'));

        $sampleLabel = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('is_active', true)
            ->value('label');
        $this->assertIsString($sampleLabel);
        $this->assertDoesNotMatchRegularExpression('/\(\d{4}\)/', $sampleLabel);

        $this->post('/register/student', $this->validStudentPayload($base))
            ->assertRedirect('/login')
            ->assertSessionHas('application_received', fn (array $flash) => $flash['role'] === 'student'
                && $flash['title'] === 'Thank you — we received your student registration'
                && count($flash['steps'] ?? []) === 3);

        $user = User::query()->where('name', 'New Student')->firstOrFail();

        $this->assertSame(Role::Student, $user->role);
        $this->assertSame(RegistrationStatus::Pending, $user->registration_status);
        $this->assertFalse($user->is_active);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('new.student@example.com', $user->email);
        $this->assertSame('new.student@example.com', $user->notification_email);
        $this->assertSame(15, $user->age);
        $this->assertSame('Parent Guardian', $user->parent_name);
        $this->assertSame('+923001234567', $user->parent_whatsapp);
        $this->assertSame(['mon', 'tue'], $user->preferred_days);
        $this->assertSame('Asia/Karachi', $user->timezone);
        $this->assertCount(2, $user->preferred_availability ?? []);
        $this->assertSame($base['tuition'], $user->tuition_support_types);

        $this->assertDatabaseHas('student_registration_preferences', [
            'user_id' => $user->id,
            'programme_id' => $base['programme']->id,
            'level_id' => $base['level']->id,
        ]);

        $preference = StudentRegistrationPreference::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotEmpty($preference->subject_ids);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'action' => 'student.applied',
            'subject_id' => $user->id,
        ]);
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'student.applied')
                ->where('subject_id', $user->id)
                ->get()
                ->contains(fn (AuditLog $log) => ($log->properties['email'] ?? null) === $user->email
                    && ($log->properties['programme'] ?? null) === $base['programme']->name
                    && ($log->properties['review_url'] ?? null) === '/admin/student-applications?applicant='.$user->id),
        );
    }

    public function test_student_registration_keeps_database_alert_when_mail_fails(): void
    {
        $admin = User::factory()->admin()->create();
        $base = $this->seededRegistrationPayload();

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

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Notify Fail Student',
        ]))
            ->assertRedirect('/login')
            ->assertSessionHas('application_received');

        $user = User::query()->where('name', 'Notify Fail Student')->firstOrFail();

        $admin->refresh();
        $this->assertTrue(
            $admin->notifications->contains(
                fn ($notification) => ($notification->data['type'] ?? null) === 'student_application'
                    && (int) ($notification->data['applicant_id'] ?? 0) === $user->id,
            ),
        );
    }

    public function test_student_registration_requires_parent_whatsapp_and_age(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'age' => null,
                'parent_whatsapp' => null,
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors(['age', 'parent_whatsapp']);

        $this->assertDatabaseMissing('users', [
            'name' => 'New Student',
        ]);
    }

    public function test_student_subjects_must_be_from_shared_catalog(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'subjects' => ['not-a-real-subject'],
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors(['subjects.0']);

        $this->assertDatabaseMissing('users', [
            'name' => 'New Student',
        ]);
    }

    public function test_admin_approve_requires_login_email_and_issues_temporary_password(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'email' => 'pending-'.fake()->uuid().'@students.nmf.local',
            'notification_email' => null,
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'must_change_password' => true,
            'parent_whatsapp' => '+923001112223',
        ]);

        $this->actingAs($admin)
            ->from('/admin/student-applications')
            ->post('/admin/student-applications/'.$student->id.'/approve', [
                'registration_notes' => 'Ready for portal',
            ])
            ->assertRedirect('/admin/student-applications')
            ->assertSessionHasErrors(['login_email']);

        $this->actingAs($admin)
            ->post('/admin/student-applications/'.$student->id.'/approve', [
                'login_email' => 'approved.student@example.com',
                'registration_notes' => 'Ready for portal',
            ])
            ->assertRedirect()
            ->assertSessionHas('temp_password')
            ->assertSessionHas('login_email', 'approved.student@example.com');

        $fresh = $student->fresh();
        $this->assertTrue($fresh->is_active);
        $this->assertSame(RegistrationStatus::Approved, $fresh->registration_status);
        $this->assertSame('approved.student@example.com', $fresh->email);
        $this->assertNull($fresh->notification_email);
        $this->assertTrue($fresh->must_change_password);

        $temporaryPassword = session('temp_password');
        $this->assertIsString($temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $fresh->password));

        Notification::assertSentTo($fresh, PortalAccountApprovedNotification::class, function (PortalAccountApprovedNotification $notification) use ($temporaryPassword): bool {
            return $notification->temporaryPassword === $temporaryPassword
                && $notification->roleLabel === 'student';
        });

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'approved.student@example.com',
            'password' => $temporaryPassword,
        ])->assertRedirect(route('password.force-change'));
    }

    public function test_admin_approve_can_set_brand_login_email_while_keeping_personal_notification_email(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'email' => 'info.netxs@gmail.com',
            'notification_email' => 'info.netxs@gmail.com',
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'must_change_password' => true,
            'parent_whatsapp' => '+923001112223',
        ]);

        $this->actingAs($admin)
            ->post('/admin/student-applications/'.$student->id.'/approve', [
                'login_email' => 'student.brand@nmftutors.com',
                'registration_notes' => 'Brand portal login',
            ])
            ->assertRedirect()
            ->assertSessionHas('temp_password')
            ->assertSessionHas('login_email', 'student.brand@nmftutors.com');

        $fresh = $student->fresh();
        $this->assertSame('student.brand@nmftutors.com', $fresh->email);
        $this->assertSame('info.netxs@gmail.com', $fresh->notification_email);
        $this->assertSame('info.netxs@gmail.com', $fresh->routeNotificationForMail());
        $this->assertSame(RegistrationStatus::Approved, $fresh->registration_status);

        $temporaryPassword = session('temp_password');
        $this->assertIsString($temporaryPassword);

        Notification::assertSentTo($fresh, PortalAccountApprovedNotification::class, function (PortalAccountApprovedNotification $notification) use ($temporaryPassword, $fresh): bool {
            $mail = $notification->toMail($fresh);

            return $notification->temporaryPassword === $temporaryPassword
                && $notification->roleLabel === 'student'
                && str_contains(implode(' ', $mail->introLines), 'student.brand@nmftutors.com');
        });

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'student.brand@nmftutors.com',
            'password' => $temporaryPassword,
        ])->assertRedirect(route('password.force-change'));
    }

    public function test_admin_approve_copies_personal_email_into_notification_email_when_missing(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'email' => 'family@outlook.com',
            'notification_email' => null,
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'must_change_password' => true,
            'parent_whatsapp' => '+923001112223',
        ]);

        $this->actingAs($admin)
            ->post('/admin/student-applications/'.$student->id.'/approve', [
                'login_email' => 'learner@nmftutors.com',
            ])
            ->assertRedirect();

        $fresh = $student->fresh();
        $this->assertSame('learner@nmftutors.com', $fresh->email);
        $this->assertSame('family@outlook.com', $fresh->notification_email);
        $this->assertSame('family@outlook.com', $fresh->routeNotificationForMail());
    }

    public function test_admin_student_applications_include_preferences_and_profile_fields(): void
    {
        $base = $this->seededRegistrationPayload();

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'email' => 'pending.student@example.com',
            'notification_email' => 'pending.student@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'age' => 14,
            'parent_name' => 'Review Parent',
            'parent_whatsapp' => '+923004445556',
            'preferred_availability' => [
                ['day' => 'tue', 'start' => '09:00', 'end' => '12:00'],
            ],
            'preferred_days' => ['tue'],
            'tuition_support_types' => $base['tuition'],
            'timezone' => 'Asia/Karachi',
        ]);

        $programme = RegistrationProgramme::query()->where('name', 'Cambridge IGCSE')->firstOrFail();
        $level = RegistrationLevel::query()
            ->where('programme_id', $programme->id)
            ->firstOrFail();

        $subjectId = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('is_active', true)
            ->value('id');

        StudentRegistrationPreference::query()->create([
            'user_id' => $student->id,
            'programme_id' => $programme->id,
            'level_id' => $level->id,
            'subject_ids' => [$subjectId],
        ]);

        $this->actingAs($admin)
            ->get('/admin/student-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/StudentApplications', false)
                ->has('applications', 1)
                ->where('applications.0.programme', 'Cambridge IGCSE')
                ->where('applications.0.class_level', $level->name)
                ->where('applications.0.parent_whatsapp', '+923004445556')
                ->where('applications.0.age', 14)
                ->where('applications.0.email', 'pending.student@example.com')
                ->where('applications.0.notification_email', 'pending.student@example.com')
                ->has('applications.0.subjects', 1)
                ->where('applications.0.preferred_availability', fn ($value) => is_string($value) && str_contains($value, 'Tue')));
    }

    public function test_admin_can_update_notification_email_without_changing_portal_login(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'email' => 'saad.ahmad@nmftutors.com',
            'notification_email' => null,
            'is_active' => true,
            'registration_status' => RegistrationStatus::Approved,
            'parent_whatsapp' => '+923218731546',
        ]);

        $this->actingAs($admin)
            ->from('/admin/student-applications')
            ->put('/admin/student-applications/'.$student->id.'/notification-email', [
                'notification_email' => 'info.netxs@gmail.com',
            ])
            ->assertRedirect('/admin/student-applications');

        $fresh = $student->fresh();
        $this->assertSame('saad.ahmad@nmftutors.com', $fresh->email);
        $this->assertSame('info.netxs@gmail.com', $fresh->notification_email);
        $this->assertSame('info.netxs@gmail.com', $fresh->routeNotificationForMail());

        $this->actingAs($admin)
            ->get('/admin/student-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/StudentApplications', false)
                ->where('applications.0.email', 'saad.ahmad@nmftutors.com')
                ->where('applications.0.notification_email', 'info.netxs@gmail.com'));
    }

    public function test_student_can_register_with_other_class_level(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'email' => 'other.level@example.com',
            'level_id' => null,
            'level_other_selected' => '1',
            'level_other' => 'Foundation Year',
        ]))
            ->assertRedirect('/login');

        $user = User::query()->where('email', 'other.level@example.com')->firstOrFail();
        $this->assertSame('Foundation Year', $user->level_other);
        $this->assertDatabaseHas('student_registration_preferences', [
            'user_id' => $user->id,
            'level_id' => null,
        ]);
    }

    public function test_student_registration_rejects_provisional_email_domain(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'email' => 'kid@students.nmf.local',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors('email');
    }

    public function test_pending_student_login_message_mentions_student_application(): void
    {
        $student = User::factory()->student()->create([
            'email' => 'pending.login@example.com',
            'password' => 'password123',
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $student->email,
                'password' => 'password123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Your student application is pending admin review.',
            ]);
    }

    public function test_student_registration_rejects_invalid_country_and_city_pairs(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'country' => 'pak',
                'city' => 'karch',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors(['country', 'city']);

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'country' => 'Pakistan',
                'city' => 'London',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors(['city']);
    }

    public function test_student_registration_rejects_duplicate_parent_whatsapp_and_name(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Ali',
            'email' => 'ali.student@example.com',
            'parent_whatsapp' => '03120010548',
        ]))->assertRedirect('/login');

        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Ali')->count());

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'name' => 'Ali',
                'email' => 'ali.duplicate@example.com',
                'parent_whatsapp' => '03120010548',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors([
                'parent_whatsapp' => 'An application for this student with this parent WhatsApp already exists.',
            ]);

        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Ali')->count());
    }

    public function test_student_registration_allows_sibling_with_same_parent_whatsapp(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Ali Khan',
            'email' => 'ali.sibling@example.com',
            'parent_whatsapp' => '03120010548',
        ]))->assertRedirect('/login');

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Sara Khan',
            'email' => 'sara.sibling@example.com',
            'parent_whatsapp' => '03120010548',
        ]))->assertRedirect('/login');

        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Ali Khan')->count());
        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Sara Khan')->count());
    }

    public function test_student_registration_rejects_similar_name_with_same_parent_whatsapp(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Moaaz Shah',
            'email' => 'moaaz.shah@example.com',
            'parent_whatsapp' => '03120010548',
        ]))->assertRedirect('/login');

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'name' => 'Moaaz Shah Khan',
                'email' => 'moaaz.shah.khan@example.com',
                'parent_whatsapp' => '03120010548',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors([
                'parent_whatsapp' => 'An application for this student with this parent WhatsApp already exists.',
            ]);

        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Moaaz Shah')->count());
        $this->assertSame(0, User::query()->where('role', Role::Student)->where('name', 'Moaaz Shah Khan')->count());
    }

    public function test_student_registration_allows_same_name_with_different_parent_whatsapp(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Ali Khan',
            'email' => 'ali.one@example.com',
            'parent_whatsapp' => '03120010548',
        ]))->assertRedirect('/login');

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Ali Khan',
            'email' => 'ali.two@example.com',
            'parent_whatsapp' => '03129998877',
        ]))->assertRedirect('/login');

        $this->assertSame(2, User::query()->where('role', Role::Student)->where('name', 'Ali Khan')->count());
    }

    public function test_student_registration_rejects_email_matching_existing_notification_email(): void
    {
        $base = $this->seededRegistrationPayload();

        User::factory()->student()->create([
            'name' => 'Rania Butt',
            'email' => 'raniaa.ib9@nmftutors.com',
            'notification_email' => 'raniaa.ib9@gmail.com',
            'parent_whatsapp' => '+447462561558',
            'is_active' => true,
            'registration_status' => RegistrationStatus::Approved,
            'password' => Hash::make('password'),
        ]);

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'name' => 'Rania Butt',
                'email' => 'raniaa.ib9@gmail.com',
                'parent_whatsapp' => '+927462561558',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors([
                'email' => 'An application with this email already exists.',
            ]);

        $this->assertSame(1, User::query()->where('role', Role::Student)->where('name', 'Rania Butt')->count());
    }

    public function test_student_registration_treats_formatted_parent_whatsapp_as_duplicate(): void
    {
        $base = $this->seededRegistrationPayload();

        $this->post('/register/student', $this->validStudentPayload($base, [
            'name' => 'Ali',
            'email' => 'ali.format@example.com',
            'parent_whatsapp' => '+923001234567',
        ]))->assertRedirect('/login');

        $this->from('/register/student')
            ->post('/register/student', $this->validStudentPayload($base, [
                'name' => 'ali',
                'email' => 'ali.format2@example.com',
                'parent_whatsapp' => '+92 300 1234567',
            ]))
            ->assertRedirect('/register/student')
            ->assertSessionHasErrors(['parent_whatsapp']);

        $this->assertSame(1, User::query()->where('role', Role::Student)->count());
    }

    public function test_admin_student_applications_include_duplicate_hint_for_shared_parent_whatsapp(): void
    {
        $admin = User::factory()->admin()->create();

        $first = User::factory()->student()->create([
            'name' => 'Ali Khan',
            'email' => 'ali.hint@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+92 300 1112223',
        ]);

        $second = User::factory()->student()->create([
            'name' => 'Sara Khan',
            'email' => 'sara.hint@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+923001112223',
        ]);

        $unrelated = User::factory()->student()->create([
            'name' => 'Solo Student',
            'email' => 'solo.hint@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+923009998877',
        ]);

        $this->actingAs($admin)
            ->get('/admin/student-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/StudentApplications', false)
                ->has('applications', 3)
                ->where('applications', function ($applications) use ($first, $second, $unrelated) {
                    $byId = collect($applications)->keyBy('id');

                    $firstHint = $byId->get($first->id)['duplicate_hint'] ?? null;
                    $secondHint = $byId->get($second->id)['duplicate_hint'] ?? null;
                    $soloHint = $byId->get($unrelated->id)['duplicate_hint'] ?? null;

                    return is_array($firstHint)
                        && $firstHint['count'] === 1
                        && $firstHint['same_name'] === false
                        && ($firstHint['reason'] ?? null) === 'parent_whatsapp'
                        && in_array('Sara Khan', $firstHint['peer_names'], true)
                        && is_array($secondHint)
                        && $secondHint['count'] === 1
                        && $secondHint['same_name'] === false
                        && ($secondHint['reason'] ?? null) === 'parent_whatsapp'
                        && in_array('Ali Khan', $secondHint['peer_names'], true)
                        && $soloHint === null;
                }));
    }

    public function test_admin_student_applications_mark_same_name_duplicate_hint(): void
    {
        $admin = User::factory()->admin()->create();

        $first = User::factory()->student()->create([
            'name' => 'Moaaz Shah',
            'email' => 'moaaz.hint@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+92 300 1112223',
        ]);

        $second = User::factory()->student()->create([
            'name' => 'Moaaz Shah Khan',
            'email' => 'moaaz.khan.hint@example.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+923001112223',
        ]);

        $this->actingAs($admin)
            ->get('/admin/student-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/StudentApplications', false)
                ->has('applications', 2)
                ->where('applications', function ($applications) use ($first, $second) {
                    $byId = collect($applications)->keyBy('id');

                    $firstHint = $byId->get($first->id)['duplicate_hint'] ?? null;
                    $secondHint = $byId->get($second->id)['duplicate_hint'] ?? null;

                    return is_array($firstHint)
                        && $firstHint['same_name'] === true
                        && ($firstHint['reason'] ?? null) === 'parent_whatsapp'
                        && is_array($secondHint)
                        && $secondHint['same_name'] === true
                        && ($secondHint['reason'] ?? null) === 'parent_whatsapp';
                }));
    }

    public function test_admin_student_applications_include_duplicate_hint_for_shared_email(): void
    {
        $admin = User::factory()->admin()->create();

        $approved = User::factory()->student()->create([
            'name' => 'Rania Butt',
            'email' => 'raniaa.ib9@nmftutors.com',
            'notification_email' => 'raniaa.ib9@gmail.com',
            'is_active' => true,
            'registration_status' => RegistrationStatus::Approved,
            'parent_whatsapp' => '+447462561558',
        ]);

        $pending = User::factory()->student()->create([
            'name' => 'Rania Butt',
            'email' => 'raniaa.ib9@gmail.com',
            'notification_email' => 'raniaa.ib9@gmail.com',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'parent_whatsapp' => '+927462561558',
        ]);

        $this->actingAs($admin)
            ->get('/admin/student-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/StudentApplications', false)
                ->has('applications', 2)
                ->where('applications', function ($applications) use ($approved, $pending) {
                    $byId = collect($applications)->keyBy('id');

                    $approvedHint = $byId->get($approved->id)['duplicate_hint'] ?? null;
                    $pendingHint = $byId->get($pending->id)['duplicate_hint'] ?? null;

                    return is_array($approvedHint)
                        && ($approvedHint['reason'] ?? null) === 'email'
                        && ($approvedHint['same_name'] ?? false) === true
                        && is_array($pendingHint)
                        && ($pendingHint['reason'] ?? null) === 'email'
                        && ($pendingHint['same_name'] ?? false) === true;
                }));
    }
}
