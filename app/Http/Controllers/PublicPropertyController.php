<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use App\Services\PropertySearch;
use Illuminate\Http\Request;

class PublicPropertyController extends Controller
{
    public function home()
    {
        return view('home', [
            'latest' => Property::with(['images', 'agent'])->withCount('views')
                ->where('approval_status', 'approved')
                ->where('status', 'active')
                ->latest()
                ->orderByDesc('id')
                ->take(5)
                ->get(),
            'featured' => Property::with(['images', 'agent'])->withCount('views')
                ->where('approval_status', 'approved')
                ->where('status', 'active')
                ->orderByDesc('views_count')
                ->latest()
                ->take(5)
                ->get(),
            'special' => Property::with(['images', 'agent'])->withCount('views')
                ->where('approval_status', 'approved')
                ->where('status', 'active')
                ->whereNotNull('recommendation_category')
                ->latest()
                ->take(5)
                ->get(),
            'completed' => Property::with(['images', 'agent'])->withCount('views')
                ->where('approval_status', 'approved')
                ->whereIn('status', ['sold', 'rented'])
                ->latest()
                ->take(3)
                ->get(),
            'agents' => User::where('role', 'agent')
                ->withCount([
                    'properties' => fn ($q) => $q
                        ->where('approval_status', 'approved')
                        ->where('status', 'active'),
                ])
                ->take(3)
                ->get(),
            'activeCount' => Property::where('status', 'active')->count(),
            'agentCount' => User::where('role', 'agent')->count(),
            'completedCount' => Property::whereIn('status', ['sold', 'rented'])->count(),
        ]);
    }

    public function sell(Request $r)
    {
        $r->merge(['transaction_type' => 'sell']);

        return $this->index($r);
    }

    public function rent(Request $r)
    {
        $r->merge(['transaction_type' => 'rent']);

        return $this->index($r);
    }

    public function index(Request $r)
    {
        $query = app(PropertySearch::class)->apply($r, Property::with(['images', 'agent'])->withCount('views')->visible());

        return view('properties.index', ['properties' => $query->paginate(9)->withQueryString()]);
    }

    public function show(Request $request, Property $property)
    {
        abort_unless(
            $property->approval_status === 'approved' &&
                in_array($property->status, ['active', 'sold', 'rented']),
            404,
        );
        $property->load(['images', 'agent']);
        if (in_array($request->user()?->role, ['customer', 'external_agent'], true)) {
            PropertyView::create([
                'property_id' => $property->id,
                'user_id' => $request->user()->id,
                'viewed_at' => now(),
            ]);
        }

        $property->loadCount('views');

        return view('properties.show', [
            'property' => $property,
            'recommendations' => Property::with(['images', 'agent'])->withCount('views')
                ->where('approval_status', 'approved')
                ->where('status', 'active')
                ->where('id', '!=', $property->id)
                ->orderByRaw('CASE WHEN property_type = ? THEN 0 ELSE 1 END', [
                    $property->property_type,
                ])
                ->take(3)
                ->get(),
        ]);
    }

    public function continueToListing(Request $request, Property $property)
    {
        abort_unless(
            $property->approval_status === 'approved' &&
                in_array($property->status, ['active', 'sold', 'rented'], true),
            404,
        );
        if ($request->user()) {
            return to_route('properties.show', $property);
        }

        $request->validate(['mode' => 'nullable|in:login,register']);
        $request->session()->put('url.intended', route('properties.show', $property));

        return to_route($request->input('mode', 'register'));
    }
}
