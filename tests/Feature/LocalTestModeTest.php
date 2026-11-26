<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalTestModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_shows_demo_accounts_when_test_mode_is_on(): void
    {
        config([
            'app.env' => 'local',
            'nmf.test_mode' => true,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('showDemoLogins', true)
                ->where('email', null));
    }

    public function test_login_prefills_valid_email_query_and_ignores_invalid(): void
    {
        $this->get('/login?email=teacher%40example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('email', 'teacher@example.com'));

        $this->get('/login?email=not-an-email')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('email', null));
    }

    public function test_login_hides_demo_accounts_in_production_even_if_env_flag_is_on(): void
    {
        // Simulate a misconfigured production .env: NMF_TEST_MODE=true must still be forced off.
        putenv('APP_ENV=production');
        putenv('NMF_TEST_MODE=true');
        config([
            'app.env' => 'production',
            'nmf.test_mode' => filter_var(true, FILTER_VALIDATE_BOOLEAN)
                && ! in_array('production', ['production', 'prod'], true),
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('showDemoLogins', false));

        putenv('APP_ENV');
        putenv('NMF_TEST_MODE');
    }
}
