<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'photo.png',
            base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=',
            ),
        );
    }

    public function test_formatted_price_is_saved_as_numeric(): void
    {
        $p = Property::factory()->create();
        $data = $p->toArray();
        $data['price'] = '1.750.000.000';
        $this->actingAs($p->agent)
            ->put('/agent/properties/'.$p->slug, $data)
            ->assertRedirect();
        $this->assertEquals(1750000000, $p->fresh()->price);
        $this->get('/agent/properties/'.$p->slug.'/edit')
            ->assertOk()
            ->assertSee('Harga (Rp)')
            ->assertSee('listingForm(', false);
    }

    public function test_total_photos_cannot_exceed_twelve_and_replacement_is_allowed(): void
    {
        Storage::fake('public');
        $p = Property::factory()->create();
        for ($i = 0; $i < 12; $i++) {
            $p->images()->create(['path' => 'seed/photo-'.$i.'.png']);
        }
        $data = $p->toArray();
        $data['images'] = [$this->photo()];
        $this->actingAs($p->agent)
            ->put('/agent/properties/'.$p->slug, $data)
            ->assertSessionHasErrors('images');
        $this->assertCount(12, $p->fresh()->images);
        $this->assertSame('approved', $p->fresh()->approval_status);
        $data['remove_images'] = [$p->images()->first()->id];
        $this->put('/agent/properties/'.$p->slug, $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertCount(12, $p->fresh()->images);
    }

    public function test_thirteen_new_photos_are_rejected(): void
    {
        Storage::fake('public');
        $p = Property::factory()->create();
        $data = $p->toArray();
        $data['images'] = array_map(fn () => $this->photo(), range(1, 13));
        $this->actingAs($p->agent)
            ->put('/agent/properties/'.$p->slug, $data)
            ->assertSessionHasErrors('images');
        $this->assertDatabaseCount('property_images', 0);
    }

    public function test_market_category_is_saved_validated_and_form_fields_are_ordered(): void
    {
        $property = Property::factory()->create();
        $this->actingAs($property->agent);
        foreach (Property::CATEGORYPROPERTY as $category) {
            $data = $property->fresh()->toArray();
            $data['market_category'] = $category;
            $this->put('/agent/properties/'.$property->slug, $data)
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($category, $property->fresh()->market_category);
        }
        $data['market_category'] = 'Tidak valid';
        $this->put('/agent/properties/'.$property->slug, $data)
            ->assertSessionHasErrors('market_category');
        $this->get('/agent/properties/'.$property->slug.'/edit')->assertOk()
            ->assertSeeInOrder(['name="market_category"', 'name="transaction_type"', 'name="images[]"', 'name="price"', 'name="title"', 'name="description"'], false);
    }

    public function test_gallery_order_sets_existing_cover_and_survives_reload(): void
    {
        Storage::fake('public');
        $p = Property::factory()->create();
        $first = $p->images()->create(['path' => 'seed/first.png', 'is_cover' => true]);
        $second = $p->images()->create(['path' => 'seed/second.png']);
        $data = $p->toArray();
        $data['images'] = [$this->photo()];
        $data['photo_order'] = ['existing:'.$second->id, 'new:0', 'existing:'.$first->id];
        $this->actingAs($p->agent)->put('/agent/properties/'.$p->slug, $data)->assertSessionHasNoErrors()->assertRedirect();
        $photos = $p->fresh()->images;
        $this->assertSame($second->id, $photos->first()->id);
        $this->assertTrue($photos->first()->is_cover);
        $this->assertEquals([0, 1, 2], $photos->pluck('sort_order')->all());
        $this->assertSame(1, $p->images()->where('is_cover', true)->count());
    }

    public function test_removing_first_photo_promotes_next_and_foreign_order_is_rejected(): void
    {
        $p = Property::factory()->create();
        $first = $p->images()->create(['path' => 'seed/first.png', 'is_cover' => true]);
        $second = $p->images()->create(['path' => 'seed/second.png']);
        $foreign = Property::factory()->create()->images()->create(['path' => 'seed/foreign.png']);
        $data = $p->toArray();
        $data['photo_order'] = ['existing:'.$foreign->id, 'existing:'.$second->id];
        $this->actingAs($p->agent)->put('/agent/properties/'.$p->slug, $data)->assertSessionHasErrors('photo_order');
        $this->assertSame($first->id, $p->fresh()->images->first()->id);
        $data['remove_images'] = [$first->id];
        $data['photo_order'] = ['existing:'.$second->id];
        $this->put('/agent/properties/'.$p->slug, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($second->id, $p->fresh()->images->first()->id);
        $this->assertTrue($second->fresh()->is_cover);
    }
}
