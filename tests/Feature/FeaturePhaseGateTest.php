<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeaturePhaseGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_one_hides_phase_three_routes(): void
    {
        config([
            'nmf.feature_phase' => 1,
            'nmf.public_site_enabled' => false,
        ]);

        $admin = User::factory()->admin()->create();

        $this->get('/register/teacher')->assertRedirect('/login');

        $this->actingAs($admin)
            ->get('/assignments')
            ->assertRedirect('/dashboard');

        $this->actingAs($admin)
            ->get('/admin/teacher-applications')
            ->assertRedirect('/dashboard');

        $this->actingAs($admin)
            ->get('/support')
            ->assertRedirect('/dashboard');

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();
    }

    public function test_phase_two_enables_public_site_when_flag_on(): void
    {
        config([
            'nmf.feature_phase' => 2,
            'nmf.public_site_enabled' => true,
        ]);

        $this->get('/')->assertOk();
    }

    public function test_phase_one_keeps_public_site_closed_even_if_flag_on(): void
    {
        config([
            'nmf.feature_phase' => 1,
            'nmf.public_site_enabled' => true,
        ]);

        $this->get('/')->assertRedirect('/login');
        $this->get('/blog')->assertRedirect('/login');
    }
}
