<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_agents_are_paginated_by_join_date_with_missing_dates_last(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $missing = User::factory()->create(['role' => 'agent', 'joined_at' => null]);
        for ($day = 12; $day >= 1; $day--) {
            User::factory()->create(['role' => 'agent', 'joined_at' => '2025-03-'.str_pad($day, 2, '0', STR_PAD_LEFT)]);
        }
        $sorted = User::where('role', 'agent')->whereNotNull('joined_at')->orderBy('joined_at')->pluck('id');
        $this->actingAs($admin)->get('/admin/agents')
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->total() === 13 && $users->count() === 10 && $users->pluck('id')->all() === $sorted->take(10)->all())
            ->assertSee('aria-label="Halaman 2"', false)
            ->assertSee('aria-current="page"', false);
        $this->get('/admin/agents?page=2')->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 3 && $users->last()->id === $missing->id && $users->first()->id === $sorted[10]);
    }
    public function test_join_date_input_uses_day_month_year_and_rejects_impossible_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $data = ['name' => 'Tanggal Agent', 'email' => 'date@example.test', 'password' => 'Example123', 'joined_at' => '04/03/2025'];
        $this->actingAs($admin)->post('/admin/agents', $data)->assertSessionHasNoErrors();
        $agent = User::where('email', 'date@example.test')->firstOrFail();
        $this->assertSame('2025-03-04', $agent->joined_at->format('Y-m-d'));
        $this->put('/admin/agents/'.$agent->id, ['name' => $agent->name, 'email' => $agent->email, 'joined_at' => '29/04/2025'])->assertSessionHasNoErrors();
        $this->assertSame('2025-04-29', $agent->fresh()->joined_at->format('Y-m-d'));
        $data['email'] = 'invalid-date@example.test';
        $data['joined_at'] = '31/02/2025';
        $this->post('/admin/agents', $data)->assertSessionHasErrors('joined_at');
        $this->get('/admin/agents')->assertOk()->assertSee('placeholder="dd/mm/yyyy"', false)->assertSee('29/04/2025');
    }
}
