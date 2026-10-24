<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertySearch;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ManagedPropertyController extends Controller
{
    public function index(Request $r, PropertySearch $search)
    {
        $query = Property::with(['images', 'agent'])->withCount('views');
        if ($r->user()->role === 'agent') {
            if ($r->input('scope') === 'draft') {
                $query->where('agent_id', $r->user()->id)->where('status', 'draft');
            } elseif ($r->input('scope') === 'mine') {
                $query->where('agent_id', $r->user()->id);
            } else {
                $query->where(
                    fn($q) => $q
                        ->where('agent_id', $r->user()->id)
                        ->orWhere(fn($q) => $q->visible()),
                );
            }
        }
        $search->apply($r, $query, true);

        return view('dashboard.properties', [
            'properties' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Property::class);

        return view('dashboard.form', [
            'property' => new Property([
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'status' => 'active',
                'floors' => 2,
                'electricity' => 2200,
                'transaction_type' => 'sell',
            ]),
            'facilities' => Facility::all(),
            'agents' =>
                auth()->user()->role === 'admin'
                    ? User::where('role', 'agent')->orderBy('name')->pluck('name', 'id')->all()
                    : [],
        ]);
    }

    public function store(PropertyRequest $r, PropertyService $service)
    {
        $saved = $service->save($r);
        if ($r->expectsJson()) {
            return response()->json([
                'saved' => true,
                'property_id' => $saved->id,
                'redirect' => route('agent.properties.index'),
                'message' => 'Listing berhasil disimpan di server.',
            ]);
        }

        return redirect('/' . $r->user()->role . '/properties')->with(
            'success',
            'Listing berhasil ditambahkan.',
        );
    }

    public function edit(Property $property)
    {
        Gate::authorize('update', $property);
        $property->load(['images', 'facilities']);

        return view('dashboard.form', [
            'property' => $property,
            'facilities' => Facility::all(),
            'agents' =>
                auth()->user()->role === 'admin'
                    ? User::where('role', 'agent')->orderBy('name')->pluck('name', 'id')->all()
                    : [],
        ]);
    }

    public function update(PropertyRequest $r, Property $property, PropertyService $service)
    {
        $saved = $service->save($r, $property);
        if ($r->expectsJson()) {
            return response()->json([
                'saved' => true,
                'property_id' => $saved->id,
                'redirect' => route('agent.properties.index'),
                'message' => 'Listing berhasil diperbarui di server.',
            ]);
        }

        return redirect('/' . $r->user()->role . '/properties')->with(
            'success',
            'Listing berhasil diperbarui.',
        );
    }

    public function destroy(Request $r, Property $property, PropertyService $service)
    {
        Gate::authorize('delete', $property);
        $service->delete($property);

        return back()->with('success', 'Listing berhasil dihapus.');
    }
}
