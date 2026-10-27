<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PwaRememberLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_remember_login_restores_account_after_session_is_cleared(): void
    {
        $user = User::factory()->create();
        $name = Auth::guard()->getRecallerName();
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1']);
        $response->assertRedirect('/')->assertCookie($name);
        $cookie = $response->getCookie($name, false);
        $this->assertGreaterThan(time(), $cookie->getExpiresTime());
        $this->assertNotEmpty($user->fresh()->remember_token);
        $this->flushSession();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($name, $cookie->getValue())->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::guard()->viaRemember());
        $this->post('/logout')->assertRedirect('/')->assertCookieExpired($name);
    }

    public function test_normal_browser_login_without_remember_has_no_recaller_cookie(): void
    {
        $user = User::factory()->create();
        $name = Auth::guard()->getRecallerName();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/')->assertCookieMissing($name);
        $this->get('/profile')->assertOk();
    }
}
