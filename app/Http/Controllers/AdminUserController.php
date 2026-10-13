<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function agents()
    {
        return view('dashboard.users', [
            'users' => User::where('role', 'agent')->withCount('properties')->paginate(15),
            'kind' => 'agent',
        ]);
    }

    public function customers()
    {
        return view('dashboard.users', [
            'users' => User::whereIn('role', ['customer', 'external_agent', 'agent'])->paginate(15),
            'kind' => 'customer',
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
            'joined_at' => 'required|date',
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        $user = new User($data);
        $user->role = 'agent';
        $user->save();

        return back()->with('success', 'Agent berhasil ditambahkan.');
    }

    public function update(Request $r, User $agent)
    {
        abort_unless($agent->role === 'agent', 404);
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($agent->id)],
            'phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
        ]);
        $data['joined_at'] = $r->validate(['joined_at' => 'required|date'])['joined_at'];
        $agent->update($data);

        return back()->with('success', 'Data agent diperbarui.');
    }

    public function destroy(User $agent)
    {
        abort_unless($agent->role === 'agent', 404);
        if ($agent->properties()->exists() || $agent->revenues()->exists()) {
            return back()->withErrors([
                'agent' => 'Agent masih memiliki listing. Hapus listing terlebih dahulu.',
            ]);
        }
        $agent->delete();

        return back()->with('success', 'Agent dihapus.');
    }
}
