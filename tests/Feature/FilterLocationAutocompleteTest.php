<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterLocationAutocompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_letter_and_gu_show_real_location_choices(): void
    {
        $this->getJson('/locations?kind=filter&q=g')->assertOk();
        Property::factory()->create(['area' => 'Gunung Asri', 'city' => 'Surabaya']);
        $response = $this->getJson('/locations?kind=filter&q=gu')->assertOk();
        $names = array_map('mb_strtolower', array_column($response->json(), 'value'));
        $this->assertContains('gubeng', $names);
        $this->assertContains('gunung anyar', $names);
        $this->assertContains('gunung asri', $names);
        $this->assertLessThanOrEqual(15, count($names));
    }

    public function test_private_listing_location_is_not_exposed_and_old_api_still_works(): void
    {
        Property::factory()->create(['area' => 'SecretDistrictUnique', 'status' => 'draft']);
        $this->getJson('/locations?kind=filter&q=SecretDistrictUnique')->assertOk()->assertExactJson([]);
        $this->getJson('/locations?kind=area&q=Rungkut&city=Surabaya')->assertOk()->assertJsonFragment(['area' => 'Rungkut']);
        $this->get('/')->assertOk()->assertSee('role="combobox"', false)->assertSee('Pilihan lokasi');
    }
}
