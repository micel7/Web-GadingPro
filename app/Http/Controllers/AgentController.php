<?php

namespace App\Http\Controllers;

use App\Models\User;

class AgentController extends Controller
{
    public function index()
    {
        return view('agents.index', [
            'agents' => User::where('role', 'agent')
                ->withCount([
                    'properties' => fn ($q) => $q
                        ->where('approval_status', 'approved')
                        ->where('status', 'active'),
                ])
                ->paginate(12),
        ]);
    }

    public function show(User $agent)
    {
        abort_unless($agent->role === 'agent', 404);

        return view('agents.show', [
            'agent' => $agent,
            'properties' => $agent
                ->properties()
                ->with(['images', 'agent'])
                ->withCount('views')
                ->where('approval_status', 'approved')
                ->where('status', 'active')
                ->latest()
                ->paginate(9),
        ]);
    }
}
