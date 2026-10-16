<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $title = 'Rumah '.fake()->unique()->streetName();

        return [
            'agent_id' => User::factory()->state(['role' => 'agent']),
            'listing_code' => 'GPSBY-'.Str::upper(Str::random(10)),
            'slug' => Str::slug($title).'-'.Str::random(8),
            'market_category' => Property::CATEGORYPROPERTY[0],
            'recommendation_category' => Property::RECOMMENDATIONS[0],
            'land_dimensions' => '9 x 20 m',
            'facing' => Property::FACINGS[0],
            'title' => $title,
            'description' => 'Hunian nyaman dengan akses strategis di Surabaya. Hubungi agent untuk jadwal kunjungan.',
            'transaction_type' => 'sell',
            'property_type' => 'Rumah',
            'price' => fake()->numberBetween(8, 60) * 100000000,
            'address' => fake()->streetAddress(),
            'area' => 'Citraland',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'land_area' => 180,
            'building_area' => 220,
            'floors' => 2,
            'electricity' => 3500,
            'certificate' => 'SHM',
            'furnishing' => 'Semi Furnished',
            'garage' => 1,
            'carport' => 1,
            'status' => 'active',
            'published_at' => now(),
        ];
    }
}
