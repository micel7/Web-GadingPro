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

    public function test_share_buttons_and_listing_are_available_to_guests(): void
    {
        $property = Property::factory()->create(['approval_status' => 'approved', 'title' => "Rumah O'Neil & keluarga"]);
        $url = route('properties.show', $property);
        $this->get('/')->assertOk()->assertSee('Bagikan listing')->assertSee('https://wa.me/?text=', false);
        $this->get($url)->assertOk()->assertSee($property->description)->assertSee($property->agent->email);
        $this->actingAs($property->agent)->get($url)->assertOk()->assertSee('Kirim teks saja ke WhatsApp')->assertSee('Salin tautan')->assertSee('value="'.route('agents.show', ['agent' => $property->agent->public_id]).'"', false);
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
        foreach (['APARTEMEN ORCHARD', 'Jual Apartemen', 'Pakuwon Indah - Surabaya', 'LT 27 LB 27', 'KT 1+1 KM 1', 'Dimensi 8 x 3', 'Listrik 1300', 'Rp 440.000.000', 'PPJB', 'Hadap Utara', 'Studio full furnish', 'Kevin GadingPro - 081233289310', 'GadingPro Surabaya', route('agents.show', ['agent' => $agent->public_id])] as $part) {
            $this->assertStringContainsString($part, $text);
        }
        $this->actingAs($agent)->get(route('properties.show', $property))
            ->assertOk()->assertSee('Bagikan foto')->assertSee('Unduh foto')->assertSee('Salin deskripsi');
        $property->land_dimensions = null;
        $property->facing = null;
        $this->assertStringNotContainsString('Dimensi ', $property->share_text);
        $this->assertStringNotContainsString('Hadap ', $property->share_text);
    }
    public function test_internal_sharer_replaces_contact_in_text_and_photo_without_listing_url(): void
    {
        $owner = User::factory()->create(['role' => 'agent', 'name' => 'Pemilik A']);
        $sharer = User::factory()->create(['role' => 'agent', 'name' => 'Pembagi B', 'phone' => '081234567890']);
        $property = Property::factory()->create(['agent_id' => $owner->id, 'approval_status' => 'approved', 'status' => 'active']);
        $this->actingAs($sharer);
        $text = $property->shareTextFor($sharer);
        $this->assertStringContainsString("Hubungi:\nPembagi B - 081234567890", $text);
        $this->assertStringContainsString(route('agents.show', ['agent' => $sharer->public_id]), $text);
        $this->assertStringNotContainsString('Pemilik A', $text);
        foreach (['listing-share', 'listing-photo-share'] as $component) {
            $html = Blade::render('<x-'.$component.' :property="$property" />', ['property' => $property]);
            $this->assertStringNotContainsString(route('properties.show', $property), $html);
            $this->assertStringContainsString('Pembagi B', $html);
            $this->assertStringNotContainsString('Pemilik A', $html);
        }
        foreach (['customer', 'external_agent'] as $role) {
            $viewer = User::factory()->create(['role' => $role]);
            $this->assertSame($owner->id, $property->sharingAgent($viewer)->id);
        }
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin GadingPro', 'phone' => '081111111111']);
        $this->assertSame($admin->id, $property->sharingAgent($admin)->id);
        $this->assertSame(route('contact'), $property->shareContactUrl($admin));
        $this->assertStringContainsString("Hubungi:\nAdmin GadingPro - 081111111111", $property->shareTextFor($admin));
        $this->assertSame($owner->id, $property->fresh()->agent_id);
        $this->get(route('agents.show', ['agent' => $sharer->public_id]))->assertOk();
        $this->get(route('agents.show', ['agent' => $viewer->public_id]))->assertNotFound();
    }
    public function test_public_profiles_use_random_tokens_and_numeric_ids_do_not_resolve(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $agent->public_id);
        $this->assertNotSame($agent->public_id, $other->public_id);
        $this->get('/agents/'.$agent->public_id)->assertOk()->assertSee($agent->name);
        $this->get('/agents/'.$agent->id)->assertNotFound();
        $this->get('/agents/'.str_repeat('0', 32))->assertNotFound();
        $this->assertSame((string) $agent->id, (string) $agent->getRouteKey());
    }

    public function test_share_payload_uses_cover_and_preserves_file_sharing_controls(): void
    {
        $property = Property::factory()->create(['approval_status' => 'approved', 'status' => 'active']);
        $property->images()->create(['path' => 'properties/cover.webp', 'is_cover' => true, 'sort_order' => 0]);
        $property->images()->create(['path' => 'properties/other.webp', 'is_cover' => false, 'sort_order' => 1]);
        $html = Blade::render('<x-listing-share :property="$property" />', ['property' => $property->fresh()]);
        $this->assertStringContainsString('cover.webp', $html);
        $this->assertStringNotContainsString('other.webp', $html);
        $this->assertStringContainsString('files: [this.file]', $html);
        $this->assertStringContainsString('Unduh foto cover', $html);
    }
}
