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
            if (preg_match('/^(?:GPSBY-)?([0-9]+)$/i', $keyword, $matches)) {
                $number = ltrim($matches[1], '0') ?: '0';
                $query->where('listing_code', 'GPSBY-'.str_pad($number, 6, '0', STR_PAD_LEFT));
            } else {
                $word = '%'.$keyword.'%';
                $query->where(function ($listing) use ($word) {
                    foreach (['title', 'listing_code', 'property_type', 'area', 'city', 'province', 'certificate', 'furnishing', 'facing'] as $field) {
                        $listing->orWhere($field, 'like', $word);
                    }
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
        foreach (['price', 'land_area', 'building_area'] as $field) {
            if ($request->filled('min_'.$field)) {
                $query->where($field, '>=', $request->input('min_'.$field));
            }
            if ($request->filled('max_'.$field)) {
                $query->where($field, '<=', $request->input('max_'.$field));
            }
        }
        foreach (['bedrooms', 'bathrooms'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, '>=', $request->input($field));
            }
        }
        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            default => $query->latest(),
        };

        return $query;
    }
}
