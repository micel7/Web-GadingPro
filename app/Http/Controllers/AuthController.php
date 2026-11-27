<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $request->authenticate();

        return in_array($request->user()->role, ['customer', 'external_agent'], true)
            ? redirect()->intended('/')
            : redirect()->intended($request->user()->dashboardUrl());
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->safe()->except('account_type');
        $user = new User($data);
        $user->role =
            $request->input('account_type') === 'external_agent' ? 'external_agent' : 'customer';
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot(Request $request)
    {
        return redirect()->route('password.request')->with(
            'success',
            'Pemulihan akun dibantu admin melalui WhatsApp. Hubungi admin untuk verifikasi kepemilikan akun.',
        );
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'confirmed',
                \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers(),
            ],
        ]);
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user
                    ->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])
                    ->save();
                $user->sessionsCleanup();
                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('success', 'Password berhasil diperbarui.')
            : back()->withErrors(['email' => 'Tautan reset tidak valid, sudah digunakan, atau sudah kedaluwarsa. Hubungi admin untuk meminta tautan baru.']);
    }
}
