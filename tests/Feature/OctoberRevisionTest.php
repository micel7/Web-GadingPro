<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OctoberRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_fields_are_required_and_last_photo_cannot_be_removed(): void
    {
        $property = Property::factory()->create();
        $photo = $property->images()->create(['path' => 'seed/photo.png']);
        $data = $property->toArray();
        $this->actingAs($property->agent);
        foreach (['market_category', 'land_dimensions', 'facing', 'certificate', 'title', 'price', 'address', 'description'] as $field) {
            $invalid = $data;
            unset($invalid[$field]);
            $this->put('/agent/properties/'.$property->slug, $invalid)->assertSessionHasErrors($field);
        }
        $data['surroundings'] = null;
        $data['recommendation_category'] = null;
        $data['certificate'] = 'PPJB';
        $this->put('/agent/properties/'.$property->slug, $data)->assertSessionHasNoErrors();
        $this->assertSame('PPJB', $property->fresh()->certificate);
        $this->assertNull($property->fresh()->recommendation_category);
        $data['remove_images'] = [$photo->id];
        $this->put('/agent/properties/'.$property->slug, $data)->assertSessionHasErrors('images');
        $this->assertSame(1, $property->images()->count());
    }

    public function test_land_ignores_building_fields_and_legacy_certificate_is_supported(): void
    {
        $property = Property::factory()->create();
        $property->images()->create(['path' => 'seed/photo.png']);
        $data = $property->toArray();
        $data['property_type'] = 'Tanah';
        $data['certificate'] = 'SHMSRS';
        foreach (['bedrooms', 'bathrooms', 'building_area', 'floors', 'electricity', 'garage', 'carport', 'furnishing'] as $field) {
            unset($data[$field]);
        }
        $this->actingAs($property->agent)->put('/agent/properties/'.$property->slug, $data)->assertSessionHasNoErrors();
        $this->assertSame('SHMRS', $property->fresh()->certificate);
    }

    public function test_detail_order_password_visibility_and_install_page(): void
    {
        $property = Property::factory()->create();
        $this->actingAs($property->agent)->get('/properties/'.$property->slug)->assertOk()
            ->assertSeeInOrder(['Spesifikasi properti', 'LT / Luas tanah', 'LB / Luas bangunan', 'Lantai', 'Kamar tidur', 'Kamar mandi', 'Deskripsi properti']);
        $this->get('/mobile/install')->assertOk()->assertSee('Pasang aplikasi');
        $this->get('/profile')->assertOk()->assertSee('Tampilkan password');
        $this->get('/agent/dashboard')->assertOk()->assertSee('My Listing')->assertDontSee('Listing Jual')->assertDontSee('Listing Sewa');
    }
}
