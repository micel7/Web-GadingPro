<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $q = Property::query();
        if ($r->user()->role === 'agent') {
            $q->where('agent_id', $r->user()->id);
        }
        $stats = [
            'Total listing' => (clone $q)->count(),
            'Listing aktif' => (clone $q)->where('status', 'active')->count(),
            'Terjual' => (clone $q)->where('status', 'sold')->count(),
            'Tersewa' => (clone $q)->where('status', 'rented')->count(),
        ];
        if ($r->user()->role === 'admin') {
            $stats['Total agent'] = User::where('role', 'agent')->count();
            $stats['Total customer'] = User::where('role', 'customer')->count();
        }

        return view('dashboard.index', [
            'stats' => $stats,
            'properties' => $q
                ->with(['images', 'agent'])
                ->withCount('views')
                ->latest()
                ->take(8)
                ->get(),
            'viewTotal' => $r->user()->role === 'admin' ? PropertyView::count() : 0,
            'customerViews' => $r->user()->role === 'admin'
                    ? PropertyView::with(['customer', 'property'])
                        ->orderByDesc('viewed_at')
                        ->paginate(20)
                    : null,
        ]);
    }
}
