<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NationalLocationCoverageTest extends TestCase
{
    public function test_national_dataset_has_all_source_districts_with_parents(): void
    {
        $rows = json_decode(file_get_contents(resource_path('data/indonesia-locations.json')), true, 512, JSON_THROW_ON_ERROR);
        $provinces = array_filter($rows, fn ($row) => !$row['city'] && !$row['area']);
        $cities = array_filter($rows, fn ($row) => $row['city'] && !$row['area']);
        $areas = array_filter($rows, fn ($row) => $row['area']);
        $this->assertCount(38, $provinces);
        $this->assertCount(514, $cities);
        $this->assertCount(7285, $areas);
        $provinceKeys = array_flip(array_column($provinces, 'province'));
        $cityKeys = array_flip(array_map(fn ($row) => $row['province'].'|'.$row['city'], $cities));
        $seen = [];
        foreach ($areas as $row) {
            $this->assertArrayHasKey($row['province'], $provinceKeys);
            $this->assertArrayHasKey($row['province'].'|'.$row['city'], $cityKeys);
            $key = implode('|', $row);
            $this->assertArrayNotHasKey($key, $seen);
            $seen[$key] = true;
        }
        foreach ($cities as $city) {
            $this->assertNotEmpty(array_filter($areas, fn ($row) => $row['province'] === $city['province'] && $row['city'] === $city['city']));
        }
    }

    public function test_gresik_exact_search_and_all_eighteen_districts_are_available(): void
    {
        Cache::put('indonesia-locations-v1', [], 3600);
        $this->getJson('/locations?kind=filter&q=Gresik')->assertOk()
            ->assertJsonPath('0.value', 'Gresik');
        $this->getJson('/locations?kind=filter&q=Kecamatan%20Gresik')->assertOk()->assertJsonPath('0.value', 'Gresik');
        $this->getJson('/locations?kind=filter&q=Menganti%20Gresik')->assertOk()
            ->assertJsonFragment(['value' => 'Menganti', 'context' => 'Kabupaten Gresik, Jawa Timur']);
        $rows = json_decode(file_get_contents(resource_path('data/indonesia-locations.json')), true);
        $gresik = array_filter($rows, fn ($row) => $row['city'] === 'Kabupaten Gresik' && $row['area']);
        $this->assertCount(18, $gresik);
        foreach ($gresik as $row) {
            $this->getJson('/locations?'.http_build_query(['kind' => 'area', 'q' => $row['area'], 'city' => 'Gresik', 'province' => 'Jawa Timur']))
                ->assertOk()->assertJsonFragment($row);
        }
    }

    public function test_search_covers_new_papua_provinces_and_other_regions(): void
    {
        $rows = json_decode(file_get_contents(resource_path('data/indonesia-locations.json')), true);
        foreach (['Aceh', 'Jawa Barat', 'Jawa Tengah', 'Jawa Timur', 'Bali', 'Kalimantan Utara', 'Maluku Utara', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan', 'Papua Barat Daya'] as $province) {
            $row = collect($rows)->first(fn ($row) => $row['province'] === $province && $row['area']);
            $this->assertNotNull($row);
            $this->getJson('/locations?'.http_build_query(['kind' => 'area', 'q' => $row['area'], 'city' => $row['city'], 'province' => $province]))
                ->assertOk()->assertJsonFragment($row);
        }
    }
}
