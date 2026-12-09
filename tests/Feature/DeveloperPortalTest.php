<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\AdminAlertNotifier;
use App\Services\EmailNotificationSettings;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DeveloperPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);
    }

    protected function developerUser(array $overrides = []): User
    {
        return User::factory()->developer()->create(array_merge([
            'email' => 'dev.saadahmad@gmail.com',
            'is_active' => true,
        ], $overrides));
    }

    public function test_allowlisted_developer_can_open_expanded_portal(): void
    {
        $developer = $this->developerUser();

        $this->actingAs($developer)
            ->get('/admin/developer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/DeveloperPortal', false)
                ->has('admin_alert_email')
                ->has('settings.site_name')
                ->has('email.toggles')
                ->has('ops.app_env')
                ->has('ops.health')
                ->has('early_teacher_joins')
                ->where('canAccessDeveloperPortal', true)
                ->where('auth.user.role', Role::Developer->value));
    }

    public function test_allowlisted_teacher_cannot_open_developer_portal(): void
    {
        Config::set('nmf.developer_portal_emails', ['saad@devteampro.com']);

        $teacher = User::factory()->teacher()->create([
            'email' => 'saad@devteampro.com',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->get('/admin/developer')
            ->assertForbidden();

        $this->assertFalse($teacher->canAccessDeveloperPortal());
    }

    public function test_super_admin_keeps_settings_but_cannot_open_developer_portal(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'mohsin.zaki@nmftutors.com',
        ]);

        $this->actingAs($admin)
            ->get('/admin/developer')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings', false));

        $this->actingAs($admin)
            ->get('/admin/email-notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/EmailNotifications', false));

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canAccessDeveloperPortal', false));
    }

    public function test_developer_login_lands_on_developer_portal(): void
    {
        $developer = $this->developerUser();

        $this->actingAs($developer)
            ->get('/dashboard')
            ->assertRedirect(route('admin.developer.show'));
    }

    public function test_developers_are_hidden_from_admin_accounts_directory(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = $this->developerUser([
            'name' => 'Hidden Developer',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users', false)
                ->where('users', fn ($users) => collect($users)->every(
                    fn ($user) => ($user['email'] ?? null) !== $developer->email
                        && ($user['role'] ?? null) !== Role::Developer->value
                )));
    }

    public function test_developer_can_update_platform_settings_from_portal(): void
    {
        $developer = $this->developerUser();

        $this->actingAs($developer)
            ->post('/admin/developer/settings', [
                'site_name' => 'NMF Dev Portal',
                'tagline' => 'Dev tagline',
                'support_email' => 'dev@nmf.test',
                'meet_join_early_minutes' => 3,
                'document_max_mb' => 10,
                'assistant_enabled' => '1',
                'whatsapp_enabled' => '0',
            ])
            ->assertRedirect(route('admin.developer.show'))
            ->assertSessionHas('success');

        $brand = app(PlatformSettingsService::class)->brandPayload();

        $this->assertSame('NMF Dev Portal', $brand['site_name']);
        $this->assertSame(3, $brand['meet_join_early_minutes']);
        $this->assertSame('dev@nmf.test', $brand['support_email']);
    }

    public function test_developer_can_update_email_notifications_from_portal(): void
    {
        $developer = $this->developerUser();

        $this->actingAs($developer)
            ->post('/admin/developer/email-notifications', [
                'toggles' => [
                    'student.class_scheduled' => true,
                    'student.makeup_scheduled' => false,
                ],
                'admin_alert_email' => 'nmftutors@gmail.com',
            ])
            ->assertRedirect(route('admin.developer.show'))
            ->assertSessionHas('success');

        $this->assertSame('nmftutors@gmail.com', app(AdminAlertNotifier::class)->alertEmail());

        $settings = app(EmailNotificationSettings::class);
        $settings->clearCache();

        $this->assertTrue($settings->enabled('student.class_scheduled'));
        $this->assertFalse($settings->enabled('student.makeup_scheduled'));
    }

    public function test_developer_can_send_test_alert_mail(): void
    {
        Mail::fake();

        $developer = $this->developerUser();
        app(AdminAlertNotifier::class)->updateAlertEmail('nmftutors@gmail.com');

        $this->actingAs($developer)
            ->post('/admin/developer/test-mail')
            ->assertRedirect(route('admin.developer.show'))
            ->assertSessionHas('success', 'Test mail sent to nmftutors@gmail.com.');
    }

    public function test_clear_early_joins_only_clears_before_window(): void
    {
        $developer = $this->developerUser();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Dev course',
            'teacher_id' => $teacher->id,
        ]);

        app(PlatformSettingsService::class)->current()->forceFill([
            'meet_join_early_minutes' => 10,
        ])->save();
        app(PlatformSettingsService::class)->forgetCache();

        $early = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Too early join',
            'starts_at' => now()->addDay()->setTime(21, 0),
            'ends_at' => now()->addDay()->setTime(22, 0),
            'meet_link' => 'https://meet.google.com/early-join',
            'status' => 'scheduled',
            'teacher_joined_at' => now()->subDay(),
        ]);

        $valid = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Valid early window join',
            'starts_at' => now()->addHours(2),
            'ends_at' => now()->addHours(3),
            'meet_link' => 'https://meet.google.com/valid-join',
            'status' => 'scheduled',
            'teacher_joined_at' => now()->addHours(2)->subMinutes(5),
        ]);

        $this->actingAs($developer)
            ->post('/admin/developer/clear-early-joins', [
                'confirm' => true,
            ])
            ->assertRedirect(route('admin.developer.show'));

        $this->assertNull($early->fresh()->teacher_joined_at);
        $this->assertNotNull($valid->fresh()->teacher_joined_at);
    }

    public function test_inactive_allowlisted_developer_cannot_access(): void
    {
        $developer = $this->developerUser(['is_active' => false]);

        $this->actingAs($developer)
            ->get('/admin/developer')
            ->assertRedirect();

        $this->assertFalse($developer->canAccessDeveloperPortal());
    }
}
