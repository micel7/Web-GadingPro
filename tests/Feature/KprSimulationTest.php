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

    public function test_new_rate_uses_the_remaining_balance_and_term(): void
    {
        $path = '/agent/simulasi-kpr';
        $this->actingAs(User::factory()->create(['role' => 'agent']));
        $inputs = [
            'price' => '480.000.000',
            'down_payment' => '0',
            'annual_rate' => 0,
            'years' => 2,
            'tiers' => [['start_year' => 2, 'rate' => 12]],
        ];

        $response = $this->post($path, $inputs)->assertOk()
            ->assertSee('Rp 20.000.000')
            ->assertSee('Rp 21.323.709')
            ->assertSee('Tabel Amortisasi');
        $schedule = $response->viewData('schedule');
        $this->assertEqualsWithDelta(240_000_000, $schedule[1][12]['balance'], 0.01);
        $this->assertEqualsWithDelta(2_400_000, $schedule[2][13]['interest'], 0.01);
        $this->assertEqualsWithDelta(0, $schedule[2][24]['balance'], 0.01);

        $inputs['tiers'][0]['start_year'] = 3;
        $this->post($path, $inputs)->assertRedirect($path)->assertSessionHasErrors('tiers.0.start_year');
    }
}
