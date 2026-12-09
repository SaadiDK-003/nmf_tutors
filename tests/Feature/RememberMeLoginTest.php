<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RememberMeLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_remember_sets_remember_cookie_and_token(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'remember@nmf.test',
            'password' => 'password',
            'must_change_password' => false,
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'email' => 'remember@nmf.test',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $cookieName = Auth::guard('web')->getRecallerName();
        $response->assertCookie($cookieName);

        $user->refresh();
        $this->assertNotEmpty($user->remember_token);
    }

    public function test_login_without_remember_does_not_set_remember_cookie(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'noremember@nmf.test',
            'password' => 'password',
            'must_change_password' => false,
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'email' => 'noremember@nmf.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $cookieName = Auth::guard('web')->getRecallerName();
        $response->assertCookieMissing($cookieName);
    }

    public function test_session_cookie_is_browser_session_scoped_when_expire_on_close_is_true(): void
    {
        config(['session.expire_on_close' => true]);

        $user = User::factory()->teacher()->create([
            'email' => 'sessionpersist@nmf.test',
            'password' => 'password',
            'must_change_password' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'sessionpersist@nmf.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $sessionCookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime(), 'Session cookie must die when the browser closes');
    }

    public function test_logout_with_remember_cookie_present_forgets_recaller(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'logoutremember@nmf.test',
            'password' => 'password',
            'must_change_password' => false,
        ]);

        $login = $this->post('/login', [
            'email' => 'logoutremember@nmf.test',
            'password' => 'password',
            'remember' => '1',
        ]);
        $login->assertRedirect('/dashboard');

        $cookieName = Auth::guard('web')->getRecallerName();
        $rememberCookie = $login->getCookie($cookieName);
        $this->assertNotNull($rememberCookie);

        $logout = $this->withCookie($cookieName, $rememberCookie->getValue())
            ->post('/logout');
        $logout->assertRedirect('/login');

        $forgotten = $logout->getCookie($cookieName);
        $this->assertNotNull($forgotten);
        $this->assertTrue($forgotten->getExpiresTime() < time(), 'Remember cookie should be expired/cleared on logout');
    }

    public function test_remember_cookie_reauthenticates_after_session_flush(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'persist@nmf.test',
            'password' => 'password',
            'must_change_password' => false,
        ]);

        $login = $this->post('/login', [
            'email' => 'persist@nmf.test',
            'password' => 'password',
            'remember' => '1',
        ]);

        $login->assertRedirect('/dashboard');

        $cookieName = Auth::guard('web')->getRecallerName();
        $rememberCookie = $login->getCookie($cookieName);
        $this->assertNotNull($rememberCookie);

        // Simulate browser reopen: session gone, remember cookie still present.
        // Do NOT Auth::logout() — that intentionally forgets the recaller cookie.
        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($cookieName, $rememberCookie->getValue())
            ->get('/dashboard')
            ->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::viaRemember());
    }
}
