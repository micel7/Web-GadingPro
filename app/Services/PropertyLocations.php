<?php

namespace App\Services;

use App\Models\Property;

class PropertyLocations
{
    // Kecamatan grouped by the Surabaya city government's regional directory.
    public const REGIONS = [
        'surabaya' => [],
        'surabaya-timur' => ['Rungkut', 'Gubeng', 'Gunung Anyar', 'Tambaksari', 'Tenggilis Mejoyo', 'Mulyorejo', 'Sukolilo'],
        'surabaya-barat' => ['Benowo', 'Lakarsantri', 'Sambikerep', 'Asem Rowo', 'Asemrowo', 'Sukomanunggal', 'Tandes', 'Pakal'],
        'surabaya-utara' => ['Krembangan', 'Bulak', 'Kenjeran', 'Pabean Cantian', 'Semampir'],
        'surabaya-selatan' => ['Dukuh Pakis', 'Jambangan', 'Karang Pilang', 'Wiyung', 'Wonocolo', 'Gayungan', 'Sawahan', 'Wonokromo'],
        'surabaya-pusat' => ['Tegalsari', 'Simokerto', 'Genteng', 'Bubutan'],
    ];

    public static function query(string $transaction, string $region)
    {
        $query = Property::visible()->where('status', 'active')
            ->where('property_type', 'Rumah')
            ->where('transaction_type', $transaction === 'jual' ? 'sell' : 'rent')
            ->whereIn('city', ['Surabaya', 'Kota Surabaya']);

        if (self::REGIONS[$region]) {
            $query->where(function ($query) use ($region) {
                $query->whereIn('area', self::REGIONS[$region])
                    ->orWhere('area', ucwords(str_replace('-', ' ', $region)));
            });
        }

        return $query;
    }
}
