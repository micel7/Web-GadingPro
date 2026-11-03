<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Services\PropertySearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LandPriceBasisTest extends TestCase
{
    use RefreshDatabase;

    public function test_land_can_save_unit_price_and_show_total_in_detail_and_share(): void
    {
        $property = Property::factory()->create(['property_type' => 'Tanah']);
        $property->images()->create(['path' => 'seed/photo.png']);
        $data = array_merge($property->toArray(), ['price' => '5.000.000', 'price_basis' => 'per_m2', 'land_area' => 200]);
        $this->actingAs($property->agent)->put('/agent/properties/'.$property->slug, $data)->assertSessionHasNoErrors()->assertRedirect();
        $property->refresh();
        $this->assertSame('per_m2', $property->price_basis);
        $this->assertSame('5000000.00', $property->price);
        $this->assertSame('Rp 5.000.000 / m²', $property->price_label);
        $this->assertSame(1000000000.0, $property->estimated_total_price);
        $this->assertStringContainsString('Estimasi total Rp 1.000.000.000', $property->share_text);
        $this->get(route('properties.show', $property))->assertOk()->assertSee('Estimasi harga total:')->assertSee('Rp 1.000.000.000');
        $this->get('/agent/properties/'.$property->slug.'/edit')->assertOk()->assertSee('name="price_basis"', false)->assertSee('Satuan harga tanah');
        $data['land_area'] = 0;
        $this->put('/agent/properties/'.$property->slug, $data)->assertSessionHasErrors('land_area');
        $data['land_area'] = 200;
        $data['price_basis'] = 'invalid';
        $this->put('/agent/properties/'.$property->slug, $data)->assertSessionHasErrors('price_basis');
    }

    public function test_existing_totals_and_non_land_prices_remain_total_and_rental_units_are_explicit(): void
    {
        $property = Property::factory()->create(['price' => 1750000000, 'land_area' => 200]);
        $this->assertSame('total', $property->fresh()->price_basis);
        $this->assertSame('Rp 1.750.000.000', $property->price_label);
        $property->images()->create(['path' => 'seed/photo.png']);
        $data = array_merge($property->toArray(), ['price_basis' => 'per_m2']);
        $this->actingAs($property->agent)->put('/agent/properties/'.$property->slug, $data)->assertSessionHasNoErrors();
        $this->assertSame('total', $property->fresh()->price_basis);
        $property->forceFill(['property_type' => 'Tanah', 'price_basis' => 'per_m2', 'price' => 50000, 'transaction_type' => 'rent']);
        $this->assertSame('Rp 50.000 / m² / tahun', $property->price_label);
        $this->assertSame('Rp 10.000.000 / tahun', $property->estimated_total_price_label);
    }

    public function test_price_filters_and_sort_use_total_instead_of_unit_price(): void
    {
        $land = Property::factory()->create(['property_type' => 'Tanah', 'price_basis' => 'per_m2', 'price' => 5000000, 'land_area' => 200]);
        $middle = Property::factory()->create(['price' => 200000000]);
        $small = Property::factory()->create(['price' => 9000000]);
        $search = fn ($params) => app(PropertySearch::class)->apply(Request::create('/', 'GET', $params), Property::query())->pluck('id')->all();
        $this->assertSame([$small->id], $search(['max_price' => '10000000']));
        $this->assertSame([$land->id], $search(['min_price' => '900000000']));
        $this->assertSame([$small->id, $middle->id, $land->id], $search(['sort' => 'price_asc']));
        $this->assertSame([$land->id, $middle->id, $small->id], $search(['sort' => 'price_desc']));
    }
}
