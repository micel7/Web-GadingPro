<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KprSimulationTest extends TestCase
{
    use RefreshDatabase;

    private const INPUTS = [
        'price' => 500_000_000,
        'down_payment' => 100_000_000,
        'annual_rate' => 10,
        'years' => 10,
    ];

    public function test_admin_and_agent_can_calculate_a_monthly_payment(): void
    {
        foreach (['admin', 'agent'] as $role) {
            $path = "/{$role}/simulasi-kpr";
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get($path)->assertOk()->assertSee('Hitung simulasi');
            $this->post($path, self::INPUTS)->assertOk()
                ->assertSee('Rp 5.286.029')
                ->assertSee('Rp 400.000.000');
        }
    }

    public function test_zero_interest_and_invalid_down_payment(): void
    {
        $path = '/agent/simulasi-kpr';
        $this->actingAs(User::factory()->create(['role' => 'agent']));

        $this->post($path, array_replace(self::INPUTS, ['annual_rate' => 0]))
            ->assertOk()->assertSee('Rp 3.333.333')
            ->assertViewHas('totalInterest', 0);

        $this->post($path, array_replace(self::INPUTS, ['down_payment' => 500_000_000]))
            ->assertRedirect($path)->assertSessionHasErrors('down_payment');
    }

    public function test_only_the_matching_dashboard_role_can_access_the_simulator(): void
    {
        $this->get('/agent/simulasi-kpr')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'customer']));
        $this->get('/agent/simulasi-kpr')->assertForbidden();
        $this->post('/admin/simulasi-kpr', self::INPUTS)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'agent']));
        $this->get('/admin/simulasi-kpr')->assertForbidden();
    }
}
