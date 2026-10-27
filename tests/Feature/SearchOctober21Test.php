<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchOctober21Test extends TestCase
{
    use RefreshDatabase;

    public function test_keywords_match_title_description_and_full_code_exactly(): void
    {
        Property::factory()->create(['title' => 'Rumah 2 kamar tidur', 'description' => 'Hunian nyaman', 'listing_code' => 'GPSBY-000032']);
        Property::factory()->create(['title' => 'Rumah taman luas', 'description' => 'Tersedia 2 kamar mandi', 'listing_code' => 'GPSBY-000033']);
        Property::factory()->create(['title' => 'Office pusat kota', 'description' => 'Siap pakai', 'listing_code' => 'GPSBY-000002', 'area' => 'Kawasan 2']);
        foreach (['customer', 'agent'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $path = $role === 'agent' ? '/agent/properties' : '/properties';
            $this->get($path.'?keyword=2')->assertOk()
                ->assertSee('Rumah 2 kamar tidur')->assertSee('Rumah taman luas')->assertDontSee('Office pusat kota');
            $this->get($path.'?keyword=GPSBY-000002')->assertOk()->assertSee('Office pusat kota')->assertDontSee('Rumah 2 kamar tidur')->assertDontSee('Rumah taman luas');
            $this->get($path.'?keyword=Tersedia')->assertOk()->assertSee('Rumah taman luas')->assertDontSee('Rumah 2 kamar tidur');
        }
    }

    public function test_guest_must_login_and_filter_query_is_preserved(): void
    {
        foreach (['/properties', '/listing-jual', '/listing-sewa'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $url = '/properties?max_price=100000000000&location=Rungkut';
        $this->get($url)->assertRedirect('/login');
        $customer = User::factory()->create();
        $this->post('/login', ['email' => $customer->email, 'password' => 'password', 'login_role' => 'customer'])
            ->assertRedirect('/properties?location=Rungkut&max_price=100000000000');
    }

    public function test_complete_districts_and_manual_prices_are_in_shared_filter(): void
    {
        $this->get('/')->assertOk()->assertSee('Ketik kecamatan, kota, atau kawasan')
            ->assertSee('Harga min. (Rp)')->assertSee('Harga maks. (Rp)')
            ->assertDontSee('ANGGARAN MAKSIMAL');
        $this->actingAs(User::factory()->create(['role' => 'agent']))
            ->get('/agent/dashboard')->assertOk()->assertSee('Harga maks. (Rp)')->assertSee('Ketik kecamatan, kota, atau kawasan');
        Property::factory()->create(['status' => 'sold']);
        Property::factory()->create(['status' => 'rented']);
        Property::factory()->create(['status' => 'active']);
        $this->get('/properties?status=completed')->assertOk()->assertSee('2 properti');
    }
    public function test_contact_lists_only_the_two_offices(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('GadingPro Surabaya Barat')
            ->assertSee('Galaxy Bumi Permai')
            ->assertSee('Ruko London AA6 No. 21')
            ->assertSee('0895-0816-6577')
            ->assertDontSee('Alamat kantor dan kontak resmi cabang belum diisi');
    }
    public function test_complete_code_is_exact_and_never_matches_description_or_hidden_listing(): void
    {
        $target = Property::factory()->create(['listing_code' => 'GPSBY-000027', 'title' => 'Exact target']);
        Property::factory()->create(['listing_code' => 'GPSBY-000127', 'title' => 'Code in description', 'description' => 'Referensi GPSBY-000027 dan telepon 081227']);
        Property::factory()->create(['listing_code' => 'GPSBY-000028', 'status' => 'draft', 'title' => 'Private hidden code']);
        foreach (['customer', 'agent'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $path = $role === 'agent' ? '/agent/properties' : '/properties';
            foreach (['GPSBY-000027', 'gpsby-000027', ' GPSBY-000027 '] as $keyword) {
                $this->get($path.'?keyword='.urlencode($keyword))->assertOk()
                    ->assertSee($target->title)->assertDontSee('Code in description');
            }
            $this->get($path.'?keyword=GPSBY-000028')->assertOk()->assertDontSee('Private hidden code');
        }
    }
}
