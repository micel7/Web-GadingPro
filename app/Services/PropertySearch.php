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
                Rule::in($managed ? array_keys(Property::STATUSES) : ['active', 'sold', 'rented']),
            ],
            'sort' => ['nullable', Rule::in(['latest', 'price_asc', 'price_desc'])],
            'scope' => 'nullable|in:all,mine',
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
                $query->where($field, $request->input($field));
            }
        }
        if (! $managed && ! $request->filled('status')) {
            $query->where('status', 'active');
        }
        if ($request->filled('keyword')) {
            $word = '%'.$request->input('keyword').'%';
            $query->where(
                fn ($q) => $q
                    ->where('title', 'like', $word)
                    ->orWhere('listing_code', 'like', $word)
                    ->orWhere('description', 'like', $word),
            );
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
