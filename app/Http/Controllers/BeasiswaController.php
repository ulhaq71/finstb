<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use App\Models\JenisBiaya;
use App\Models\Mahasiswa;
use App\Models\PotonganMhs;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BeasiswaController extends Controller
{
    public function index()
    {
        $rows = Beasiswa::withCount('penerima')->orderBy('kode')->get();
        return view('beasiswa.index', compact('rows'));
    }

    public function create() { return view('beasiswa.form', ['b' => new Beasiswa(['tipe' => 'persen', 'aktif' => true])]); }
    public function edit(Beasiswa $beasiswa) { return view('beasiswa.form', ['b' => $beasiswa]); }
    public function store(Request $r) { return $this->save($r, new Beasiswa()); }
    public function update(Request $r, Beasiswa $beasiswa) { return $this->save($r, $beasiswa); }

    private function save(Request $r, Beasiswa $b)
    {
        $r->merge(['nilai' => parse_rupiah($r->nilai)]);
        $d = $r->validate([
            'kode' => ['required', 'regex:/^[A-Za-z0-9._-]{2,20}$/', Rule::unique('beasiswa')->ignore($b->id)],
            'nama' => 'required|max:120',
            'tipe' => 'required|in:persen,nominal',
            'nilai' => 'required|integer|min:1',
        ]);
        if ($d['tipe'] === 'persen' && $d['nilai'] > 100) return back()->withInput()->with('err', 'Persentase maksimal 100.');
        $d['aktif'] = $r->boolean('aktif');
        $b->fill($d)->save();
        audit('beasiswa_simpan', $b->kode);
        return redirect()->route('beasiswa.index')->with('ok', 'Beasiswa tersimpan.');
    }

    public function destroy(Beasiswa $beasiswa)
    {
        if ($beasiswa->penerima()->exists()) return back()->with('err', 'Beasiswa masih memiliki penerima. Cabut penerima atau nonaktifkan.');
        $beasiswa->delete();
        audit('beasiswa_hapus', $beasiswa->kode);
        return back()->with('ok', 'Beasiswa dihapus.');
    }

    public function penerima(Beasiswa $beasiswa)
    {
        $rows = PotonganMhs::with(['mahasiswa.prodi', 'jenisBiaya'])->where('beasiswa_id', $beasiswa->id)->latest()->get();
        $biaya = JenisBiaya::where('aktif', true)->orderBy('kode')->get();
        return view('beasiswa.penerima', ['b' => $beasiswa, 'rows' => $rows, 'biaya' => $biaya]);
    }

    /** Beri beasiswa ke satu atau beberapa NIM sekaligus (satu NIM per baris). */
    public function beri(Request $r)
    {
        $d = $r->validate([
            'beasiswa_id' => 'required|exists:beasiswa,id',
            'nim' => 'required|string|max:20000',
            'jenis_biaya_id' => 'nullable|exists:jenis_biaya,id',
            'periode' => ['nullable', 'regex:/^[0-9A-Za-z\/ .-]{3,30}$/'],
        ]);
        $nims = array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $d['nim']))));
        $ok = 0; $gagal = [];
        foreach ($nims as $nim) {
            $m = Mahasiswa::where('nim', $nim)->first();
            if (!$m) { $gagal[] = $nim; continue; }
            PotonganMhs::firstOrCreate(['mahasiswa_id' => $m->id, 'beasiswa_id' => $d['beasiswa_id'],
                'jenis_biaya_id' => $d['jenis_biaya_id'] ?: null, 'periode' => $d['periode'] ?: null]);
            $ok++;
        }
        audit('beasiswa_beri', "beasiswa={$d['beasiswa_id']} n=$ok");
        return back()->with($gagal ? 'warn' : 'ok', "$ok mahasiswa ditetapkan sebagai penerima. Potongan otomatis diterapkan saat tagihan massal dibuat."
            . ($gagal ? ' NIM tidak ditemukan: ' . implode(', ', array_slice($gagal, 0, 20)) : ''));
    }

    public function cabut(PotonganMhs $potongan)
    {
        $potongan->delete();
        audit('beasiswa_cabut', "id={$potongan->id}");
        return back()->with('ok', 'Penerima beasiswa dicabut. Tagihan yang sudah terbit tidak berubah.');
    }
}
