<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    private function agent(): User
    {
        return User::factory()->create(['role' => 'agent']);
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 30);
    }

    private function payload(): array
    {
        return [
            'market_category' => Property::CATEGORYPROPERTY[0],
            'recommendation_category' => Property::RECOMMENDATIONS[0],
            'land_dimensions' => '9 x 20 m',
            'facing' => Property::FACINGS[0],
            'title' => 'Rumah baru Citraland',
            'description' => 'Hunian keluarga dengan taman dan akses strategis.',
            'transaction_type' => 'sell',
            'property_type' => 'Rumah',
            'price' => 2100000000,
            'address' => 'Jl. Citraland 12',
            'area' => 'Citraland',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'postal_code' => '60219',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'land_area' => 180,
            'building_area' => 200,
            'floors' => 2,
            'electricity' => 3500,
            'certificate' => 'SHM',
            'furnishing' => 'Unfurnished',
            'garage' => 1,
            'carport' => 1,
            'status' => 'active',
        ];
    }

    public function test_seed_and_all_public_pages_render(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 16);
        $this->assertDatabaseCount('properties', 24);
        $this->assertDatabaseCount('property_images', 72);
        foreach (
            [
                '/',
                '/agents',
                '/about',
                '/contact',
                '/login',
                '/register',
                '/forgot-password',
            ] as $url
        ) {
            $this->get($url)->assertOk();
        }
        $this->get('/properties')->assertRedirect('/login');
        $this->actingAs(User::where('role', 'customer')->first())
            ->get('/properties/'.Property::where('status', 'active')->first()->slug)
            ->assertOk();
        $this->get('/agents/'.User::where('role', 'agent')->first()->id)->assertOk();
    }

    public function test_registration_cannot_escalate_role(): void
    {
        $this->post('/register', [
            'name' => 'Customer',
            'email' => 'buyer@example.test',
            'password' => 'Secure123!',
            'password_confirmation' => 'Secure123!',
            'role' => 'admin',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'buyer@example.test', 'role' => 'customer']);
    }

    public function test_login_redirects_each_role(): void
    {
        foreach (['admin', 'agent', 'customer'] as $role) {
            $u = User::factory()->create(['role' => $role, 'password' => 'Secure123!']);
            $this->post('/login', [
                'email' => $u->email,
                'password' => 'Secure123!',
            ])->assertRedirect($role === 'customer' ? '/' : '/'.$role.'/dashboard');
            $this->post('/logout')->assertRedirect('/');
        }
    }

    public function test_login_rate_limit(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', [
                'email' => 'bad@example.test',
                'password' => 'wrong',
            ]);
        }
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }

    public function test_customer_and_agent_cannot_enter_admin_area(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())
            ->get('/agent/dashboard')
            ->assertForbidden();
        $this->actingAs($this->agent())->get('/admin/dashboard')->assertForbidden();
    }

    public function test_agent_cannot_edit_update_or_delete_another_agents_listing(): void
    {
        $p = Property::factory()->create();
        $this->actingAs($this->agent());
        $this->get('/agent/properties/'.$p->slug.'/edit')->assertForbidden();
        $this->put('/agent/properties/'.$p->slug, $this->payload())->assertForbidden();
        $this->delete('/agent/properties/'.$p->slug)->assertForbidden();
        $this->assertDatabaseHas('properties', ['id' => $p->id]);
    }

    public function test_agent_can_create_edit_and_delete_own_property_with_images(): void
    {
        Storage::fake('public');
        $agent = $this->agent();
        $facility = Facility::create(['name' => 'Taman']);
        $data = $this->payload() + [
            'images' => [$this->image('front.png'), $this->image('room.png')],
            'cover_index' => 1,
            'facilities' => [$facility->id],
            'is_featured' => 1,
        ];
        $this->actingAs($agent)
            ->post('/agent/properties', $data)
            ->assertRedirect('/agent/properties');
        $p = Property::first();
        $this->assertSame($agent->id, $p->agent_id);
        $this->assertSame('GPSBY-000001', $p->listing_code);
        $this->assertFalse($p->is_featured);
        $this->assertCount(2, $p->images);
        $cover = $p->images()->where('is_cover', true)->first();
        Storage::disk('public')->assertExists($cover->path);
        $this->get('/agent/properties/'.$p->slug.'/edit')->assertOk();
        $this->put(
            '/agent/properties/'.$p->slug,
            array_replace($this->payload(), [
                'title' => 'Judul diperbarui',
                'cover_image_id' => $p->images->last()->id,
            ]),
        )->assertRedirect();
        $this->assertDatabaseHas('properties', ['id' => $p->id, 'title' => 'Judul diperbarui']);
        $paths = $p->images->pluck('path');
        $this->delete('/agent/properties/'.$p->slug)->assertRedirect();
        $this->assertDatabaseMissing('properties', ['id' => $p->id]);
        foreach ($paths as $file) {
            Storage::disk('public')->assertMissing($file);
        }
    }

    public function test_admin_reviews_instead_of_managing_listings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $p = Property::factory()->create(['approval_status' => 'pending']);
        $this->actingAs($admin)
            ->get('/admin/properties/'.$p->slug.'/preview')
            ->assertOk();
        $this->get('/admin/properties/create')->assertNotFound();
        $this->put('/admin/properties/'.$p->slug, $this->payload())->assertNotFound();
        $this->post('/admin/properties/'.$p->slug.'/review', [
            'approval_status' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $p->fresh()->approval_status);
        $this->post('/admin/properties/'.$p->slug.'/review', [
            'approval_status' => 'rejected',
            'approval_note' => 'Lengkapi foto',
        ])->assertRedirect();
        $this->get('/properties')->assertDontSee($p->title);
        $this->actingAs($p->agent)
            ->post('/admin/properties/'.$p->slug.'/review', ['approval_status' => 'approved'])
            ->assertForbidden();
    }

    public function test_private_statuses_are_hidden(): void
    {
        $p = Property::factory()->create(['status' => 'draft', 'title' => 'Private draft']);
        $this->actingAs(User::factory()->create())
            ->get('/properties/'.$p->slug)
            ->assertNotFound();
        $this->get('/properties')->assertDontSee('Private draft');
        $p->update(['status' => 'inactive']);
        $this->get('/properties/'.$p->slug)->assertNotFound();
    }

    public function test_filters_sorting_and_pagination_keep_query(): void
    {
        $this->actingAs(User::factory()->create());
        Property::factory()
            ->count(12)
            ->create(['area' => 'Darmo', 'price' => 2000000000]);
        $target = Property::factory()->create([
            'area' => 'Citraland',
            'price' => 900000000,
            'title' => 'Target listing',
        ]);
        $this->get(
            '/properties?location=Citraland&max_price=1000000000&bedrooms=3&certificate=SHM&sort=price_asc',
        )
            ->assertOk()
            ->assertSee('Target listing')
            ->assertDontSee('Darmo, Surabaya');
        $this->get('/properties?location=Darmo&sort=price_desc')
            ->assertOk()
            ->assertSee('location=Darmo', false);
        $this->get('/properties?min_price=-1')->assertSessionHasErrors('min_price');
    }

    public function test_favorites_are_idempotent_and_private(): void
    {
        $p = Property::factory()->create();
        $u = User::factory()->create();
        $this->actingAs($u)
            ->post('/favorites/'.$p->slug)
            ->assertRedirect();
        $this->post('/favorites/'.$p->slug)->assertRedirect();
        $this->assertDatabaseCount('favorites', 1);
        $this->get('/favorites')->assertOk()->assertSee($p->title);
        $other = User::factory()->create();
        $this->actingAs($other)->get('/favorites')->assertDontSee($p->title);
        $this->actingAs($u)
            ->delete('/favorites/'.$p->slug)
            ->assertRedirect();
        $this->assertDatabaseCount('favorites', 0);
        $this->actingAs($this->agent())
            ->post('/favorites/'.$p->slug)
            ->assertForbidden();
    }

    public function test_dashboard_form_and_profile_render_for_roles(): void
    {
        $this->seed();
        foreach (['admin', 'agent'] as $role) {
            $this->actingAs(User::where('role', $role)->first());
            foreach (
                $role === 'agent'
                    ? ['dashboard', 'properties', 'properties/create']
                    : ['dashboard', 'properties', 'revenues'] as $path
            ) {
                $this->get('/'.$role.'/'.$path)->assertOk();
            }
            $this->get('/profile')->assertOk();
        }
        foreach (['/admin/agents', '/admin/customers'] as $url) {
            $this->actingAs(User::where('role', 'admin')->first())
                ->get($url)
                ->assertOk();
        }
    }

    public function test_admin_agent_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post('/admin/agents', [
                'name' => 'New Agent',
                'email' => 'new@example.test',
                'password' => 'Secure123!',
                'joined_at' => '2025-01-12',
            ])
            ->assertRedirect();
        $agent = User::where('email', 'new@example.test')->first();
        $this->assertSame('agent', $agent->role);
        $this->put('/admin/agents/'.$agent->id, [
            'name' => 'Updated Agent',
            'email' => $agent->email,
            'joined_at' => '2025-01-12',
        ])->assertRedirect();
        $this->delete('/admin/agents/'.$agent->id)->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $agent->id]);
    }

    public function test_password_broker_resets_password(): void
    {
        Notification::fake();
        $u = User::factory()->create();
        $this->post('/forgot-password', ['email' => $u->email])->assertRedirect();
        Notification::assertSentTo($u, ResetPassword::class);
        $token = Password::createToken($u);
        $this->get('/reset-password/'.$token.'?email='.urlencode($u->email))->assertOk();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $u->email,
            'password' => 'NewSecure123!',
            'password_confirmation' => 'NewSecure123!',
        ])->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewSecure123!', $u->fresh()->password));
    }

    public function test_invalid_listing_and_foreign_cover_are_rejected(): void
    {
        $agent = $this->agent();
        $p = Property::factory()->create(['agent_id' => $agent->id]);
        $other = Property::factory()->create();
        $image = $other->images()->create(['path' => 'seed/property-1.svg']);
        $this->actingAs($agent)
            ->put(
                '/agent/properties/'.$p->slug,
                $this->payload() + ['cover_image_id' => $image->id],
            )
            ->assertSessionHasErrors('cover_image_id');
        $this->post(
            '/agent/properties',
            array_replace($this->payload(), ['status' => 'rented']),
        )->assertSessionHasErrors('status');
        $this->post(
            '/agent/properties',
            $this->payload() + [
                'images' => [UploadedFile::fake()->create('bad.php', 1, 'text/plain')],
            ],
        )->assertSessionHasErrors('images.0');
    }
}
