<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\MeetJoinGate;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MeetJoinEarlySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_meet_join_early_minutes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 2,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertSame(2, app(PlatformSettingsService::class)->meetJoinEarlyMinutes());
        $this->assertSame(2, app(MeetJoinGate::class)->earlyMinutes());

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings', false)
                ->where('settings.meet_join_early_minutes', 2)
                ->where('meetJoinEarlyMinutes', 2));
    }

    public function test_meet_join_early_minutes_must_be_between_one_and_ten(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([0, 11, 999, -1] as $invalid) {
            $this->actingAs($admin)
                ->post('/admin/settings', [
                    'site_name' => 'NMF Tutors',
                    'meet_join_early_minutes' => $invalid,
                ])
                ->assertSessionHasErrors('meet_join_early_minutes');
        }

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 1,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertSame(1, app(PlatformSettingsService::class)->meetJoinEarlyMinutes());

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 10,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertSame(10, app(PlatformSettingsService::class)->meetJoinEarlyMinutes());
    }

    public function test_stored_out_of_range_early_minutes_are_clamped_when_read(): void
    {
        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Tutors',
            'meet_join_early_minutes' => 10,
        ]);

        PlatformSetting::query()->firstOrFail()->forceFill([
            'meet_join_early_minutes' => 120,
        ])->save();

        $this->assertSame(10, app(PlatformSettingsService::class)->meetJoinEarlyMinutes());

        PlatformSetting::query()->firstOrFail()->forceFill([
            'meet_join_early_minutes' => 0,
        ])->save();

        $this->assertSame(1, app(PlatformSettingsService::class)->meetJoinEarlyMinutes());
    }
}
