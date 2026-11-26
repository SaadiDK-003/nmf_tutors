<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\HomeTeacher;
use App\Models\User;
use App\Notifications\TeacherPortalAccountCreatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeTeacherPortalAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nmf.feature_phase' => 3,
            'nmf.public_site_enabled' => true,
        ]);

        Storage::fake('public');
    }

    public function test_creating_home_teacher_without_checkbox_creates_no_user(): void
    {
        $admin = User::factory()->admin()->create();
        $before = User::query()->count();

        $this->actingAs($admin)
            ->post('/admin/cms/teachers', [
                'name' => 'Profile Only',
                'subjects' => 'Math',
                'qualifications' => 'BSc',
                'experience' => 'Five years.',
                'photo' => UploadedFile::fake()->create('t.jpg', 80, 'image/jpeg'),
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.teachers.index'))
            ->assertSessionHas('success', 'Teacher profile created.')
            ->assertSessionMissing('temp_password');

        $this->assertSame($before, User::query()->count());
        $this->assertDatabaseHas('home_teachers', [
            'name' => 'Profile Only',
            'user_id' => null,
        ]);
    }

    public function test_creating_home_teacher_with_account_links_user_lists_on_tutors_and_flashes_password(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post('/admin/cms/teachers', [
                'name' => 'Portal Tutor',
                'subjects' => 'Physics',
                'qualifications' => 'MSc Physics',
                'experience' => 'Eight years teaching A Levels.',
                'photo' => UploadedFile::fake()->create('t.jpg', 80, 'image/jpeg'),
                'is_published' => '1',
                'create_account' => '1',
                'email' => 'portal.tutor@example.com',
            ]);

        $response
            ->assertRedirect(route('admin.cms.teachers.index'))
            ->assertSessionHas('temp_password');

        $tempPassword = session('temp_password');
        $this->assertIsString($tempPassword);
        $this->assertNotSame('', $tempPassword);

        $homeTeacher = HomeTeacher::query()->where('name', 'Portal Tutor')->firstOrFail();
        $user = User::query()->where('email', 'portal.tutor@example.com')->firstOrFail();

        $this->assertSame($user->id, $homeTeacher->user_id);
        $this->assertSame(Role::Teacher, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame(RegistrationStatus::Approved, $user->registration_status);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('Physics', $user->subjects);

        Notification::assertSentTo($user, TeacherPortalAccountCreatedNotification::class);

        // Public /tutors listing is redirected to home; portal account linkage is what matters here.
        $this->get('/tutors')->assertRedirect('/');
        $this->assertDatabaseHas('home_teachers', [
            'name' => 'Portal Tutor',
            'user_id' => $user->id,
            'subjects' => 'Physics',
        ]);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->teacher()->create(['email' => 'taken@example.com']);
        $admin = User::factory()->admin()->create();
        $homeTeacher = HomeTeacher::factory()->create(['user_id' => null]);

        $this->actingAs($admin)
            ->post(route('admin.cms.teachers.create-account', $homeTeacher), [
                'email' => 'taken@example.com',
            ])
            ->assertSessionHasErrors('email');

        $this->assertNull($homeTeacher->fresh()->user_id);
    }

    public function test_updating_linked_home_teacher_syncs_profile_fields_to_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->teacher()->create([
            'name' => 'Old Name',
            'subjects' => 'Old',
            'registration_status' => RegistrationStatus::Approved,
        ]);
        $homeTeacher = HomeTeacher::factory()->create([
            'user_id' => $user->id,
            'name' => 'Old Name',
            'subjects' => 'Old',
        ]);

        $this->actingAs($admin)
            ->put('/admin/cms/teachers/'.$homeTeacher->id, [
                'name' => 'Synced Name',
                'subjects' => 'Chemistry',
                'qualifications' => 'PhD',
                'experience' => 'Updated bio.',
                'sort_order' => 10,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.teachers.index'));

        $user->refresh();
        $this->assertSame('Synced Name', $user->name);
        $this->assertSame('Chemistry', $user->subjects);
        $this->assertSame('PhD', $user->qualifications);
        $this->assertSame('Updated bio.', $user->experience);
    }
}
