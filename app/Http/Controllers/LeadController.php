<?php

namespace App\Http\Controllers;

use App\Models\PropertyView;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['filter' => 'nullable|in:all,unread']);
        $query = PropertyView::forAgent($request->user()->id);
        $lastId = (clone $query)->max('id') ?? 0;
        $unread = (clone $query)->whereNull('agent_read_at')->count();
        if ($request->input('filter') === 'unread') {
            $query->whereNull('agent_read_at');
        }

        return view('dashboard.leads', [
            'leads' => $query->with(['property', 'customer'])->orderByDesc('id')->paginate(20)->withQueryString(),
            'unread' => $unread,
            'lastId' => $lastId,
        ]);
    }

    public function read(Request $request, PropertyView $lead)
    {
        abort_unless(PropertyView::forAgent($request->user()->id)->whereKey($lead->id)->exists(), 403);
        if ($lead->agent_read_at === null) {
            $lead->update(['agent_read_at' => now()]);
        }

        return back()->with('success', 'Lead ditandai sudah dibaca.');
    }

    public function readAll(Request $request)
    {
        $data = $request->validate(['last_id' => 'required|integer|min:0']);
        PropertyView::forAgent($request->user()->id)
            ->where('id', '<=', $data['last_id'])
            ->whereNull('agent_read_at')
            ->update(['agent_read_at' => now()]);

        return back()->with('success', 'Leads ditandai sudah dibaca.');
    }
}
