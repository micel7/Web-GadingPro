<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_details_are_public_and_indexable_without_login(): void
    {
        $property = Property::factory()->create([
            'approval_status' => 'approved', 'description' => 'Deskripsi lengkap khusus akun',
            'address' => 'Alamat lengkap khusus akun',
        ]);
        $this->get(route('properties.show', $property))->assertOk()
            ->assertSee($property->title)->assertSee($property->price_label)
            ->assertSee('index,follow,max-image-preview:large', false)
            ->assertSee($property->description)->assertSee($property->address)
            ->assertSee($property->agent->email);
        $this->assertDatabaseCount('property_views', 0);
    }

    public function test_registration_returns_to_the_selected_listing_and_displays_details(): void
    {
        $property = Property::factory()->create(['description' => 'Isi lengkap apartemen']);
        $this->get(route('properties.continue', ['property' => $property->slug]))
            ->assertRedirect(route('register'));
        $this->post('/register', ['name' => 'Pembeli Baru', 'email' => 'buyer@example.test',
            'password' => 'Example123', 'password_confirmation' => 'Example123'])
            ->assertRedirect(route('properties.show', $property));
        $this->get(route('properties.show', $property))->assertOk()
            ->assertSee($property->description)->assertSee($property->agent->email);
        $this->assertDatabaseCount('property_views', 1);
    }

    public function test_login_and_registration_form_switch_keep_the_selected_listing(): void
    {
        $property = Property::factory()->create();
        $buyer = User::factory()->create();
        $this->get(route('properties.continue', ['property' => $property->slug, 'mode' => 'login']))
            ->assertRedirect(route('login'));
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $buyer->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $buyer->email, 'password' => 'password'])
            ->assertRedirect(route('properties.show', $property));
        $this->get(route('properties.continue', ['property' => $property->slug]))
            ->assertRedirect(route('properties.show', $property));
    }

    public function test_unpublished_listing_cannot_start_the_login_flow(): void
    {
        $property = Property::factory()->create(['status' => 'draft']);
        $this->get(route('properties.continue', ['property' => $property->slug]))->assertNotFound();
        $this->assertNull(session('url.intended'));
    }
}
