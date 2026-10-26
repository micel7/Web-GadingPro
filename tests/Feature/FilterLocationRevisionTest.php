<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterLocationRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_options_only_include_visible_listings_and_reset_keeps_catalog(): void
    {
        Property::factory()->create(['area' => 'Rungkut', 'city' => 'Surabaya', 'approval_status' => 'approved']);
        Property::factory()->create(['area' => 'Hidden district', 'approval_status' => 'pending']);
        $this->actingAs(\App\Models\User::factory()->create());
        foreach (['/listing-jual', '/listing-sewa', '/properties'] as $path) {
            $this->get($path.'?keyword=missing&location=Rungkut&page=2')
                ->assertOk()
                ->assertSee('Rungkut')
                ->assertDontSee('Kota / kabupaten: Surabaya')
                ->assertDontSee('Hidden district')
                ->assertSee('href="'.url($path).'"', false);
        }
        $this->get('/properties?location=Rungkut')->assertOk()->assertSee('1 properti');
        $this->get('/')->assertOk()->assertSee('Ketik kecamatan, kota, atau kawasan')->assertSee('Rungkut');
        $this->get('/properties?min_price=1750000000&max_price=100000000000')
            ->assertOk()
            ->assertSee('value="1.750.000.000"', false)
            ->assertSee('value="100.000.000.000"', false)
            ->assertSee('value="100000000000"', false);
    }
}
