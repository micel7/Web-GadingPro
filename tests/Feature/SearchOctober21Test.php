<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchOctober21Test extends TestCase
{
    use RefreshDatabase;

    public function test_numeric_code_is_exact_and_description_contact_is_not_searched(): void
    {
        $target = Property::factory()->create(['listing_code' => 'GPSBY-000027', 'title' => 'Properti target']);
        Property::factory()->create(['listing_code' => 'GPSBY-000127', 'title' => 'Properti lain', 'description' => 'Hubungi 081227999']);
        $this->actingAs(User::factory()->create());
        foreach (['27', '000027', 'GPSBY-000027'] as $keyword) {
            $this->get('/properties?keyword='.urlencode($keyword))->assertOk()
                ->assertSee($target->title)->assertDontSee('Properti lain')->assertSee('1 properti');
        }
        $this->get('/properties?keyword=Hubungi')->assertOk()->assertSee('0 properti');
        $this->get('/properties?keyword=SHM')->assertOk()->assertSee('2 properti');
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
}
