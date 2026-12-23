<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengumuman yang tampil sebagai banner di atas setiap halaman (bisa ditargetkan per peran & periode). */
class PengumumanController extends Controller
{
    public function index() { return view('pengumuman.index', ['rows' => Pengumuman::orderByDesc('id')->get()]); }
    public function create() { return view('pengumuman.form', ['p' => new Pengumuman(['tipe' => 'info']), 'roles' => User::ROLES]); }
    public function edit(Pengumuman $pengumuman) { return view('pengumuman.form', ['p' => $pengumuman, 'roles' => User::ROLES]); }

    public function store(Request $r)
    {
        Pengumuman::create($this->valid($r) + ['dibuat_oleh' => auth()->id()]);
        audit('pengumuman_tambah', $r->judul);
        return redirect()->route('pengumuman.index')->with('ok', 'Pengumuman diterbitkan.');
    }

    public function update(Request $r, Pengumuman $pengumuman)
    {
        $pengumuman->update($this->valid($r));
        return redirect()->route('pengumuman.index')->with('ok', 'Pengumuman diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $pengumuman->delete();
        return back()->with('ok', 'Pengumuman dihapus.');
    }

    private function valid(Request $r): array
    {
        $d = $r->validate([
            'judul' => 'required|max:150', 'isi' => 'required|max:1000', 'tipe' => 'required|in:info,penting,sukses',
            'mulai' => 'nullable|date', 'selesai' => 'nullable|date|after_or_equal:mulai',
            'roles' => 'nullable|array', 'roles.*' => Rule::in(array_keys(User::ROLES)),
        ]);
        $d['roles'] = !empty($d['roles']) && count($d['roles']) < count(User::ROLES) ? array_values($d['roles']) : null;
        return $d;
    }
}
