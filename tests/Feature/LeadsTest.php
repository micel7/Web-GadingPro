<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_visit_appears_only_in_owner_inbox_and_can_be_read(): void
    {
        $property = Property::factory()->create();
        $customer = User::factory()->create(['name' => 'Customer Leads Test']);
        $this->actingAs($customer)->get('/properties/'.$property->slug)->assertOk();
        $lead = PropertyView::firstOrFail();
        $this->actingAs($property->agent)->get('/agent/leads')->assertOk()
            ->assertSee('Customer Leads Test')->assertSee($property->title)->assertSee('Baru');
        $other = User::factory()->create(['role' => 'agent']);
        $this->actingAs($other)->get('/agent/leads')->assertOk()->assertDontSee('Customer Leads Test');
        $this->post('/agent/leads/'.$lead->id.'/read')->assertForbidden();
        $this->actingAs($property->agent)->post('/agent/leads/'.$lead->id.'/read')->assertRedirect();
        $this->assertNotNull($lead->fresh()->agent_read_at);
        $this->get('/agent/leads?filter=unread')->assertOk()->assertDontSee('Customer Leads Test');
    }

    public function test_non_agents_cannot_access_inbox_and_agent_visits_do_not_create_leads(): void
    {
        $property = Property::factory()->create();
        foreach (['customer', 'external_agent', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/agent/leads')->assertForbidden();
            $this->post('/agent/leads/read-all', ['last_id' => 1])->assertForbidden();
        }
        $this->actingAs($property->agent)->get('/properties/'.$property->slug)->assertOk();
        $this->assertDatabaseCount('property_views', 0);
    }

    public function test_read_all_leaves_other_agent_and_newer_visits_unread(): void
    {
        $property = Property::factory()->create();
        $customer = User::factory()->create();
        $first = PropertyView::create(['property_id' => $property->id, 'user_id' => $customer->id, 'viewed_at' => now()]);
        $newer = PropertyView::create(['property_id' => $property->id, 'user_id' => $customer->id, 'viewed_at' => now()]);
        $other = PropertyView::create(['property_id' => Property::factory()->create()->id, 'user_id' => $customer->id, 'viewed_at' => now()]);
        $this->actingAs($property->agent)->post('/agent/leads/read-all', ['last_id' => $first->id])->assertRedirect();
        $this->assertNotNull($first->fresh()->agent_read_at);
        $this->assertNull($newer->fresh()->agent_read_at);
        $this->assertNull($other->fresh()->agent_read_at);
        $this->get('/agent/dashboard')->assertOk()->assertSee('1 baru');
    }
    public function test_external_agent_visit_is_visible_to_owner_but_admin_cannot_read_history(): void
    {
        $property = Property::factory()->create();
        $visitor = User::factory()->create(['role' => 'external_agent', 'name' => 'External Visitor Only']);
        $this->actingAs($visitor)->get('/properties/'.$property->slug)->assertOk();
        $this->actingAs($property->agent)->get('/agent/leads')->assertOk()->assertSee($visitor->name);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertDontSee($visitor->name)->assertDontSee('Aktivitas view customer');
        $this->get('/admin/properties/'.$property->slug.'/views')->assertForbidden();
        $this->get('/agent/leads')->assertForbidden();
    }
}
