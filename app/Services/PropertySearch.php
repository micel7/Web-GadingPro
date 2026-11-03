<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertySearch
{
    public function apply(Request $request, $query, bool $managed = false)
    {
        $rules = [
            'keyword' => 'nullable|string|max:150',
            'location' => 'nullable|string|max:100',
            'transaction_type' => ['nullable', Rule::in(['sell', 'rent'])],
            'property_type' => ['nullable', Rule::in(Property::TYPES)],
            'recommendation_category' => ['nullable', Rule::in(Property::RECOMMENDATIONS)],
            'market_category' => ['nullable', Rule::in(Property::CATEGORYPROPERTY)],
            'certificate' => ['nullable', Rule::in(Property::CERTIFICATES)],
            'furnishing' => ['nullable', Rule::in(Property::FURNISHINGS)],
            'status' => [
                'nullable',
                Rule::in($managed ? array_keys(Property::STATUSES) : ['active', 'sold', 'rented', 'completed']),
            ],
            'sort' => ['nullable', Rule::in(['latest', 'price_asc', 'price_desc'])],
            'scope' => 'nullable|in:all,mine,draft',
        ];
        foreach (
            [
                'min_price',
                'max_price',
                'min_land_area',
                'max_land_area',
                'min_building_area',
                'max_building_area',
                'bedrooms',
                'bathrooms',
            ] as $field
        ) {
            $rules[$field] = 'nullable|numeric|min:0';
        }
        $request->validate($rules);
        foreach (
            [
                'transaction_type',
                'property_type',
                'recommendation_category',
                'market_category',
                'certificate',
                'furnishing',
                'status',
            ] as $field
        ) {
            if ($request->filled($field)) {
                if ($field === 'status' && $request->input($field) === 'completed') {
                    $query->whereIn('status', ['sold', 'rented']);
                } else {
                    $query->where($field, $request->input($field));
                }
            }
        }
        if (! $managed && ! $request->filled('status')) {
            $query->where('status', 'active');
        }
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            if (preg_match('/\AGPSBY-[0-9]+\z/i', $keyword)) {
                $query->where('listing_code', strtoupper($keyword));
            } else {
                $word = '%'.$keyword.'%';
                $query->where(function ($listing) use ($word) {
                    $listing->where('title', 'like', $word)
                        ->orWhere('description', 'like', $word);
                });
            }
        }
        if ($request->filled('location')) {
            $location = '%'.$request->input('location').'%';
            $query->where(
                fn ($q) => $q
                    ->where('area', 'like', $location)
                    ->orWhere('city', 'like', $location)
                    ->orWhere('province', 'like', $location)
                    ->orWhere('address', 'like', $location),
            );
        }
        $totalPrice = Property::totalPriceSql();
        foreach (['min_price' => '>=', 'max_price' => '<='] as $parameter => $operator) {
            if ($request->filled($parameter)) {
                $query->whereRaw('('.$totalPrice.') '.$operator.' CAST(? AS DECIMAL(24, 2))', [$request->input($parameter)]);
            }
        }
        foreach (['land_area', 'building_area'] as $field) {
            if ($request->filled('min_'.$field)) {
                $query->where($field, '>=', $request->input('min_'.$field));
            }
            if ($request->filled('max_'.$field)) {
                $query->where($field, '<=', $request->input('max_'.$field));
            }
        }
        foreach (['bedrooms', 'bathrooms'] as $field) {
            if ($request->filled($field)) {
                // The column is selected from this fixed list, never from user input.
                $query->whereRaw(
                    "(CAST({$field} AS DECIMAL(10, 0)) + CASE WHEN INSTR({$field}, '+') > 0 THEN CAST(SUBSTR({$field}, INSTR({$field}, '+') + 1) AS DECIMAL(10, 0)) ELSE 0 END) >= ?",
                    [$request->input($field)],
                );
            }
        }
        match ($request->input('sort')) {
            'price_asc' => $query->orderByRaw($totalPrice.' ASC'),
            'price_desc' => $query->orderByRaw($totalPrice.' DESC'),
            default => $query->latest(),
        };

        return $query;
    }
}
