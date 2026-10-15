<?php

namespace App\Http\Controllers;

use App\Services\WebpImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $request->user()->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();
        $request->user()->sessionsCleanup();
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diperbarui.');
    }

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
            $data['photo'] = app(WebpImageService::class)->store($r->file('photo'), 'agents', 'photo', 512, 80 * 1024);
        }
        $r->user()->update($data);
        if ($r->hasFile('photo') && $previous) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
