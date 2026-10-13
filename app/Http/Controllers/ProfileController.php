<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile');
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($r->user()->id)],
            'phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
            'position' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:3000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        $previous = $r->user()->photo;
        if ($r->hasFile('photo')) {
            $data['photo'] = $r->file('photo')->store('agents', 'public');
        }
        $r->user()->update($data);
        if ($r->hasFile('photo') && $previous) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
