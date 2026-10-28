<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Services\PropertySearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ApartmentBathroomsTest extends TestCase
{
    use RefreshDatabase;

    public function test_apartment_can_save_additional_bathrooms_without_land_dimensions_or_facing(): void
    {
        $property = Property::factory()->create();
        $property->images()->create(['path' => 'seed/photo.png']);
        $data = array_merge($property->toArray(), [
            'property_type' => 'Apartemen',
            'bathrooms' => '2 + 1',
            'bedrooms' => '3 + 1',
            'land_dimensions' => '',
            'facing' => '',
        ]);
        $this->actingAs($property->agent)
            ->put('/agent/properties/'.$property->slug, $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('2+1', $property->fresh()->bathrooms);
        $this->assertSame('3+1', $property->fresh()->bedrooms);
        $this->assertNull($property->fresh()->facing);
        $this->assertNull($property->fresh()->land_dimensions);
        $this->get('/properties/'.$property->slug)->assertOk()->assertSee('2+1');

        $data['property_type'] = 'Rumah';
        $this->put('/agent/properties/'.$property->slug, $data)
            ->assertSessionHasErrors('facing');
        $data['facing'] = 'Timur';
        $this->put('/agent/properties/'.$property->slug, $data)->assertSessionHasNoErrors();
        $data['property_type'] = 'Apartemen';
        $data['bathrooms'] = 'dua';
        $this->put('/agent/properties/'.$property->slug, $data)
            ->assertSessionHasErrors('bathrooms');
    }

    public function test_minimum_bathrooms_filter_counts_additional_bathrooms(): void
    {
        $combined = Property::factory()->create(['bathrooms' => '2+1', 'bedrooms' => '3+1']);
        Property::factory()->create(['bathrooms' => '2', 'bedrooms' => '3']);
        $result = app(PropertySearch::class)->apply(Request::create('/', 'GET', ['bathrooms' => 3]), Property::query())->pluck('id')->all();
        $this->assertSame([$combined->id], $result);
        $bedrooms = app(PropertySearch::class)->apply(Request::create('/', 'GET', ['bedrooms' => 4]), Property::query())->pluck('id')->all();
        $this->assertSame([$combined->id], $bedrooms);
    }
}
