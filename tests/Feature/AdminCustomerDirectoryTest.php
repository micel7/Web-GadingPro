<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_directory_excludes_internal_accounts_but_agent_directory_remains(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Internal Admin Only']);
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Internal Agent Only']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Buyer Listed']);
        $external = User::factory()->create(['role' => 'external_agent', 'name' => 'External Listed']);
        $this->actingAs($admin)->get('/admin/customers')->assertOk()
            ->assertSee($customer->name)->assertSee($external->name)
            ->assertDontSee($agent->name)->assertDontSee('Bergabung GadingPro')
            ->assertViewHas('users', fn ($users) => $users->total() === 2);
        $this->get('/admin/agents')->assertOk()->assertSee($agent->name)->assertSee('Bergabung GadingPro')
            ->assertDontSee($customer->name)->assertDontSee($external->name);
    }
}
