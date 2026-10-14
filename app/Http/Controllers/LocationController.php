<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LocationController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'q' => 'required|string|min:2|max:100',
            'kind' => 'required|in:province,city,area',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
        ]);
        $rows = Cache::remember(
            'indonesia-locations-v1',
            86400,
            fn () => json_decode(
                file_get_contents(resource_path('data/indonesia-locations.json')),
                true,
                512,
                JSON_THROW_ON_ERROR,
            ),
        );
        $normalize = fn ($value) => mb_strtoupper(
            preg_replace('/^(KOTA|KABUPATEN|KAB\.)\s+/i', '', trim($value)),
        );
        $results = [];
        $seen = [];
        $kind = $data['kind'];
        foreach ($rows as $row) {
            if ($row[$kind] === '') {
                continue;
            }
            if ($kind === 'province' && $row['city'] !== '') {
                continue;
            }
            if ($kind === 'city' && $row['area'] !== '') {
                continue;
            }
            if (
                ! empty($data['province']) &&
                $normalize($row['province']) !== $normalize($data['province'])
            ) {
                continue;
            }
            if (! empty($data['city']) && $normalize($row['city']) !== $normalize($data['city'])) {
                continue;
            }
            if (mb_stripos($row[$kind], $data['q']) === false) {
                continue;
            }
            $key = implode('|', $row);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $results[] = $row;
            if (count($results) === 15) {
                break;
            }
        }

        return response()->json($results);
    }
}
