<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class AdminPasswordResetController extends Controller
{
    public function store(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['agent', 'customer', 'external_agent'], true), 403);
        $request->validate([
            'identity_verified' => ['required', 'accepted'],
            'current_password' => ['required', 'current_password'],
        ]);
        $broker = Password::broker();
        if ($broker->getRepository()->recentlyCreatedToken($user)) {
            return back()->withErrors(['reset_link' => 'Tunggu satu menit sebelum membuat tautan baru untuk akun ini.']);
        }
        $token = $broker->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
        Log::info('Admin generated password recovery link', [
            'admin_id' => $request->user()->id,
            'target_user_id' => $user->id,
        ]);

        return response()->view('dashboard.password-reset-link', [
            'target' => $user,
            'resetUrl' => $url,
            'expiresAt' => now()->addMinutes(config('auth.passwords.users.expire')),
        ])->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
