<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingRequirementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_details_require_login_and_customer_views_are_reported(): void
    {
        $p = Property::factory()->create();
        $u = User::factory()->create();
        $this->get('/properties/'.$p->slug)->assertRedirect('/login');
        $this->assertDatabaseCount('property_views', 0);
        $this->post('/login', [
            'email' => $u->email,
            'password' => 'password',
            'login_role' => 'customer',
        ])->assertRedirect('/properties/'.$p->slug);
        $this->get('/properties/'.$p->slug)
            ->assertOk()
            ->assertDontSee('<h2>Fasilitas</h2>', false);
        $this->get('/properties/'.$p->slug)->assertOk();
        $this->assertDatabaseCount('property_views', 2);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get('/admin/properties/'.$p->slug.'/views')
            ->assertForbidden();
        $this->get('/properties/'.$p->slug)->assertOk();
        $this->assertDatabaseCount('property_views', 2);
        $this->actingAs($p->agent)
            ->get('/admin/properties/'.$p->slug.'/views')
            ->assertForbidden();
    }

    public function test_home_orders_by_views_and_separates_agent_recommendations(): void
    {
        $older = Property::factory()->create([
            'title' => 'Popular older listing',
            'created_at' => now()->subDays(10),
        ]);
        $newer = Property::factory()->create([
            'title' => 'New special listing',
            'recommendation_category' => Property::RECOMMENDATIONS[0],
        ]);
        PropertyView::create([
            'property_id' => $older->id,
            'user_id' => User::factory()->create()->id,
            'viewed_at' => now(),
        ]);
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Listing terbaru.', 'Listing yang banyak dilihat.', 'Spesial rekomendasi.'])
            ->assertViewHas('featured', fn ($items) => $items->first()->id === $older->id)
            ->assertViewHas('latest', fn ($items) => $items->first()->id === $newer->id)
            ->assertSee(Property::RECOMMENDATIONS[0]);
    }

    public function test_sell_and_rent_pages_keep_fixed_transaction_filters(): void
    {
        $this->actingAs(User::factory()->create());
        Property::factory()->create([
            'title' => 'Sell exclusive listing',
            'transaction_type' => 'sell',
        ]);
        Property::factory()->create([
            'title' => 'Rent exclusive listing',
            'transaction_type' => 'rent',
        ]);
        $this->get('/listing-jual?transaction_type=rent')
            ->assertOk()
            ->assertSee('Sell exclusive listing')
            ->assertDontSee('Rent exclusive listing');
        $this->get('/listing-sewa?transaction_type=sell')
            ->assertOk()
            ->assertSee('Rent exclusive listing')
            ->assertDontSee('Sell exclusive listing');
        $this->get('/mobile/menu')
            ->assertOk()
            ->assertSee('Listing Jual')
            ->assertSee('Listing Sewa');
    }

    public function test_agent_changes_publish_without_reapproval_and_keep_existing_facilities(): void
    {
        $p = Property::factory()->create();
        $p->images()->create(['path' => 'seed/photo.png']);
        $facility = Facility::create(['name' => 'Kolam']);
        $p->facilities()->attach($facility);
        $data = $p->toArray();
        $data['recommendation_category'] = Property::RECOMMENDATIONS[2];
        $data['property_type'] = 'Tanah';
        $data['land_dimensions'] = '10 x 20 m';
        $data['facing'] = 'Timur';
        $data['surroundings'] = 'Kawasan Bisnis';
        $this->actingAs($p->agent)
            ->put('/agent/properties/'.$p->slug, $data)
            ->assertRedirect();
        $this->assertSame('approved', $p->fresh()->approval_status);
        $this->assertSame('10 x 20 m', $p->fresh()->land_dimensions);
        $this->assertDatabaseHas('property_facilities', [
            'property_id' => $p->id,
            'facility_id' => $facility->id,
        ]);
        $this->get('/properties/'.$p->slug)->assertOk();
        $this->get('/agent/properties/'.$p->slug.'/edit')
            ->assertOk()
            ->assertDontSee('name="facilities[]"', false);
    }

    public function test_omzet_validates_rental_term_and_completed_contract_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $data = [
            'agent_id' => $agent->id,
            'status' => 'proses',
            'transaction_type' => 'rent',
            'property_type' => 'Condotel',
            'address' => 'Surabaya',
            'deal_price' => 120000000,
            'fee_percent' => 5,
            'fee_amount' => 6000000,
        ];
        $this->actingAs($admin)
            ->post('/admin/revenues', $data)
            ->assertSessionHasErrors('rental_months');
        $data['rental_months'] = 12;
        $this->post('/admin/revenues', $data)->assertRedirect();
        $this->assertDatabaseCount('agent_revenues', 1);
        $data['status'] = 'selesai';
        $this->put('/admin/revenues/1', $data)->assertSessionHasErrors('contract_date');
        $data['contract_date'] = '2026-10-06';
        $this->put('/admin/revenues/1', $data)->assertRedirect();
        $this->get('/admin/revenues')->assertOk()->assertSee($agent->name);
        $this->actingAs($agent)->get('/admin/revenues')->assertForbidden();
    }

    public function test_join_date_and_roles_are_visible_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post('/admin/agents', [
                'name' => 'Agent Join',
                'email' => 'join@example.test',
                'password' => 'Secure123!',
            ])
            ->assertSessionHasErrors('joined_at');
        $this->post('/admin/agents', [
            'name' => 'Agent Join',
            'email' => 'join@example.test',
            'password' => 'Secure123!',
            'joined_at' => '2024-02-10',
        ])->assertRedirect();
        $this->get('/admin/agents')->assertOk()->assertSee('10/02/2024');
        $this->get('/admin/customers')->assertOk()->assertDontSee('Agent Join');
    }

    public function test_whatsapp_link_has_listing_context(): void
    {
        $p = Property::factory()->create();
        $p->agent->update(['phone' => '081234567890']);
        $this->actingAs(User::factory()->create())
            ->get('/properties/'.$p->slug)
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('Hubungi Agent via WhatsApp');
    }
}
