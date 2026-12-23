<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun nonaktif langsung keluar; akun bertanda wajib ganti sandi diarahkan ke halaman akun. */
class AccountGuard
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && !$u->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->with('err', 'Akun Anda dinonaktifkan.');
        }
        if ($u && $u->must_change && !$request->routeIs('akun.*', 'logout')) {
            return redirect()->route('akun.edit')->with('warn', 'Anda harus mengganti kata sandi terlebih dahulu.');
        }
        return $next($request);
    }
}
