<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftTabTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_tab_shows_only_own_server_drafts_and_device_recovery(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        Property::factory()->create(['agent_id' => $agent->id, 'status' => 'draft', 'title' => 'Own draft listing']);
        Property::factory()->create(['agent_id' => $agent->id, 'status' => 'active', 'title' => 'Published listing']);
        Property::factory()->create(['status' => 'draft', 'title' => 'Private other draft']);
        $this->actingAs($agent)->get('/agent/properties?scope=draft')
            ->assertOk()
            ->assertSee('Own draft listing')
            ->assertSee('Draft perangkat ini')
            ->assertSee('Draft tersimpan di server')
            ->assertDontSee('Published listing')
            ->assertDontSee('Private other draft');
        $this->get('/agent/properties')->assertOk()
            ->assertSee('+ Tambah listing')
            ->assertDontSee('Draft perangkat ini');
        $this->get('/agent/properties?scope=mine')->assertOk()
            ->assertDontSee('Draft perangkat ini');
    }
}
