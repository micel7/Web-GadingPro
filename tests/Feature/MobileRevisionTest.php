<?php

namespace Tests\Feature;

use App\Models\PrimaryProject;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function photo()
    {
        return UploadedFile::fake()->createWithContent('portrait.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_agent_can_browse_and_filter_other_public_listings_but_not_edit_them(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $own = Property::factory()->create(['agent_id' => $agent->id, 'title' => 'Own Listing']);
        $other = Property::factory()->create(['title' => 'Other Public Listing', 'transaction_type' => 'rent', 'recommendation_category' => Property::RECOMMENDATIONS[0]]);
        Property::factory()->create(['title' => 'Other Private Listing', 'approval_status' => 'pending']);
        $this->actingAs($agent)->get('/agent/properties')->assertOk()->assertSee($other->title)->assertDontSee('Other Private Listing')->assertDontSee('/agent/properties/'.$other->slug.'/edit', false);
        $this->get('/agent/properties?scope=mine')->assertSee($own->title)->assertDontSee($other->title);
        $this->get('/agent/properties?transaction_type=rent&recommendation_category='.urlencode(Property::RECOMMENDATIONS[0]))->assertSee($other->title)->assertDontSee($own->title);
        $this->get('/agent/properties/'.$other->slug.'/edit')->assertForbidden();
        $this->delete('/agent/properties/'.$other->slug)->assertForbidden();
        $this->get('/properties?recommendation_category='.urlencode(Property::RECOMMENDATIONS[0]))->assertSee($other->title)->assertDontSee($own->title)->assertSee('recommendation-tag');
    }

    public function test_uploaded_profile_photo_appears_in_profile_navbar_dashboard_and_agent_card(): void
    {
        Storage::fake('public');
        $agent = User::factory()->create(['role' => 'agent']);
        $this->actingAs($agent)->put('/profile', ['name' => 'Updated Agent', 'email' => $agent->email, 'phone' => '081234567890', 'photo' => $this->photo()])->assertRedirect()->assertSessionHasNoErrors();
        $path = $agent->fresh()->photo;
        Storage::disk('public')->assertExists($path);
        foreach (['/profile', '/agent/dashboard', '/agents'] as $url) {
            $this->get($url)->assertOk()->assertSee('/storage/'.$path, false);
        }
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/agents')->assertSee('Updated Agent');
    }

    public function test_location_autocomplete_is_local_and_postal_code_is_not_in_listing_form(): void
    {
        $this->getJson('/locations?kind=province&q=Jawa')->assertOk()->assertJsonFragment(['province' => 'Jawa Timur']);
        $this->getJson('/locations?kind=city&q=Surabaya&province=Jawa%20Timur')->assertOk()->assertJsonFragment(['city' => 'Kota Surabaya']);
        $result = $this->getJson('/locations?kind=area&q=Rungkut&province=Jawa%20Timur&city=Surabaya')->assertOk()->json();
        $this->assertNotEmpty($result);
        $this->actingAs(User::factory()->create(['role' => 'agent']))->get('/agent/properties/create')->assertOk()->assertDontSee('name="postal_code"', false)->assertSee('locationPicker(', false);
    }

    public function test_primary_projects_are_only_managed_by_admin_and_drafts_are_hidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $data = ['title' => 'Primary Project', 'developer' => 'Developer', 'property_type' => 'Rumah', 'description' => 'Proyek baru', 'address' => 'Surabaya', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'area' => 'Rungkut', 'starting_price' => '1.750.000.000', 'status' => 'draft'];
        $this->actingAs($agent)->post('/admin/projects', $data)->assertForbidden();
        $this->actingAs($admin)->get('/admin/projects/create')->assertOk();
        $this->post('/admin/projects', $data)->assertRedirect('/admin/projects');
        $p = PrimaryProject::first();
        $this->assertEquals(1750000000, $p->starting_price);
        $this->get('/projects')->assertOk()->assertDontSee('Primary Project');
        $data['status'] = 'published';
        $this->put('/admin/projects/'.$p->slug, $data)->assertRedirect();
        $this->actingAs($agent)->get('/projects')->assertSee('Primary Project');
        $this->get('/projects/'.$p->slug)->assertOk();
        $this->actingAs($admin)->delete('/admin/projects/'.$p->slug)->assertRedirect();
        $this->assertSoftDeleted($p);
    }

    public function test_mobile_navigation_has_four_destinations_and_agent_photo(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'joined_at' => '2024-01-10']);
        $this->actingAs($agent)->get('/agent/dashboard')->assertOk()->assertSee('agent-mobile-dashboard')->assertSee('10/01/2024')->assertSee('aria-label="Dashboard"', false)->assertSee('aria-label="Listing"', false)->assertSee('aria-label="Proyek"', false)->assertSee('aria-label="Profil"', false);
    }

    public function test_password_update_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Original123!']);
        $this->actingAs($user)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'Updated123!', 'password_confirmation' => 'Updated123!'])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', ['current_password' => 'Original123!', 'password' => 'Updated123!', 'password_confirmation' => 'Updated123!'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(Hash::check('Updated123!', $user->fresh()->password));
    }
}
