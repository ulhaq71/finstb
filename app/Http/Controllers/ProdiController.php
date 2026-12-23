<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Services\RefData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdiController extends Controller
{
    public function index()
    {
        $rows = Prodi::withCount(['mahasiswa', 'mahasiswa as aktif_count' => fn ($q) => $q->where('status', 'aktif')])->orderBy('kode')->get();
        return view('prodi.index', compact('rows'));
    }

    public function create() { return view('prodi.form', ['p' => new Prodi(['jenjang' => 'S1'])]); }
    public function edit(Prodi $prodi) { return view('prodi.form', ['p' => $prodi]); }

    public function store(Request $r) { return $this->save($r, new Prodi()); }
    public function update(Request $r, Prodi $prodi) { return $this->save($r, $prodi); }

    private function save(Request $r, Prodi $p)
    {
        $d = $r->validate([
            'kode' => ['required', 'regex:/^[A-Za-z0-9._-]{2,20}$/', Rule::unique('prodi')->ignore($p->id)],
            'nama' => 'required|max:120',
            'jenjang' => 'required|in:D3,D4,S1,S2,S3',
        ]);
        $p->fill($d)->save();
        RefData::syncUnitProdi();
        audit('prodi_simpan', $p->kode);
        return redirect()->route('prodi.index')->with('ok', 'Program studi tersimpan.');
    }

    public function destroy(Prodi $prodi)
    {
        if ($prodi->mahasiswa()->exists()) return back()->with('err', 'Prodi masih memiliki mahasiswa sehingga tidak dapat dihapus.');
        try { $prodi->unit()?->delete(); $prodi->delete(); } catch (\Throwable) { return back()->with('err', 'Prodi sudah dipakai data lain.'); }
        audit('prodi_hapus', $prodi->kode);
        return back()->with('ok', 'Program studi dihapus.');
    }
}
