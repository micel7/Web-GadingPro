<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicPropertyController extends Controller
{
    public function home()
    {
        return view('home', ['featured' => Property::with(['images', 'agent'])->where('status', 'active')->orderByDesc('is_featured')->latest()->take(6)->get(), 'completed' => Property::with(['images', 'agent'])->whereIn('status', ['sold', 'rented'])->latest()->take(3)->get(), 'agents' => User::where('role', 'agent')->withCount(['properties' => fn ($q) => $q->where('status', 'active')])->take(3)->get(), 'activeCount' => Property::where('status', 'active')->count(), 'agentCount' => User::where('role', 'agent')->count(), 'completedCount' => Property::whereIn('status', ['sold', 'rented'])->count()]);
    }

    public function index(Request $r)
    {
        $rules = ['keyword' => 'nullable|string|max:150', 'location' => 'nullable|string|max:100', 'transaction_type' => ['nullable', Rule::in(['sell', 'rent'])], 'property_type' => ['nullable', Rule::in(Property::TYPES)], 'certificate' => ['nullable', Rule::in(Property::CERTIFICATES)], 'furnishing' => ['nullable', Rule::in(Property::FURNISHINGS)], 'sort' => ['nullable', Rule::in(['latest', 'price_asc', 'price_desc'])], 'status' => ['nullable', Rule::in(['active', 'sold', 'rented'])]];
        foreach (['min_price', 'max_price', 'bedrooms', 'bathrooms', 'min_land_area', 'max_land_area', 'min_building_area', 'max_building_area'] as $field) {
            $rules[$field] = 'nullable|numeric|min:0';
        }
        $r->validate($rules);
        $q = Property::with(['images', 'agent'])->visible();
        foreach (['transaction_type', 'property_type', 'certificate', 'furnishing', 'status'] as $field) {
            if ($r->filled($field)) {
                $q->where($field, $r->input($field));
            }
        }
        if (! $r->filled('status')) {
            $q->where('status', 'active');
        }
        if ($r->filled('keyword')) {
            $word = '%'.$r->input('keyword').'%';
            $q->where(fn ($q) => $q->where('title', 'like', $word)->orWhere('listing_code', 'like', $word)->orWhere('description', 'like', $word));
        }
        if ($r->filled('location')) {
            $loc = '%'.$r->input('location').'%';
            $q->where(fn ($q) => $q->where('area', 'like', $loc)->orWhere('city', 'like', $loc)->orWhere('address', 'like', $loc));
        }
        foreach (['price', 'land_area', 'building_area'] as $field) {
            if ($r->filled('min_'.$field)) {
                $q->where($field, '>=', $r->input('min_'.$field));
            }if ($r->filled('max_'.$field)) {
                $q->where($field, '<=', $r->input('max_'.$field));
            }
        }
        foreach (['bedrooms', 'bathrooms'] as $field) {
            if ($r->filled($field)) {
                $q->where($field, '>=', $r->input($field));
            }
        }
        match ($r->input('sort')) {
            'price_asc' => $q->orderBy('price'),'price_desc' => $q->orderByDesc('price'),default => $q->latest()
        };

        return view('properties.index', ['properties' => $q->paginate(9)->withQueryString()]);
    }

    public function show(Property $property)
    {
        abort_unless(in_array($property->status, ['active', 'sold', 'rented']), 404);
        $property->load(['images', 'agent', 'facilities']);

        return view('properties.show', ['property' => $property, 'recommendations' => Property::with(['images', 'agent'])->where('status', 'active')->where('id', '!=', $property->id)->orderByRaw('CASE WHEN property_type = ? THEN 0 ELSE 1 END', [$property->property_type])->take(3)->get()]);
    }
}
