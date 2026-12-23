<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Pengguna staf (admin, ketua, prodi). Akun mahasiswa dibuat dari halaman mahasiswa. */
class UserController extends Controller
{
    public function index(Request $r)
    {
        $rows = User::with('prodi')->when($r->role, fn ($q) => $q->where('role', $r->role), fn ($q) => $q->where('role', '<>', 'mahasiswa'))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('username', 'like', like_escape($r->q))->orWhere('nama', 'like', like_escape($r->q))))
            ->orderBy('role')->orderBy('username')->paginate(30)->withQueryString();
        return view('users.index', compact('rows'));
    }

    public function create() { return view('users.form', ['u' => new User(['role' => 'admin', 'aktif' => true]), 'prodi' => Prodi::orderBy('kode')->get()]); }
    public function edit(User $user) { return view('users.form', ['u' => $user, 'prodi' => Prodi::orderBy('kode')->get()]); }

    public function store(Request $r)
    {
        $d = $this->valid($r, new User());
        $pw = Str::password(12, symbols: false);
        $u = User::create($d + ['password' => $pw, 'must_change' => true, 'aktif' => true]);
        audit('user_tambah', $u->username);
        return redirect()->route('users.index')->with('secret', ['user' => $u->username, 'pass' => $pw]);
    }

    public function update(Request $r, User $user)
    {
        $d = $this->valid($r, $user);
        if ($user->id === auth()->id() && $d['role'] !== 'admin') return back()->with('err', 'Anda tidak dapat menurunkan peran akun sendiri.');
        $user->update($d);
        audit('user_ubah', $user->username);
        return redirect()->route('users.index')->with('ok', 'Pengguna tersimpan.');
    }

    private function valid(Request $r, User $u): array
    {
        $d = $r->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', Rule::unique('users')->ignore($u->id)],
            'nama' => 'required|max:150',
            'email' => 'nullable|email|max:150',
            'role' => 'required|in:admin,ketua,prodi',
            'prodi_id' => 'nullable|required_if:role,prodi|exists:prodi,id',
        ], ['prodi_id.required_if' => 'Pilih prodi untuk pengguna berperan Prodi.']);
        if ($d['role'] !== 'prodi') $d['prodi_id'] = null;
        return $d;
    }

    public function reset(User $user)
    {
        $pw = Str::password(12, symbols: false);
        $user->update(['password' => $pw, 'must_change' => true]);
        audit('user_reset', $user->username);
        return back()->with('secret', ['user' => $user->username, 'pass' => $pw]);
    }

    public function toggle(User $user)
    {
        if ($user->id === auth()->id()) return back()->with('err', 'Anda tidak dapat menonaktifkan akun sendiri.');
        $user->update(['aktif' => !$user->aktif]);
        audit('user_toggle', $user->username . ' aktif=' . (int) $user->aktif);
        return back()->with('ok', 'Status pengguna diperbarui.');
    }
}
