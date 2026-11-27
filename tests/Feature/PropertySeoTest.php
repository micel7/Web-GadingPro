<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertySeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_approved_properties_with_unique_metadata(): void
    {
        $property = Property::factory()->create(['approval_status' => 'approved', 'status' => 'active']);
        $this->get(route('properties.show', $property))->assertOk()
            ->assertSee('rel="canonical" href="'.route('properties.show', $property).'"', false)
            ->assertSee('index,follow,max-image-preview:large', false)
            ->assertSee('property="og:image"', false);
        $this->assertDatabaseCount('property_views', 0);
        $property->update(['approval_status' => 'pending']);
        $this->get(route('properties.show', $property))->assertNotFound();
        $property->update(['approval_status' => 'approved', 'status' => 'draft']);
        $this->get(route('properties.show', $property))->assertNotFound();
        $this->get('/agent/properties')->assertRedirect('/login');
        $this->get('/login')->assertSee('noindex,follow', false);
    }

    public function test_region_matches_city_and_district_and_has_separate_pagination(): void
    {
        $east = Property::factory()->count(11)->create([
            'city' => 'Kota Surabaya', 'area' => 'Rungkut', 'property_type' => 'Rumah',
            'approval_status' => 'approved', 'status' => 'active', 'transaction_type' => 'sell',
        ]);
        Property::factory()->create(['city' => 'Surabaya', 'area' => 'Sambikerep', 'title' => 'Rumah Barat Khusus']);
        Property::factory()->create(['city' => 'Sidoarjo', 'area' => 'Rungkut', 'title' => 'Rumah Kota Lain']);
        $this->get('/jual/rumah/surabaya-timur')->assertOk()
            ->assertSee('Rumah Dijual di Surabaya Timur')->assertDontSee('Rumah Barat Khusus')
            ->assertDontSee('Rumah Kota Lain')->assertViewHas('properties', fn ($p) => $p->total() === 11 && $p->count() === 10);
        $this->get('/jual/rumah/surabaya-timur?page=2')->assertOk()
            ->assertSee('href="'.url('/jual/rumah/surabaya-timur').'?page=2"', false);
        $this->get('/jual/rumah/surabaya-timur?page=3')->assertNotFound();
        $this->get('/jual/rumah/tidak-ada')->assertNotFound();
        $this->get('/sewa/rumah/surabaya-timur')->assertOk()->assertSee('noindex,follow', false);
        $this->get('/properties?keyword=Rumah')->assertOk()->assertSee('noindex,follow', false);
        $this->get('/listing-jual')->assertOk()->assertSee('index,follow,max-image-preview:large', false);
    }

    public function test_sitemap_contains_public_pages_and_excludes_unpublished_listings(): void
    {
        $property = Property::factory()->create(['approval_status' => 'approved', 'city' => 'Surabaya', 'area' => 'Rungkut']);
        $draft = Property::factory()->create(['status' => 'draft']);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertStreamedContent('<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>'.route('sitemap.listings', 1).'</loc></sitemap></sitemapindex>');
        $xml = $this->get('/sitemap-listings-1.xml')->assertOk()->streamedContent();
        $this->assertStringContainsString(route('properties.show', $property), $xml);
        $this->assertStringNotContainsString(route('properties.show', $draft), $xml);
        $this->assertStringContainsString(route('properties.location', ['jual', 'surabaya-timur']), $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->get('/sitemap-listings-2.xml')->assertNotFound();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'), false);
    }
}
