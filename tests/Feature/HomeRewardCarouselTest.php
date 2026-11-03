<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeRewardCarouselTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_all_portrait_posters_and_accessible_controls(): void
    {
        $response = $this->get('/')->assertOk();
        foreach (['Hainan.jpeg', 'Guilin.jpeg', 'Umroh.jpeg', 'Europe.jpeg'] as $file) {
            $this->assertFileExists(public_path('images/'.$file));
            $this->assertSame([1049, 1280], array_slice(getimagesize(public_path('images/'.$file)), 0, 2));
            $response->assertSee(asset('images/'.$file), false);
        }
        $response->assertSee('opacity: 0.35', false)
            ->assertSee('hero hero--rewards', false)
            ->assertSee('background-position: center 18%', false)
            ->assertSee('background-size: 100% auto', false)
            ->assertSee('Jeda pergantian background')->assertSee('prefers-reduced-motion', false)
            ->assertDontSee('Poster sebelumnya')->assertDontSee('reward-carousel__tabs', false)
            ->assertSee('Listing terbaru.')->assertSee('https://wa.me/6289677228118', false)
            ->assertDontSee('hero-float', false);
    }
}
