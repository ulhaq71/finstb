<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $r)
    {
        $data = $r->validate(['username' => 'required|string|max:50', 'password' => 'required|string|max:200']);
        $key = 'login:' . mb_strtolower($data['username']);
        $keyIp = 'login-ip:' . $r->ip();
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($keyIp, 20)) {
            $sec = max(RateLimiter::availableIn($key), RateLimiter::availableIn($keyIp));
            return back()->withInput($r->only('username'))->with('err', 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil($sec / 60) . ' menit.');
        }
        if (!Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'aktif' => true], $r->boolean('remember'))) {
            RateLimiter::hit($key, 900);
            RateLimiter::hit($keyIp, 900);
            return back()->withInput($r->only('username'))->with('err', 'Nama pengguna atau kata sandi salah.');
        }
        RateLimiter::clear($key);
        $r->session()->regenerate();
        Auth::user()->update(['last_login' => now()]);
        audit('login');
        return redirect()->intended(route('home'));
    }

    public function logout(Request $r)
    {
        audit('logout');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function home()
    {
        return redirect()->route(auth()->user()->role === 'mahasiswa' ? 'portal.index' : 'dashboard');
    }
}
