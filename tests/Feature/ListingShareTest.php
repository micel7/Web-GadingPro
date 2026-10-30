<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ListingShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_share_buttons_render_public_link_and_guest_returns_to_listing_after_login(): void
    {
        $property = Property::factory()->create(['approval_status' => 'approved', 'title' => "Rumah O'Neil & keluarga"]);
        $url = route('properties.show', $property);
        $this->get('/')->assertOk()->assertSee('Bagikan listing')->assertSee('https://wa.me/?text=', false);
        $this->get($url)->assertRedirect('/login');
        $customer = User::factory()->create();
        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Bagikan ke WhatsApp')->assertSee('Salin tautan')->assertSee('value="'.$url.'"', false);
        $this->actingAs($property->agent)->get('/agent/properties')->assertOk()->assertSee('Bagikan listing');
    }

    public function test_unpublished_properties_have_no_share_button(): void
    {
        foreach ([['status' => 'draft', 'approval_status' => 'approved'], ['status' => 'inactive', 'approval_status' => 'approved'], ['status' => 'active', 'approval_status' => 'pending']] as $state) {
            $property = Property::factory()->create($state);
            $html = Blade::render('<x-listing-share :property="$property" />', ['property' => $property]);
            $this->assertStringNotContainsString('Bagikan', $html);
            $this->assertStringNotContainsString($property->slug, $html);
        }
    }
    public function test_share_text_contains_specs_description_agent_and_photo_controls(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Kevin GadingPro', 'phone' => '081233289310']);
        $property = Property::factory()->create([
            'agent_id' => $agent->id, 'approval_status' => 'approved',
            'title' => 'Apartemen Orchard', 'property_type' => 'Apartemen',
            'area' => 'Pakuwon Indah', 'city' => 'Surabaya',
            'land_area' => 27, 'building_area' => 27, 'bedrooms' => '1+1', 'bathrooms' => '1',
            'land_dimensions' => '8 x 3', 'electricity' => 1300,
            'price' => 440000000, 'certificate' => 'PPJB', 'facing' => 'Utara',
            'description' => "DIJUAL\nStudio full furnish",
        ]);
        $text = $property->share_text;
        foreach (['APARTEMEN ORCHARD', 'Jual Apartemen', 'Pakuwon Indah - Surabaya', 'LT 27 LB 27', 'KT 1+1 KM 1', 'Dimensi 8 x 3', 'Listrik 1300', 'Rp 440.000.000', 'PPJB', 'Hadap Utara', 'Studio full furnish', 'Kevin GadingPro - 081233289310', 'GadingPro Surabaya', route('agents.show', $agent)] as $part) {
            $this->assertStringContainsString($part, $text);
        }
        $this->actingAs($agent)->get(route('properties.show', $property))
            ->assertOk()->assertSee('Bagikan foto')->assertSee('Unduh foto')->assertSee('Salin deskripsi');
        $property->land_dimensions = null;
        $property->facing = null;
        $this->assertStringNotContainsString('Dimensi ', $property->share_text);
        $this->assertStringNotContainsString('Hadap ', $property->share_text);
    }
}
