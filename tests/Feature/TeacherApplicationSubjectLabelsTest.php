<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Notifications\TeacherApplicationReceivedNotification;
use App\Services\RegistrationCatalogService;
use Database\Seeders\RegistrationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeacherApplicationSubjectLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_application_notification_body_uses_human_subject_labels(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'name' => 'Saad Applicant',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
            'subjects' => json_encode([
                'additional-mathematics',
                'mathematics',
                'further-mathematics',
            ]),
        ]);

        $admin->notify(new TeacherApplicationReceivedNotification($applicant));

        $notification = $admin->notifications()->first();
        $body = (string) ($notification?->data['body'] ?? '');

        $this->assertStringContainsString('Additional Mathematics', $body);
        $this->assertStringContainsString('Mathematics', $body);
        $this->assertStringContainsString('Further Mathematics', $body);
        $this->assertStringNotContainsString('["', $body);
        $this->assertStringNotContainsString('additional-mathematics', $body);
    }

    public function test_alerts_rebuild_legacy_teacher_application_json_body(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'name' => 'Saad Applicant',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
            'subjects' => json_encode([
                'additional-mathematics',
                'mathematics',
                'further-mathematics',
            ]),
        ]);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => TeacherApplicationReceivedNotification::class,
            'data' => [
                'type' => 'teacher_application',
                'title' => 'New teacher application',
                'body' => 'Saad Applicant applied to teach · ["additional-mathematics","mathematics","further-mathematics"]. Open to review and approve.',
                'action_url' => '/admin/teacher-applications?applicant='.$applicant->id,
                'action_label' => 'Review application',
                'applicant_id' => $applicant->id,
            ],
            'read_at' => null,
        ]);

        $this->actingAs($admin)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('other', 1)
                ->where('other.0.type', 'teacher_application')
                ->where('other.0.body', fn (string $body) => str_contains($body, 'Additional Mathematics')
                    && str_contains($body, 'Further Mathematics')
                    && ! str_contains($body, '["')
                    && ! str_contains($body, 'additional-mathematics')));
    }

    public function test_repair_command_rewrites_legacy_teacher_application_bodies(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'name' => 'Saad Applicant',
            'registration_status' => RegistrationStatus::Pending,
            'is_active' => false,
            'subjects' => json_encode([
                'additional-mathematics',
                'mathematics',
                'further-mathematics',
            ]),
        ]);

        $notification = $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => TeacherApplicationReceivedNotification::class,
            'data' => [
                'type' => 'teacher_application',
                'title' => 'New teacher application',
                'body' => 'Saad Applicant applied to teach · ["additional-mathematics","mathematics","further-mathematics"]. Open to review and approve.',
                'action_url' => '/admin/teacher-applications?applicant='.$applicant->id,
                'action_label' => 'Review application',
                'applicant_id' => $applicant->id,
            ],
            'read_at' => null,
        ]);

        $this->artisan('notifications:repair-teacher-application-bodies')
            ->assertSuccessful();

        $body = (string) ($notification->fresh()->data['body'] ?? '');
        $expected = app(RegistrationCatalogService::class)->teacherApplicationAlertBody($applicant);

        $this->assertSame($expected, $body);
        $this->assertStringNotContainsString('["', $body);
        $this->assertStringContainsString('Additional Mathematics', $body);
    }
}
