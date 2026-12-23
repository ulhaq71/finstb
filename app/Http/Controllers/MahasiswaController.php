<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\User;
use App\Services\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function index(Request $r)
    {
        $scope = $this->user()->prodiScope();
        $q = Mahasiswa::query()->with('prodi')
            ->withSum(['tagihan as total_tagihan' => fn ($t) => $t->where('status', '<>', 'batal')], 'jumlah')
            ->withSum(['tagihan as total_bayar' => fn ($t) => $t->where('status', '<>', 'batal')], 'terbayar')
            ->when($scope, fn ($x) => $x->where('prodi_id', $scope))
            ->when(!$scope && $r->filled('prodi'), fn ($x) => $x->where('prodi_id', (int) $r->prodi))
            ->when($r->filled('angkatan'), fn ($x) => $x->where('angkatan', (int) $r->angkatan))
            ->when(in_array($r->status, Mahasiswa::STATUS, true), fn ($x) => $x->where('status', $r->status))
            ->when($r->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('nim', 'like', like_escape($r->q))->orWhere('nama', 'like', like_escape($r->q))))
            ->orderBy('nim');

        if ($f = Export::format()) {
            $rows = $q->limit(20000)->get()->map(fn ($m) => [$m->nim, $m->nama, $m->prodi->kode, $m->angkatan, $m->status, $m->email, $m->hp,
                (int) $m->total_tagihan, (int) $m->total_bayar, (int) $m->total_tagihan - (int) $m->total_bayar])->all();
            return Export::table($f, 'mahasiswa_' . date('Ymd'), 'Daftar Mahasiswa',
                ['NIM', 'Nama', 'Prodi', 'Angkatan', 'Status', 'Email', 'HP', 'Tagihan', 'Terbayar', 'Sisa'], $rows, ['money' => [7, 8, 9]]);
        }
        $rows = $q->paginate(20)->withQueryString();
        $prodi = Prodi::orderBy('kode')->get();
        $angkatan = Mahasiswa::when($scope, fn ($x) => $x->where('prodi_id', $scope))->distinct()->orderByDesc('angkatan')->pluck('angkatan');
        return view('mahasiswa.index', compact('rows', 'prodi', 'angkatan'));
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $this->cekProdi($mahasiswa->prodi_id);
        $m = $mahasiswa->load(['prodi', 'user', 'potongan.beasiswa', 'potongan.jenisBiaya']);
        $tagihan = $m->tagihan()->with('jenisBiaya')->orderByDesc('jatuh_tempo')->get();
        $bayar = Pembayaran::with('tagihan.jenisBiaya')->whereIn('tagihan_id', $tagihan->pluck('id'))->orderByDesc('tanggal')->orderByDesc('id')->get();
        $aktif = $tagihan->where('status', '<>', 'batal');
        $sum = ['tagihan' => $aktif->sum('jumlah'), 'bayar' => $aktif->sum('terbayar'), 'potongan' => $aktif->sum('potongan')];
        $sum['sisa'] = $sum['tagihan'] - $sum['bayar'];
        $telat = $aktif->filter(fn ($t) => $t->terbuka && $t->jatuh_tempo->toDateString() < now()->toDateString())->sum(fn ($t) => $t->sisa);
        return view('mahasiswa.show', compact('m', 'tagihan', 'bayar', 'sum', 'telat'));
    }

    public function create() { return $this->form(new Mahasiswa(['status' => 'aktif', 'angkatan' => now()->year])); }
    public function edit(Mahasiswa $mahasiswa) { return $this->form($mahasiswa); }

    private function form(Mahasiswa $m) { return view('mahasiswa.form', ['m' => $m, 'prodi' => Prodi::orderBy('kode')->get()]); }

    public function store(Request $r) { return $this->save($r, new Mahasiswa()); }
    public function update(Request $r, Mahasiswa $mahasiswa) { return $this->save($r, $mahasiswa); }

    private function save(Request $r, Mahasiswa $m)
    {
        $d = $r->validate([
            'nim' => ['required', 'regex:/^[A-Za-z0-9._-]{3,30}$/', Rule::unique('mahasiswa')->ignore($m->id)],
            'nama' => 'required|max:150',
            'prodi_id' => 'required|exists:prodi,id',
            'angkatan' => 'required|integer|min:1990|max:' . (now()->year + 1),
            'status' => ['required', Rule::in(Mahasiswa::STATUS)],
            'email' => 'nullable|email|max:150',
            'hp' => 'nullable|max:30',
        ]);
        DB::transaction(function () use ($m, $d) {
            $m->fill($d)->save();
            User::where('mahasiswa_id', $m->id)->update(['username' => $m->nim, 'nama' => $m->nama]);
        });
        audit($m->wasRecentlyCreated ? 'mhs_tambah' : 'mhs_ubah', $m->nim);
        return redirect()->route('mahasiswa.show', $m)->with('ok', 'Data mahasiswa tersimpan.');
    }

    /** Buat atau reset akun login portal mahasiswa (username = NIM). */
    public function akun(Mahasiswa $mahasiswa)
    {
        $pw = Str::password(12, symbols: false);
        $u = User::where('mahasiswa_id', $mahasiswa->id)->first();
        if ($u) {
            $u->update(['password' => $pw, 'must_change' => true, 'aktif' => true]);
            audit('mhs_reset_akun', $mahasiswa->nim);
        } else {
            if (User::where('username', $mahasiswa->nim)->exists()) return back()->with('err', 'Nama pengguna sama dengan NIM sudah dipakai akun lain.');
            User::create(['username' => $mahasiswa->nim, 'nama' => $mahasiswa->nama, 'email' => $mahasiswa->email, 'password' => $pw,
                'role' => 'mahasiswa', 'mahasiswa_id' => $mahasiswa->id, 'must_change' => true]);
            audit('mhs_buat_akun', $mahasiswa->nim);
        }
        return back()->with('secret', ['user' => $mahasiswa->nim, 'pass' => $pw]);
    }

    public function importForm() { return view('mahasiswa.import', ['prodi' => Prodi::orderBy('kode')->get()]); }

    public function importTemplate()
    {
        return response("nim;nama;kode_prodi;angkatan;email;hp\n2026001;Contoh Mahasiswa;" . (Prodi::value('kode') ?? 'TI') . ";" . now()->year . ";contoh@mail.com;08123456789\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="template_mahasiswa.csv"',
        ]);
    }

    public function import(Request $r)
    {
        $r->validate(['csv' => 'required|file|max:2048|mimes:csv,txt']);
        $fh = fopen($r->file('csv')->getRealPath(), 'r');
        $first = (string) fgets($fh);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($fh);
        $prodiMap = Prodi::pluck('id', 'kode')->mapWithKeys(fn ($id, $k) => [strtoupper($k) => $id])->all();
        $ok = 0; $upd = 0; $skip = []; $line = 0; $timpa = $r->boolean('timpa');
        DB::transaction(function () use ($fh, $delim, $prodiMap, $timpa, &$ok, &$upd, &$skip, &$line) {
            while (($c = fgetcsv($fh, 2000, $delim)) !== false) {
                $line++;
                if ($line === 1 && strtolower(trim($c[0] ?? '', "\xEF\xBB\xBF \t")) === 'nim') continue;
                if (count($c) < 4) { $skip[] = $line; continue; }
                $c = array_map('trim', $c);
                [$nim, $nama, $kp, $ang] = $c;
                $pid = $prodiMap[strtoupper($kp)] ?? 0;
                if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $nim) || $nama === '' || mb_strlen($nama) > 150 || !$pid || !ctype_digit($ang)
                    || (int) $ang < 1990 || (int) $ang > now()->year + 1) { $skip[] = $line; continue; }
                $data = ['nama' => $nama, 'prodi_id' => $pid, 'angkatan' => (int) $ang,
                    'email' => filter_var($c[4] ?? '', FILTER_VALIDATE_EMAIL) ?: null, 'hp' => mb_substr($c[5] ?? '', 0, 30) ?: null];
                $ex = Mahasiswa::where('nim', $nim)->first();
                if ($ex) {
                    if ($timpa) { $ex->update($data); $upd++; } else $skip[] = $line;
                    continue;
                }
                Mahasiswa::create($data + ['nim' => $nim, 'status' => 'aktif']);
                $ok++;
            }
        });
        fclose($fh);
        audit('mhs_import', "baru=$ok ubah=$upd lewat=" . count($skip));
        return redirect()->route('mahasiswa.index')->with('ok', "$ok mahasiswa baru diimpor" . ($upd ? ", $upd diperbarui" : '') . '.'
            . ($skip ? ' Baris dilewati (tidak valid/duplikat): ' . implode(', ', array_slice($skip, 0, 30)) : ''));
    }
}
