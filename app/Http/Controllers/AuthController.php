<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifier = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));

        $request->merge(['login' => $identifier]);
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Masukkan nama pengguna atau alamat email.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $lower = mb_strtolower($identifier);
        $candidates = User::query()
            ->whereRaw('LOWER(email) = ?', [$lower])
            ->orWhereRaw('LOWER(nama) = ?', [$lower])
            ->get();

        foreach ($candidates as $user) {
            if (Hash::check((string) $request->input('password'), $user->password)) {
                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->intended(route('dashboard'))
                    ->with('success', 'Selamat datang, ' . $user->nama . '!');
            }
        }

        return back()
            ->withErrors(['login' => 'Nama pengguna/email atau kata sandi tidak sesuai.'])
            ->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }
}
