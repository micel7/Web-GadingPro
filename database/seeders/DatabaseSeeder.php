<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = 'GadingPro123!';
        $admin = User::factory()->create([
            'name' => 'Admin GadingPro',
            'email' => 'admingp@gmail.com',
            'password' => '123123',
            'role' => 'admin',
        ]);
        $names = ['Lenny Shu', 'Lilishan', 'Robert Su', 'Evan DR', 'Kevin Silverlim'];
        $agents = collect();
        foreach ($names as $i => $name) {
            $agents->push(
                User::factory()->create([
                    'name' => $name,
                    'email' => $i === 0 ? 'lennyshu@gmail.com' : 'agent'.($i + 1).'@gadingpro.test',
                    'password' => $i === 0 ? '123123' : $password,
                    'role' => 'agent',
                    'phone' => null,
                    'position' => 'Property Consultant',
                    'bio' => 'Profil demo konsultan properti GadingPro Surabaya. Data kontak dapat dilengkapi melalui menu Profil.',
                ]),
            );
        }
        User::factory()->create([
            'name' => 'Customer Demo',
            'email' => 'customer1@gmail.com',
            'password' => '123123',
        ]);
        User::factory()->count(9)->create();
        $facilities = collect([
            'Kolam renang',
            'Keamanan 24 jam',
            'CCTV',
            'Taman',
            'AC',
            'Water heater',
            'Kitchen set',
            'Internet',
            'One gate system',
        ])->map(fn ($name) => Facility::create(['name' => $name]));
        $areas = [
            'Citraland',
            'Pakuwon Indah',
            'Graha Family',
            'Darmo',
            'Mulyosari',
            'Rungkut',
            'Wiyung',
            'Sukolilo',
        ];
        for ($i = 0; $i < 24; $i++) {
            $area = $areas[$i % 8];
            $type = Property::TYPES[$i % 7];
            $rent = $i % 3 === 0;
            $status =
                $i % 6 === 0 ? ($rent ? 'rented' : 'sold') : ($i % 6 === 1 ? 'sold' : 'active');
            if ($status === 'sold') {
                $rent = false;
            }
            $title = [
                $type.' modern di '.$area,
                $type.' eksklusif '.$area,
                $type.' strategis di '.$area,
            ][$i % 3];
            $p = Property::factory()->create([
                'agent_id' => $agents[$i % 5]->id,
                'listing_code' => 'GPSBY-'.str_pad($i + 1, 6, '0', STR_PAD_LEFT),
                'slug' => Str::slug($title).'-'.($i + 1),
                'title' => $title,
                'transaction_type' => $rent ? 'rent' : 'sell',
                'property_type' => $type,
                'price' => $rent ? 65000000 + $i * 10000000 : 950000000 + $i * 175000000,
                'area' => $area,
                'address' => 'Jl. '.$area.' No. '.($i + 12).', Surabaya',
                'status' => $status,
                'is_featured' => $i % 2 === 0,
                'bedrooms' => $type === 'Tanah' ? 0 : 2 + ($i % 4),
                'bathrooms' => $type === 'Tanah' ? 0 : 2 + ($i % 3),
                'land_area' => 120 + $i * 10,
                'building_area' => $type === 'Tanah' ? 0 : 140 + $i * 12,
                'description' => 'Listing demonstrasi: properti di kawasan '.
                    $area.
                    ' dengan akses ke pusat aktivitas Surabaya. Ruang yang tertata, lingkungan nyaman, dan potensi investasi jangka panjang. Jadwalkan kunjungan bersama konsultan untuk memeriksa kondisi bangunan, legalitas, serta rincian harga. Data dan ilustrasi ini bukan penawaran properti aktual.',
            ]);
            for ($j = 0; $j < 3; $j++) {
                $p->images()->create([
                    'path' => 'seed/property-'.((($i + $j) % 6) + 1).'.svg',
                    'is_cover' => $j === 0,
                    'sort_order' => $j,
                ]);
            }
            $p->facilities()->attach($facilities->take(3 + ($i % 5))->pluck('id'));
        }
    }
}
