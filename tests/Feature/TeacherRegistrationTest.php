<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Notifications\TeacherApplicationReceivedNotification;
use App\Notifications\TeacherApplicationRejectedNotification;
use App\Services\RegistrationFormService;
use Database\Seeders\RegistrationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeacherRegistrationTest extends TestCase
{
    use RefreshDatabase;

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
            'name' => 'New Tutor',
            'phone' => '+923001234567',
            'email' => 'newtutor@example.com',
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
                ['day' => 'mon', 'start' => '20:00', 'end' => '21:00'],
                ['day' => 'tue', 'start' => '16:00', 'end' => '19:00'],
            ],
            'agree_teacher_agreement' => '1',
            'agree_no_private_solicitation' => '1',
            'agree_info_accurate' => '1',
        ], $overrides);
    }

    public function test_teacher_can_self_register_as_pending_without_password(): void
    {
        Notification::fake();
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $payload = $this->validTeacherPayload();

        $this->get('/register/teacher')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/RegisterTeacher', false)
                ->has('catalogs.subjects')
                ->has('catalogs.experience')
                ->has('catalogs.curriculum_expertise')
                ->has('catalogs.teaching_levels')
                ->has('teacherAgreementPageUrl')
                ->has('teacherAgreementPdfUrl')
                ->where('fields', fn ($fields) => collect($fields)->every(
                    fn ($field) => ! in_array(
                        $field['system_key'] ?? null,
                        ['password', 'password_confirmation', 'payment_arrangement'],
                        true,
                    )
                )));

        $this->post('/register/teacher', $payload)
            ->assertRedirect('/login')
            ->assertSessionHas('application_received', fn (array $flash) => $flash['role'] === 'teacher'
                && $flash['title'] === 'Thank you — we received your teacher application'
                && count($flash['steps'] ?? []) === 3);

        $user = User::query()->where('email', 'newtutor@example.com')->firstOrFail();

        $this->assertSame(Role::Teacher, $user->role);
        $this->assertSame(RegistrationStatus::Pending, $user->registration_status);
        $this->assertFalse($user->is_active);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('+923001234567', $user->phone);
        $this->assertSame('Lahore', $user->city);
        $this->assertNull($user->payment_arrangement);
        $this->assertNull($user->hourly_rate_pkr);
        $this->assertNotNull($user->cv_path);
        $this->assertNotNull($user->profile_photo_path);
        $this->assertNotNull($user->agreed_teacher_agreement_at);
        $this->assertCount(3, json_decode((string) $user->availability, true));
        $this->assertSame(['mathematics'], json_decode((string) $user->subjects, true));
        $this->assertSame(['bachelors-degree'], json_decode((string) $user->qualifications, true));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'action' => 'teacher.applied',
            'subject_id' => $user->id,
        ]);
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'teacher.applied')
                ->where('subject_id', $user->id)
                ->get()
                ->contains(fn (AuditLog $log) => ($log->properties['email'] ?? null) === $user->email
                    && str_contains((string) ($log->properties['subjects'] ?? ''), 'Mathematics')
                    && ($log->properties['review_url'] ?? null) === '/admin/teacher-applications?applicant='.$user->id),
        );

        Notification::assertSentTo($admin, TeacherApplicationReceivedNotification::class);

        $this->post('/login', [
            'email' => 'newtutor@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_teacher_registration_succeeds_when_admin_notification_fails(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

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

        $payload = $this->validTeacherPayload([
            'email' => 'notify-fail@example.com',
        ]);

        $this->post('/register/teacher', $payload)
            ->assertRedirect('/login')
            ->assertSessionHas('application_received');

        $user = User::query()->where('email', 'notify-fail@example.com')->firstOrFail();

        $this->assertSame(Role::Teacher, $user->role);
        $this->assertSame(RegistrationStatus::Pending, $user->registration_status);
        $this->assertFalse($user->is_active);

        $admin->refresh();
        $this->assertTrue(
            $admin->notifications->contains(
                fn ($notification) => ($notification->data['type'] ?? null) === 'teacher_application'
                    && (int) ($notification->data['applicant_id'] ?? 0) === $user->id,
            ),
        );
    }

    public function test_teacher_registration_rejects_duplicate_email(): void
    {
        Storage::fake('public');

        $this->post('/register/teacher', $this->validTeacherPayload([
            'email' => 'duplicate.tutor@example.com',
        ]))->assertRedirect('/login');

        $this->from('/register/teacher')
            ->post('/register/teacher', $this->validTeacherPayload([
                'email' => 'duplicate.tutor@example.com',
                'name' => 'Another Tutor',
            ]))
            ->assertRedirect('/register/teacher')
            ->assertSessionHasErrors([
                'email' => 'This email is already registered.',
            ]);

        $this->assertSame(1, User::query()->where('email', 'duplicate.tutor@example.com')->count());
    }

    public function test_teacher_registration_rejects_missing_agreements(): void
    {
        Storage::fake('public');

        $payload = $this->validTeacherPayload([
            'email' => 'missing-agreements@example.com',
            'agree_teacher_agreement' => null,
            'agree_no_private_solicitation' => null,
            'agree_info_accurate' => null,
        ]);
        unset(
            $payload['agree_teacher_agreement'],
            $payload['agree_no_private_solicitation'],
            $payload['agree_info_accurate'],
        );

        $this->from('/register/teacher')
            ->post('/register/teacher', $payload)
            ->assertRedirect('/register/teacher')
            ->assertSessionHasErrors([
                'agree_teacher_agreement',
                'agree_no_private_solicitation',
                'agree_info_accurate',
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'missing-agreements@example.com',
        ]);
    }

    public function test_teacher_registration_rejects_invalid_availability(): void
    {
        Storage::fake('public');

        $payload = $this->validTeacherPayload([
            'email' => 'bad-availability@example.com',
            'availability' => [
                ['day' => 'funday', 'start' => '19:00', 'end' => '16:00'],
            ],
        ]);

        $this->from('/register/teacher')
            ->post('/register/teacher', $payload)
            ->assertRedirect('/register/teacher')
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('users', [
            'email' => 'bad-availability@example.com',
        ]);
    }

    public function test_teacher_catalog_labels_have_no_syllabus_codes(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $labels = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('is_active', true)
            ->pluck('label');

        foreach ($labels as $label) {
            $this->assertDoesNotMatchRegularExpression('/\(\d{3,5}\)/', (string) $label);
        }
    }

    public function test_admin_notification_opens_teacher_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
        ]);

        $admin->notify(new TeacherApplicationReceivedNotification($applicant));

        $notification = $admin->notifications()->first();

        $this->actingAs($admin)
            ->post('/notifications/'.$notification->id.'/read?follow=1')
            ->assertRedirect('/admin/teacher-applications?applicant='.$applicant->id);

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($admin)
            ->get('/admin/teacher-applications?applicant='.$applicant->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TeacherApplications', false)
                ->where('focusApplicantId', $applicant->id));
    }

    public function test_admin_can_approve_pending_teacher_and_sends_welcome_password(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'email' => 'pending@example.com',
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'must_change_password' => true,
            'subjects' => json_encode(['mathematics']),
            'qualifications' => json_encode(['bachelors-degree']),
            'experience' => '3-5-years',
            'availability' => json_encode([
                ['day' => 'sat', 'start' => '10:00', 'end' => '12:00'],
            ]),
        ]);

        $this->actingAs($admin)
            ->get('/admin/teacher-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TeacherApplications', false)
                ->has('applications'));

        $this->actingAs($admin)
            ->post('/admin/teacher-applications/'.$applicant->id.'/approve', [
                'registration_notes' => 'Strong profile',
            ])
            ->assertRedirect()
            ->assertSessionHas('temp_password')
            ->assertSessionHas('login_email', 'pending@example.com');

        $applicant->refresh();

        $this->assertTrue($applicant->is_active);
        $this->assertSame(RegistrationStatus::Approved, $applicant->registration_status);
        $this->assertTrue($applicant->must_change_password);

        $temporaryPassword = session('temp_password');
        $this->assertIsString($temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $applicant->password));

        Notification::assertSentTo($applicant, PortalAccountApprovedNotification::class, function (PortalAccountApprovedNotification $notification) use ($temporaryPassword): bool {
            return $notification->temporaryPassword === $temporaryPassword
                && $notification->roleLabel === 'teacher';
        });
    }

    public function test_admin_can_reject_pending_teacher(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
            'subjects' => json_encode(['mathematics']),
            'qualifications' => json_encode(['bachelors-degree']),
            'experience' => '1-2-years',
            'availability' => json_encode([
                ['day' => 'mon', 'start' => '09:00', 'end' => '10:00'],
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/admin/teacher-applications')
            ->post('/admin/teacher-applications/'.$applicant->id.'/reject', [])
            ->assertRedirect('/admin/teacher-applications')
            ->assertSessionHasErrors(['registration_notes']);

        $applicant->refresh();
        $this->assertSame(RegistrationStatus::Pending, $applicant->registration_status);
        Notification::assertNotSentTo($applicant, TeacherApplicationRejectedNotification::class);

        $reason = 'Incomplete profile details for the subjects listed.';

        $this->actingAs($admin)
            ->post('/admin/teacher-applications/'.$applicant->id.'/reject', [
                'registration_notes' => $reason,
            ])
            ->assertRedirect();

        $applicant->refresh();

        $this->assertFalse($applicant->is_active);
        $this->assertSame(RegistrationStatus::Rejected, $applicant->registration_status);
        $this->assertSame($reason, $applicant->registration_notes);

        Notification::assertSentTo(
            $applicant,
            TeacherApplicationRejectedNotification::class,
            function (TeacherApplicationRejectedNotification $notification) use ($reason, $applicant): bool {
                $mail = $notification->toMail($applicant);

                return $notification->reason === $reason
                    && str_contains(implode(' ', $mail->introLines), $reason);
            },
        );
    }

    public function test_approve_temp_password_then_force_change_unlocks_dashboard(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'email' => 'flow-tutor@example.com',
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'must_change_password' => true,
            'phone' => '03001112233',
            'city' => 'Karachi',
            'country' => 'Pakistan',
            'subjects' => json_encode(['mathematics']),
            'qualifications' => json_encode(['bachelors-degree']),
            'experience' => '3-5-years',
            'availability' => json_encode([
                ['day' => 'sat', 'start' => '10:00', 'end' => '12:00'],
            ]),
        ]);

        $this->actingAs($admin)
            ->get('/admin/teacher-applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TeacherApplications', false)
                ->has('applications.0.phone')
                ->where('applications.0.phone', '03001112233'));

        $this->actingAs($admin)
            ->post('/admin/teacher-applications/'.$applicant->id.'/approve')
            ->assertRedirect()
            ->assertSessionHas('temp_password');

        $temporaryPassword = session('temp_password');
        $this->assertIsString($temporaryPassword);

        Notification::assertSentTo($applicant, PortalAccountApprovedNotification::class);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'flow-tutor@example.com',
            'password' => $temporaryPassword,
        ])->assertRedirect(route('password.force-change'));

        $this->actingAs($applicant->fresh())
            ->post('/force-change-password', [
                'password' => 'NewSecurePass1!',
                'password_confirmation' => 'NewSecurePass1!',
            ])
            ->assertRedirect('/dashboard');

        $applicant->refresh();
        $this->assertFalse($applicant->must_change_password);
        $this->assertTrue(Hash::check('NewSecurePass1!', $applicant->password));

        $this->actingAs($applicant)
            ->get('/dashboard')
            ->assertOk();

        $this->put('/teacher/availability', [
            'availability' => [
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ],
        ])->assertRedirect('/teacher/availability');

        $applicant->refresh();
        $this->assertSame(
            [['day' => 'mon', 'start' => '16:00', 'end' => '19:00']],
            $applicant->availabilitySlots(),
        );
    }

    public function test_admin_can_edit_teacher_profile_fields_on_accounts(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'registration_status' => RegistrationStatus::Approved,
            'is_active' => true,
            'phone' => '03000000000',
            'city' => 'Lahore',
            'country' => 'Pakistan',
            'degree_title' => 'BSc Math',
            'subjects' => json_encode(['mathematics']),
            'qualifications' => json_encode(['bachelors-degree']),
            'curriculum_expertise' => json_encode(['cambridge-igcse']),
            'teaching_levels' => json_encode(['secondary']),
            'experience' => '3-5-years',
            'payment_arrangement' => 'per_hour',
            'hourly_rate_pkr' => 2000,
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users', false)
                ->has('catalogs.subjects')
                ->has('users'));

        $this->actingAs($admin)
            ->put('/admin/users/'.$teacher->id, [
                'name' => $teacher->name,
                'email' => $teacher->email,
                'role' => 'teacher',
                'is_active' => '1',
                'phone' => '03119998877',
                'city' => 'Islamabad',
                'country' => 'Pakistan',
                'degree_title' => 'MSc Physics',
                'subjects' => ['physics', 'chemistry'],
                'qualifications' => 'masters-degree',
                'curriculum_expertise' => ['cambridge-as-and-a-level'],
                'teaching_levels' => ['higher-secondary', 'college'],
                'experience' => '6-10-years',
                'payment_arrangement' => 'monthly',
                'monthly_rate_8h_pkr' => 40000,
                'monthly_rate_12h_pkr' => 55000,
                'availability' => [
                    ['day' => 'tue', 'start' => '10:00', 'end' => '12:00'],
                ],
            ])
            ->assertRedirect('/admin/users');

        $teacher->refresh();

        $this->assertSame('03119998877', $teacher->phone);
        $this->assertSame('Islamabad', $teacher->city);
        $this->assertSame('MSc Physics', $teacher->degree_title);
        $this->assertSame(['physics', 'chemistry'], json_decode((string) $teacher->subjects, true));
        $this->assertSame(['masters-degree'], json_decode((string) $teacher->qualifications, true));
        $this->assertSame(['cambridge-as-and-a-level'], json_decode((string) $teacher->curriculum_expertise, true));
        $this->assertSame(['higher-secondary', 'college'], json_decode((string) $teacher->teaching_levels, true));
        $this->assertSame('6-10-years', $teacher->experience);
        $this->assertSame('monthly', $teacher->payment_arrangement);
        $this->assertNull($teacher->hourly_rate_pkr);
        $this->assertSame(40000, $teacher->monthly_rate_8h_pkr);
        $this->assertSame(55000, $teacher->monthly_rate_12h_pkr);
        $this->assertSame(
            [['day' => 'tue', 'start' => '10:00', 'end' => '12:00']],
            $teacher->availabilitySlots(),
        );
    }

    public function test_teacher_registration_rejects_invalid_country_and_city_pairs(): void
    {
        Storage::fake('public');

        $this->from('/register/teacher')
            ->post('/register/teacher', $this->validTeacherPayload([
                'email' => 'badgeo@example.com',
                'country' => 'pak',
                'city' => 'karch',
            ]))
            ->assertRedirect('/register/teacher')
            ->assertSessionHasErrors(['country', 'city']);

        $this->from('/register/teacher')
            ->post('/register/teacher', $this->validTeacherPayload([
                'email' => 'mismatchgeo@example.com',
                'country' => 'Pakistan',
                'city' => 'London',
            ]))
            ->assertRedirect('/register/teacher')
            ->assertSessionHasErrors(['city']);
    }
}
