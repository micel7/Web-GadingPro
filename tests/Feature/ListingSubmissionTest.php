<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListingSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_retry_returns_same_listing_without_duplicate_photos(): void
    {
        Storage::fake('public');
        $agent = User::factory()->create(['role' => 'agent']);
        $data = Property::factory()
            ->make(['agent_id' => $agent->id])
            ->toArray();
        $data['recommendation_category'] = null;
        $data['submission_id'] = (string) Str::uuid();
        $data['images'] = [UploadedFile::fake()->image('house.jpg', 40, 30)];
        $this->actingAs($agent);
        $first = $this->post('/agent/properties', $data, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('saved', true);
        $second = $this->post('/agent/properties', $data, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('saved', true);
        $this->assertSame($first->json('property_id'), $second->json('property_id'));
        $this->assertSame('approved', Property::first()->approval_status);
        $this->get('/properties/' . Property::first()->slug)->assertOk();
        $this->assertDatabaseCount('properties', 1);
        $this->assertDatabaseCount('property_images', 1);
        $this->assertDatabaseCount('listing_submissions', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_update_retry_with_deleted_photo_ids_is_not_applied_twice(): void
    {
        Storage::fake('public');
        $property = Property::factory()->create();
        $old = $property->images()->create(['path' => 'seed/old.png']);
        $data = $property->toArray();
        $data['submission_id'] = (string) Str::uuid();
        $data['remove_images'] = [$old->id];
        $data['images'] = [UploadedFile::fake()->image('replacement.png', 40, 30)];
        $data['photo_order'] = ['new:0'];
        $this->actingAs($property->agent);
        for ($i = 0; $i < 2; $i++) {
            $this->post('/agent/properties/'.$property->slug, $data + ['_method' => 'PUT'], [
                'Accept' => 'application/json',
            ])
                ->assertOk()
                ->assertJsonPath('saved', true);
        }
        $this->assertSame(1, $property->images()->count());
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_foreign_submission_token_does_not_expose_or_change_another_agents_listing(): void
    {
        $property = Property::factory()->create();
        $property->images()->create(['path' => 'seed/photo.png']);
        $token = (string) Str::uuid();
        DB::table('listing_submissions')->insert([
            'token' => $token,
            'payload_hash' => str_repeat('0', 64),
            'user_id' => $property->agent_id,
            'property_id' => $property->id,
            'created_at' => now(),
        ]);
        $other = User::factory()->create(['role' => 'agent']);
        $data = Property::factory()
            ->make(['agent_id' => $other->id])
            ->toArray();
        $data['submission_id'] = $token;
        $data['images'] = [UploadedFile::fake()->image('photo.png')];
        $this->actingAs($other)
            ->post('/agent/properties', $data, ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('submission_id');
        $this->assertDatabaseCount('properties', 1);
    }

    public function test_changed_payload_after_confirmed_submission_is_not_silently_discarded(): void
    {
        Storage::fake('public');
        $agent = User::factory()->create(['role' => 'agent']);
        $data = Property::factory()
            ->make(['agent_id' => $agent->id])
            ->toArray();
        $data['submission_id'] = (string) Str::uuid();
        $data['images'] = [UploadedFile::fake()->image('house.jpg', 40, 30)];
        $this->actingAs($agent)
            ->post('/agent/properties', $data, ['Accept' => 'application/json'])
            ->assertOk();
        $data['title'] = 'Perubahan setelah koneksi sempat terputus';
        $this->post('/agent/properties', $data, ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('submission_id');
        $this->assertDatabaseCount('properties', 1);
        $this->assertDatabaseMissing('properties', ['title' => $data['title']]);
    }
}
