<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalAgentTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_registration_does_not_grant_internal_agent_permissions(): void
    {
        $this->post('/register', [
            'name' => 'Co Broke Agent',
            'email' => 'cobroke@example.test',
            'phone' => '081234567890',
            'password' => 'Secure123!',
            'password_confirmation' => 'Secure123!',
            'account_type' => 'external_agent',
            'role' => 'admin',
        ])->assertRedirect('/');
        $u = User::where('email', 'cobroke@example.test')->first();
        $this->assertSame('external_agent', $u->role);
        $this->get('/agent/dashboard')->assertForbidden();
        $this->get('/agent/properties/create')->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();
        $p = Property::factory()->create();
        $this->get('/properties/'.$p->slug)->assertOk();
        $this->assertDatabaseHas('property_views', ['user_id' => $u->id, 'property_id' => $p->id]);
        $this->post('/favorites/'.$p->slug)->assertRedirect();
        $this->get('/favorites')->assertOk()->assertSee($p->title);
        $this->get('/agents')->assertViewHas(
            'agents',
            fn ($agents) => ! $agents->contains('id', $u->id),
        );
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'Secure123!'])->assertRedirect(
            '/',
        );
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get('/admin/customers')
            ->assertSee('Co Broke Agent')
            ->assertSee('Agent eksternal / Co-broke');
        $this->get('/admin/properties/'.$p->slug.'/views')
            ->assertSee('Co Broke Agent')
            ->assertSee('Agent eksternal / Co-broke');
    }

    public function test_public_registration_cannot_choose_privileged_account_types(): void
    {
        foreach (['agent', 'admin'] as $type) {
            $this->post('/register', [
                'name' => 'Attempt',
                'email' => $type.'@example.test',
                'password' => 'Secure123!',
                'password_confirmation' => 'Secure123!',
                'account_type' => $type,
            ])->assertSessionHasErrors('account_type');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_role_selection_is_only_on_registration_and_home_replaces_completed_showcase(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('name="login_role"', false);
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="account_type"', false)
            ->assertSee('Agent eksternal / Co-broke')
            ->assertDontSee('value="admin"', false);
        Property::factory()->create([
            'title' => 'Fast sale recommendation',
            'recommendation_category' => Property::RECOMMENDATIONS[0],
        ]);
        Property::factory()->create(['title' => 'Completed showcase listing', 'status' => 'sold']);
        $this->get('/')
            ->assertOk()
            ->assertSee('Special Recommendation.')
            ->assertSee(Property::RECOMMENDATIONS[0])
            ->assertDontSee('Completed showcase listing')
            ->assertDontSee('LANGKAH YANG BERHASIL');
    }
}
