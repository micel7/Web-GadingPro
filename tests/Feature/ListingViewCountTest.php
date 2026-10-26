<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingViewCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_totals_are_public_but_visitor_identity_stays_private(): void
    {
        $property = Property::factory()->create();
        $customer = User::factory()->create(['name' => 'Private Viewer Identity']);
        for ($i = 0; $i < 3; $i++) {
            PropertyView::create(['property_id' => $property->id, 'user_id' => $customer->id, 'viewed_at' => now()]);
        }
        $this->get('/')->assertOk()->assertSee('3 kali dilihat')->assertDontSee($customer->name);
        foreach (['admin', 'agent'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/properties')->assertOk()->assertSee('3 kali dilihat')->assertDontSee($customer->name);
            $this->get('/properties/'.$property->slug)->assertOk()->assertSee('3 kali dilihat');
        }
        $this->actingAs($customer)->get('/properties/'.$property->slug)->assertOk()->assertSee('4 kali dilihat');
        $this->actingAs($property->agent)->get('/agent/properties')->assertOk()->assertSee('4 kali dilihat');
        $this->actingAs($customer)->get('/properties')->assertOk()->assertSee('4 kali dilihat');
        $this->assertDatabaseCount('property_views', 4);
    }
}
