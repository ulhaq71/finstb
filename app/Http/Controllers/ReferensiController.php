<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\Coa;
use App\Services\Akuntansi;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\RefData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Kode rekening (akun anggaran), unit kerja, dan sumber dana. */
class ReferensiController extends Controller
{
    private const MODEL = ['akun' => AkunAnggaran::class, 'unit' => UnitKerja::class, 'sumber' => SumberDana::class, 'coa' => Coa::class];
    private const TABLE = ['akun' => 'akun_anggaran', 'unit' => 'unit_kerja', 'sumber' => 'sumber_dana', 'coa' => 'coa'];

    public function index(Request $r)
    {
        RefData::syncUnitProdi();
        $tab = in_array($r->tab, ['coa', 'akun', 'unit', 'sumber'], true) ? $r->tab : 'coa';
        return view('referensi.index', [
            'tab' => $tab,
            'akun' => AkunAnggaran::with('coa')->orderBy('kode')->get()->groupBy('kelompok'),
            'coa' => Coa::orderBy('kode')->get(),
            'coaPost' => Akuntansi::pilihan(),
            'unit' => UnitKerja::with('prodi')->orderBy('kode')->get(),
            'sumber' => SumberDana::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $r, string $jenis) { return $this->save($r, $jenis, new (self::MODEL[$jenis])()); }
    public function update(Request $r, string $jenis, int $id) { return $this->save($r, $jenis, (self::MODEL[$jenis])::findOrFail($id)); }

    private function save(Request $r, string $jenis, $m)
    {
        $rules = [
            'kode' => ['required', 'regex:/^[A-Za-z0-9._-]{1,20}$/', Rule::unique(self::TABLE[$jenis])->ignore($m->id)],
            'nama' => 'required|max:150',
        ];
        if ($jenis === 'akun') $rules += ['jenis' => 'required|in:pendapatan,belanja', 'kelompok' => 'nullable|max:80',
            'coa_id' => ['nullable', Rule::exists('coa', 'id')->where('postable', true)]];
        if ($jenis === 'coa') {
            $r->merge(['anggaran' => parse_rupiah($r->anggaran)]);
            $rules['kode'] = ['required', 'regex:/^[0-9][0-9.]{0,19}$/', Rule::unique('coa')->ignore($m->id)];
            $rules += ['normal' => 'required|in:D,K', 'anggaran' => 'nullable|integer|min:0'];
        }
        $d = $r->validate($rules);
        if ($jenis === 'coa') {
            $d['postable'] = $r->boolean('postable');
            $d['anggaran'] = (int) ($d['anggaran'] ?? 0);
            $d['kategori'] = Akuntansi::kategori($d['kode'], $d['normal']);
            if ($m->exists && !$d['postable'] && $m->detail()->exists()) return back()->with('err', 'Akun sudah dipakai di jurnal, tidak bisa dijadikan akun induk.');
        }
        $d['aktif'] = $r->has('aktif') ? $r->boolean('aktif') : ($m->exists ? $m->aktif : true);
        $m->fill($d)->save();
        audit("ref_{$jenis}_simpan", $m->kode);
        return redirect()->route('referensi.index', ['tab' => $jenis])->with('ok', 'Data referensi tersimpan.');
    }

    /** Impor bagan akun dari Excel (.xls/.xlsx) atau CSV: kolom No Coa | Nama Perkiraan | Normal (D/K) | Pos (Y/N) | Anggaran. */
    public function imporCoa(Request $r)
    {
        $r->validate(['berkas' => 'required|file|max:10240|mimes:xls,xlsx,csv,txt']);
        $path = $r->file('berkas')->getRealPath();
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            if (method_exists($reader, 'listWorksheetNames')) {
                $names = $reader->listWorksheetNames($path);
                $pilih = collect($names)->first(fn ($n) => preg_match('/coa|akun|perkiraan/i', $n)) ?? $names[0];
                $reader->setLoadSheetsOnly([$pilih]);
            }
            $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->with('err', 'Berkas tidak bisa dibaca: ' . $e->getMessage());
        }
        $baru = $ubah = $lewat = 0; $seen = [];
        foreach ($rows as $row) {
            $kode = preg_replace('/\.0+$/', '', trim((string) ($row[0] ?? '')));
            $nama = trim((string) ($row[1] ?? ''));
            if (!preg_match('/^[0-9][0-9.]{0,19}$/', $kode) || $nama === '' || isset($seen[$kode])) { $lewat++; continue; }
            $seen[$kode] = true;
            $normal = strtoupper(substr(trim((string) ($row[2] ?? '')), 0, 1)) === 'K' ? 'K' : 'D';
            $pos = strtoupper(substr(trim((string) ($row[3] ?? 'Y')), 0, 1)) !== 'N';
            $ang = (int) round((float) str_replace([',', ' '], ['', ''], (string) ($row[4] ?? 0)));
            $c = Coa::firstOrNew(['kode' => $kode]);
            if ($c->exists && $c->detail()->exists()) $pos = true; // akun yang sudah dipakai jurnal tetap bisa diposting
            $c->fill(['nama' => mb_substr($nama, 0, 150), 'normal' => $normal, 'postable' => $pos, 'anggaran' => max($ang, 0), 'kategori' => Akuntansi::kategori($kode, $normal)]);
            $c->exists ? $ubah++ : $baru++;
            $c->save();
        }
        Akuntansi::mapDefault();
        audit('coa_impor', "baru=$baru ubah=$ubah");
        return redirect()->route('referensi.index', ['tab' => 'coa'])->with('ok', "Impor kode akun selesai: $baru baru, $ubah diperbarui.");
    }
}
