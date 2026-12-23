<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\JenisBiaya;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JenisBiayaController extends Controller
{
    public function index()
    {
        $rows = JenisBiaya::with('akun')->withCount('tagihan')->orderBy('kode')->get();
        return view('biaya.index', compact('rows'));
    }

    public function create() { return $this->form(new JenisBiaya(['aktif' => true])); }
    public function edit(JenisBiaya $biaya) { return $this->form($biaya); }

    private function form(JenisBiaya $b)
    {
        $akun = AkunAnggaran::where('jenis', 'pendapatan')->where('aktif', true)->orderBy('kode')->get();
        return view('biaya.form', compact('b', 'akun'));
    }

    public function store(Request $r) { return $this->save($r, new JenisBiaya()); }
    public function update(Request $r, JenisBiaya $biaya) { return $this->save($r, $biaya); }

    private function save(Request $r, JenisBiaya $b)
    {
        $r->merge(['nominal_default' => parse_rupiah($r->nominal_default)]);
        $d = $r->validate([
            'kode' => ['required', 'regex:/^[A-Za-z0-9._-]{2,20}$/', Rule::unique('jenis_biaya')->ignore($b->id)],
            'nama' => 'required|max:120',
            'nominal_default' => 'integer|min:0',
            'akun_id' => ['nullable', Rule::exists('akun_anggaran', 'id')->where('jenis', 'pendapatan')],
        ]);
        $d['aktif'] = $r->boolean('aktif');
        $b->fill($d)->save();
        audit('biaya_simpan', $b->kode);
        return redirect()->route('biaya.index')->with('ok', 'Jenis biaya tersimpan.');
    }

    public function destroy(JenisBiaya $biaya)
    {
        if (\App\Models\Tagihan::where('jenis_biaya_id', $biaya->id)->exists()) return back()->with('err', 'Jenis biaya sudah dipakai tagihan. Nonaktifkan saja.');
        $biaya->delete();
        audit('biaya_hapus', $biaya->kode);
        return back()->with('ok', 'Jenis biaya dihapus.');
    }
}
