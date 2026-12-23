<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use App\Models\Cicilan;
use App\Models\JenisBiaya;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Services\Export;
use App\Services\TagihanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TagihanController extends Controller
{
    public function index(Request $r)
    {
        $u = $this->user(); $scope = $u->prodiScope();
        $q = Tagihan::query()->with(['mahasiswa.prodi', 'jenisBiaya'])
            ->join('mahasiswa as m', 'm.id', '=', 'tagihan.mahasiswa_id')->select('tagihan.*')
            ->when($scope, fn ($x) => $x->where('m.prodi_id', $scope))
            ->when(!$scope && $r->filled('prodi'), fn ($x) => $x->where('m.prodi_id', (int) $r->prodi))
            ->when($r->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('m.nim', 'like', like_escape($r->q))->orWhere('m.nama', 'like', like_escape($r->q))))
            ->when(in_array($r->status, ['belum', 'sebagian', 'lunas', 'batal'], true), fn ($x) => $x->where('tagihan.status', $r->status))
            ->when($r->filled('periode'), fn ($x) => $x->where('tagihan.periode', $r->periode))
            ->when($r->filled('biaya'), fn ($x) => $x->where('tagihan.jenis_biaya_id', (int) $r->biaya))
            ->when($r->tunggak === '1', fn ($x) => $x->whereIn('tagihan.status', ['belum', 'sebagian'])->where('tagihan.jatuh_tempo', '<', now()->toDateString()));

        $tot = (clone $q)->where('tagihan.status', '<>', 'batal')->reorder()
            ->select(DB::raw('COALESCE(SUM(tagihan.jumlah),0) j, COALESCE(SUM(tagihan.terbayar),0) b, COUNT(*) n'))->toBase()->first();

        if ($f = Export::format()) {
            $rows = $q->orderBy('m.nim')->limit(20000)->get()->map(fn ($t) => [$t->mahasiswa->nim, $t->mahasiswa->nama, $t->mahasiswa->prodi->kode, $t->jenisBiaya->nama,
                $t->periode, tgl($t->jatuh_tempo), $t->jumlah, $t->potongan, $t->terbayar, $t->sisa, $t->status])->all();
            return Export::table($f, 'tagihan_' . date('Ymd'), 'Daftar Tagihan',
                ['NIM', 'Nama', 'Prodi', 'Biaya', 'Periode', 'Jatuh Tempo', 'Tagihan', 'Potongan', 'Terbayar', 'Sisa', 'Status'], $rows,
                ['money' => [6, 7, 8, 9], 'footer' => ['TOTAL', '', '', '', '', '', (int) $tot->j, '', (int) $tot->b, (int) $tot->j - (int) $tot->b, '']]);
        }
        $rows = $q->orderByDesc('tagihan.jatuh_tempo')->orderByDesc('tagihan.id')->paginate(20)->withQueryString();
        return view('tagihan.index', [
            'rows' => $rows, 'tot' => $tot,
            'prodi' => Prodi::orderBy('kode')->get(), 'biaya' => JenisBiaya::orderBy('kode')->get(),
            'periode' => Tagihan::distinct()->orderByDesc('periode')->pluck('periode'),
        ]);
    }

    public function show(Tagihan $tagihan)
    {
        $t = $tagihan->load(['mahasiswa.prodi', 'jenisBiaya']);
        $this->cekProdi($t->mahasiswa->prodi_id);
        return view('tagihan.show', [
            't' => $t, 'cic' => TagihanService::cicilanRows($t),
            'bayar' => $t->pembayaran()->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'beasiswa' => Beasiswa::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('tagihan.create', [
            'biaya' => JenisBiaya::where('aktif', true)->orderBy('kode')->get(),
            'prodi' => Prodi::withCount(['mahasiswa' => fn ($q) => $q->where('status', 'aktif')])->orderBy('kode')->get(),
            'angkatan' => Mahasiswa::where('status', 'aktif')->distinct()->orderByDesc('angkatan')->pluck('angkatan'),
        ]);
    }

    public function store(Request $r)
    {
        $r->merge(['jumlah' => parse_rupiah($r->jumlah)]);
        $d = $r->validate([
            'biaya_id' => ['required', \Illuminate\Validation\Rule::exists('jenis_biaya', 'id')->where('aktif', true)],
            'periode' => ['required', 'regex:/^[0-9A-Za-z\/ .-]{3,30}$/'],
            'jumlah' => 'required|integer|min:1',
            'jatuh_tempo' => 'required|date_format:Y-m-d',
            'prodi_id' => 'nullable|array', 'prodi_id.*' => 'integer|exists:prodi,id',
            'angkatan' => 'nullable|array', 'angkatan.*' => 'integer',
        ], [], ['biaya_id' => 'jenis biaya', 'jumlah' => 'nominal']);

        $made = 0; $skipped = 0; $diskon = 0;
        DB::transaction(function () use ($d, &$made, &$skipped, &$diskon) {
            $list = Mahasiswa::where('status', 'aktif')
                ->when(!empty($d['prodi_id']), fn ($q) => $q->whereIn('prodi_id', $d['prodi_id']))
                ->when(!empty($d['angkatan']), fn ($q) => $q->whereIn('angkatan', $d['angkatan']))->pluck('id');
            $bid = (int) $d['biaya_id']; $jml = (int) $d['jumlah'];
            foreach ($list as $mid) {
                if (Tagihan::where(['mahasiswa_id' => $mid, 'jenis_biaya_id' => $bid, 'periode' => $d['periode']])->exists()) { $skipped++; continue; }
                [$pot, $names] = TagihanService::potonganOtomatis($mid, $bid, $d['periode'], $jml);
                $net = $jml - $pot;
                if ($pot > 0) $diskon++;
                Tagihan::create(['mahasiswa_id' => $mid, 'jenis_biaya_id' => $bid, 'periode' => $d['periode'], 'jumlah' => $net, 'terbayar' => 0,
                    'jatuh_tempo' => $d['jatuh_tempo'], 'status' => $net === 0 ? 'lunas' : 'belum',
                    'jumlah_awal' => $pot > 0 ? $jml : null, 'potongan' => $pot, 'ket_potongan' => $pot > 0 ? mb_substr(implode('; ', $names), 0, 150) : null]);
                $made++;
            }
        });
        audit('tagihan_generate', "biaya={$d['biaya_id']} periode={$d['periode']} dibuat=$made dilewati=$skipped berpotongan=$diskon");
        return redirect()->route('tagihan.index', ['periode' => $d['periode']])->with('ok', "$made tagihan dibuat"
            . ($diskon ? " ($diskon di antaranya mendapat potongan beasiswa)" : '') . ($skipped ? ", $skipped dilewati karena sudah ada." : '.'));
    }

    public function batal(Tagihan $tagihan)
    {
        $err = DB::transaction(function () use ($tagihan) {
            $t = Tagihan::lockForUpdate()->find($tagihan->id);
            if ($t->status === 'batal') return 'Tagihan sudah dibatalkan.';
            if ((int) $t->terbayar > 0) return 'Tagihan sudah memiliki pembayaran. Void pembayaran terlebih dahulu.';
            $t->update(['status' => 'batal']);
            return null;
        });
        if ($err) return back()->with('err', $err);
        audit('tagihan_batal', (string) $tagihan->id);
        return back()->with('ok', 'Tagihan dibatalkan.');
    }

    public function cicilan(Request $r, Tagihan $tagihan)
    {
        $d = $r->validate(['n' => 'required|integer|min:2|max:12', 'pertama' => 'required|date_format:Y-m-d', 'interval' => 'required|integer|min:1|max:6'],
            [], ['n' => 'jumlah cicilan', 'interval' => 'jarak antar cicilan']);
        $err = DB::transaction(function () use ($tagihan, $d) {
            $t = Tagihan::lockForUpdate()->find($tagihan->id);
            if (!$t->terbuka || (int) $t->jumlah <= 0) return 'Tagihan ini tidak dapat dicicil.';
            if (Cicilan::where('tagihan_id', $t->id)->exists()) return 'Jadwal cicilan sudah ada. Hapus terlebih dahulu untuk membuat ulang.';
            $n = (int) $d['n']; $base = intdiv((int) $t->jumlah, $n);
            for ($k = 1; $k <= $n; $k++) {
                Cicilan::create(['tagihan_id' => $t->id, 'urutan' => $k, 'jumlah' => $k === $n ? (int) $t->jumlah - $base * ($n - 1) : $base,
                    'jatuh_tempo' => add_months($d['pertama'], ($k - 1) * (int) $d['interval'])]);
            }
            TagihanService::syncJatuhTempo($t);
            return null;
        });
        if ($err) return back()->with('err', $err);
        audit('cicilan_buat', "tagihan={$tagihan->id} n={$d['n']}");
        return back()->with('ok', 'Jadwal cicilan dibuat.');
    }

    public function cicilanHapus(Tagihan $tagihan)
    {
        Cicilan::where('tagihan_id', $tagihan->id)->delete();
        audit('cicilan_hapus', "tagihan={$tagihan->id}");
        return back()->with('ok', 'Jadwal cicilan dihapus.');
    }

    public function potongan(Request $r, Tagihan $tagihan)
    {
        $err = DB::transaction(function () use ($r, $tagihan) {
            $t = Tagihan::lockForUpdate()->find($tagihan->id);
            if (!$t->terbuka) return 'Potongan hanya untuk tagihan yang belum lunas.';
            if (Cicilan::where('tagihan_id', $t->id)->exists()) return 'Hapus jadwal cicilan terlebih dahulu sebelum mengubah potongan.';
            $base = (int) $t->jumlah;
            if ($bid = (int) $r->beasiswa_id) {
                $b = Beasiswa::where('aktif', true)->find($bid);
                if (!$b) return 'Beasiswa tidak valid.';
                $pot = $b->tipe === 'persen' ? (int) round($base * (int) $b->nilai / 100) : (int) $b->nilai;
                $label = $b->nama;
            } else {
                $pot = parse_rupiah($r->nominal);
                $label = mb_substr(trim((string) $r->ket), 0, 60) ?: 'Potongan manual';
            }
            if ($pot <= 0) return 'Nominal potongan harus lebih dari 0.';
            $pot = min($pot, $base - (int) $t->terbayar);
            if ($pot <= 0) return 'Tidak ada sisa tagihan yang dapat dipotong.';
            $newJ = $base - $pot;
            $t->update(['jumlah' => $newJ, 'jumlah_awal' => $t->jumlah_awal ?? $base, 'potongan' => (int) $t->potongan + $pot,
                'ket_potongan' => mb_substr(trim(($t->ket_potongan ? $t->ket_potongan . '; ' : '') . $label), 0, 150),
                'status' => Tagihan::statusDari($newJ, (int) $t->terbayar)]);
            return null;
        });
        if ($err) return back()->with('err', $err);
        audit('potongan_beri', "tagihan={$tagihan->id}");
        return back()->with('ok', 'Potongan diterapkan.');
    }

    public function potonganCabut(Tagihan $tagihan)
    {
        $err = DB::transaction(function () use ($tagihan) {
            $t = Tagihan::lockForUpdate()->find($tagihan->id);
            if ((int) $t->potongan <= 0) return 'Tidak ada potongan pada tagihan ini.';
            if ($t->status === 'batal') return 'Tagihan batal tidak dapat diubah.';
            if (Cicilan::where('tagihan_id', $t->id)->exists()) return 'Hapus jadwal cicilan terlebih dahulu.';
            $j = (int) $t->jumlah_awal;
            $t->update(['jumlah' => $j, 'potongan' => 0, 'jumlah_awal' => null, 'ket_potongan' => null, 'status' => Tagihan::statusDari($j, (int) $t->terbayar)]);
            return null;
        });
        if ($err) return back()->with('err', $err);
        audit('potongan_cabut', "tagihan={$tagihan->id}");
        return back()->with('ok', 'Potongan dicabut, nominal tagihan dikembalikan.');
    }
}
