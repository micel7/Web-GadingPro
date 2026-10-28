<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_status_requires_login_and_returns_current_account_without_caching(): void
    {
        $this->getJson('/session-status')->assertUnauthorized();
        $agent = User::factory()->create(['role' => 'agent']);
        $response = $this->actingAs($agent)->getJson('/session-status');
        $response->assertOk()->assertJsonPath('account', (string) $agent->id);
        $this->assertNotEmpty($response->json('csrf_token'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get('/agent/properties/create')->assertOk()->assertSee('/session-status', false);
    }
}
