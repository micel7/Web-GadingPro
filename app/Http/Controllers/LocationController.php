<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LocationController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'q' => 'required|string|min:1|max:100',
            'kind' => 'required|in:province,city,area,filter',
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
        if ($data['kind'] === 'filter') {
            $listingRows = \App\Models\Property::visible()->select('area', 'city', 'province')->distinct()->get()->toArray();
            $choices = [];
            $keyword = mb_strtolower(trim($data['q']));
            foreach (array_merge($listingRows, $rows) as $row) {
                $value = trim($row['area'] ?: ($row['city'] ?: $row['province']));
                if ($value === '' || mb_stripos($value, $keyword) === false) {
                    continue;
                }
                $context = implode(', ', array_filter([$row['city'], $row['province']]));
                $key = mb_strtolower($value.'|'.$context);
                $choices[$key] ??= [
                    'value' => $value,
                    'context' => $context,
                    'rank' => (mb_stripos($value, $keyword) === 0 ? 0 : 2)
                        + (mb_stripos($row['city'] ?? '', 'Surabaya') !== false ? 0 : 1),
                ];
            }
            usort($choices, fn ($a, $b) => $a['rank'] <=> $b['rank'] ?: strnatcasecmp($a['value'], $b['value']));
            return response()->json(array_map(
                fn ($choice) => ['value' => $choice['value'], 'context' => $choice['context']],
                array_slice($choices, 0, 15),
            ));
        }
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
