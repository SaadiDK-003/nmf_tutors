<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_homepage_is_reachable_for_guests(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_the_application_redirects_guests_from_dashboard_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
