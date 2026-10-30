<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminPasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_issue_single_use_reset_without_email_and_old_sessions_are_removed(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'agent', 'remember_token' => 'old-remember']);
        $oldPassword = $user->password;
        $this->get('/forgot-password')->assertOk()->assertSee('6289677228118')->assertDontSee('Kirim tautan reset');
        $response = $this->actingAs($admin)->post('/admin/users/'.$user->id.'/password-reset-link', [
            'identity_verified' => 1, 'current_password' => 'password',
        ]);
        $response->assertOk()->assertViewHas('target', fn ($target) => $target->id === $user->id);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $url = $response->viewData('resetUrl');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $token = basename(parse_url($url, PHP_URL_PATH));
        $stored = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotSame($token, $stored->token);
        $this->assertSame($oldPassword, $user->fresh()->password);
        Notification::assertNothingSent();
        $this->post('/admin/users/'.$user->id.'/password-reset-link', ['identity_verified' => 1, 'current_password' => 'password'])->assertSessionHasErrors('reset_link');
        Auth::logout();
        $this->flushSession();
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'old-user-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $payload = ['token' => $token, 'email' => $query['email'], 'password' => 'NewExample123', 'password_confirmation' => 'NewExample123'];
        $this->post('/reset-password', $payload)->assertRedirect('/login')->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewExample123', $user->fresh()->password));
        $this->assertNotSame('old-remember', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-user-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
    }

    public function test_only_admin_can_generate_links_and_expired_or_replaced_tokens_fail(): void
    {
        $user = User::factory()->create();
        $url = '/admin/users/'.$user->id.'/password-reset-link';
        $data = ['identity_verified' => 1, 'current_password' => 'password'];
        $this->postJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'agent']))->post($url, $data)->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post($url, ['current_password' => 'password'])->assertSessionHasErrors('identity_verified');
        $this->post($url, ['identity_verified' => 1, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/admin/users/'.$admin->id.'/password-reset-link', $data)->assertForbidden();
        $first = $this->post($url, $data)->assertOk()->viewData('resetUrl');
        $this->travel(61)->seconds();
        $second = $this->post($url, $data)->assertOk()->viewData('resetUrl');
        Auth::logout();
        $this->flushSession();
        $payload = ['email' => $user->email, 'password' => 'NewExample123', 'password_confirmation' => 'NewExample123'];
        $this->post('/reset-password', $payload + ['token' => basename(parse_url($first, PHP_URL_PATH))])->assertSessionHasErrors('email');
        $this->travel(31)->minutes();
        $this->post('/reset-password', $payload + ['token' => basename(parse_url($second, PHP_URL_PATH))])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->travelBack();
    }
}
