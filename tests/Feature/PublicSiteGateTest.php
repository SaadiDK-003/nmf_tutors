<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_login_when_public_site_disabled(): void
    {
        config([
            'nmf.feature_phase' => 2,
            'nmf.public_site_enabled' => false,
        ]);

        $this->get('/')
            ->assertRedirect('/login');
    }

    public function test_authenticated_root_redirects_to_dashboard_when_public_site_disabled(): void
    {
        config([
            'nmf.feature_phase' => 2,
            'nmf.public_site_enabled' => false,
        ]);

        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/dashboard');
    }

    public function test_public_pages_redirect_when_disabled(): void
    {
        config([
            'nmf.feature_phase' => 2,
            'nmf.public_site_enabled' => false,
        ]);

        $this->get('/tutors')->assertRedirect('/login');
        $this->get('/blog')->assertRedirect('/login');
        $this->get('/contact')->assertRedirect('/login');
        $this->get('/faqs')->assertRedirect('/login');
    }

    public function test_root_shows_public_home_when_enabled(): void
    {
        config([
            'nmf.feature_phase' => 2,
            'nmf.public_site_enabled' => true,
        ]);
        $this->seed(CmsContentSeeder::class);

        $this->get('/')
            ->assertOk();
    }
}
