<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $r)
    {
        return view('favorites', [
            'properties' => $r
                ->user()
                ->favorites()
                ->visible()
                ->with(['images', 'agent'])
                ->withCount('views')
                ->paginate(9),
        ]);
    }

    public function store(Request $r, Property $property)
    {
        abort_unless(
            $property->approval_status === 'approved' &&
                in_array($property->status, ['active', 'sold', 'rented']),
            404,
        );
        $r->user()
            ->favorites()
            ->syncWithoutDetaching([$property->id]);

        return back()->with('success', 'Properti disimpan ke favorit.');
    }

    public function destroy(Request $r, Property $property)
    {
        $r->user()->favorites()->detach($property->id);

        return back()->with('success', 'Properti dihapus dari favorit.');
    }
}
