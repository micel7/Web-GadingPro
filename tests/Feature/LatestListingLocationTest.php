<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LatestListingLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_sections_order_and_latest_excludes_hidden_listings(): void
    {
        Property::factory()->count(6)->create(['created_at' => now()->subDay()]);
        $newest = Property::factory()->create(['title' => 'Newest visible']);
        Property::factory()->create(['title' => 'Hidden draft', 'status' => 'draft']);
        Property::factory()->create(['title' => 'Hidden pending', 'approval_status' => 'pending']);
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Listing terbaru.', 'Listing yang banyak dilihat.', 'Spesial rekomendasi.'])
            ->assertDontSee('Kawasan tepat.')
            ->assertDontSee('Hidden draft')->assertDontSee('Hidden pending')
            ->assertViewHas('latest', fn ($items) => $items->count() === 5 && $items->first()->id === $newest->id);
    }

    public function test_location_is_free_text_and_matches_partial_listing_locations(): void
    {
        Property::factory()->create(['title' => 'Target property', 'area' => 'Mulyorejo', 'city' => 'Surabaya']);
        Property::factory()->create(['title' => 'Another property', 'area' => 'Waru', 'city' => 'Sidoarjo']);
        $this->actingAs(User::factory()->create())->get('/properties?location=Mulyo')->assertOk()
            ->assertSee('Target property')->assertDontSee('Another property')
            ->assertSee('value="Mulyo"', false)->assertSee('Ketik kecamatan, kota, atau kawasan');
        $this->get('/properties?location=Sido')->assertOk()->assertSee('Another property')->assertDontSee('Target property');
    }
}
