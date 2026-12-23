<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AkunController extends Controller
{
    public function edit() { return view('akun.edit', ['u' => $this->user()]); }

    public function update(Request $r)
    {
        $u = $this->user();
        $r->validate([
            'lama' => 'required|current_password',
            'baru' => ['required', 'confirmed', 'different:lama', Password::min(10)->letters()->numbers()],
            'email' => 'nullable|email|max:150',
        ], [], ['lama' => 'kata sandi lama', 'baru' => 'kata sandi baru']);
        $u->update(['password' => $r->baru, 'must_change' => false, 'email' => $r->email]);
        audit('ganti_sandi');
        return redirect()->route('home')->with('ok', 'Kata sandi berhasil diganti.');
    }
}
