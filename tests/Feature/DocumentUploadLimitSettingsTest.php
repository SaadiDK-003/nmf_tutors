<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\PlatformSettingsService;
use App\Support\UploadLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentUploadLimitSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);
    }

    protected function developerUser(): User
    {
        return User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
            'is_active' => true,
        ]);
    }

    public function test_developer_can_set_document_upload_limit_to_fifteen_mb(): void
    {
        $developer = $this->developerUser();

        $this->actingAs($developer)
            ->post('/admin/developer/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 10,
                'document_max_mb' => 15,
                'assistant_enabled' => '1',
                'whatsapp_enabled' => '0',
            ])
            ->assertRedirect(route('admin.developer.show'))
            ->assertSessionHas('success');

        $this->assertSame(15360, app(PlatformSettingsService::class)->documentMaxKb());
        $this->assertSame(15360, UploadLimits::documentMaxKb());
        $this->assertSame('15 MB', UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()));

        $this->actingAs($developer)
            ->get('/admin/developer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/DeveloperPortal', false)
                ->where('settings.document_max_mb', 15)
                ->where('settings.document_max_kb', 15360));
    }

    public function test_document_upload_limit_must_be_one_of_allowed_megabyte_values(): void
    {
        $developer = $this->developerUser();

        foreach ([0, 1, 12, 25, 100] as $invalid) {
            $this->actingAs($developer)
                ->post('/admin/developer/settings', [
                    'site_name' => 'NMF Tutors',
                    'meet_join_early_minutes' => 10,
                    'document_max_mb' => $invalid,
                    'assistant_enabled' => '1',
                    'whatsapp_enabled' => '0',
                ])
                ->assertSessionHasErrors('document_max_mb');
        }

        $this->assertSame(10240, app(PlatformSettingsService::class)->documentMaxKb());
    }

    public function test_stored_invalid_document_max_kb_is_normalized_when_read(): void
    {
        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Tutors',
            'meet_join_early_minutes' => 10,
            'document_max_kb' => 10240,
        ]);

        PlatformSetting::query()->firstOrFail()->forceFill([
            'document_max_kb' => 99999,
        ])->save();
        app(PlatformSettingsService::class)->forgetCache();

        $this->assertSame(10240, app(PlatformSettingsService::class)->documentMaxKb());
        $this->assertSame(10240, UploadLimits::documentMaxKb());
    }

    public function test_assignment_submission_respects_developer_document_upload_limit(): void
    {
        Storage::fake('public');

        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Tutors',
            'meet_join_early_minutes' => 10,
            'document_max_kb' => 5120,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Upload Cap Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($student)
            ->from('/assignments/'.$assignment->id)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'file' => UploadedFile::fake()->create('too-big.pdf', UploadLimits::documentMaxKb() + 1024, 'application/pdf'),
            ])
            ->assertRedirect('/assignments/'.$assignment->id)
            ->assertSessionHasErrors([
                'file' => 'This file is too large. Please choose a file smaller than '.UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()).'.',
            ]);

        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Tutors',
            'meet_join_early_minutes' => 10,
            'document_max_kb' => 15360,
        ]);

        $this->assertSame(15360, UploadLimits::documentMaxKb());

        $this->actingAs($student)
            ->from('/assignments/'.$assignment->id)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'file' => UploadedFile::fake()->create('ok-under-new-cap.pdf', 6144, 'application/pdf'),
            ])
            ->assertRedirect('/assignments/'.$assignment->id)
            ->assertSessionHasNoErrors();
    }
}
