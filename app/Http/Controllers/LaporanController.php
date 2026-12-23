<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\Tagihan;
use App\Services\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private function base()
    {
        $scope = $this->user()->prodiScope();
        return DB::table('tagihan as t')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')->join('prodi as p', 'p.id', '=', 'm.prodi_id')
            ->when($scope, fn ($q) => $q->where('m.prodi_id', $scope));
    }

    /** Rekap per prodi & per jenis biaya, bisa difilter periode. */
    public function index(Request $r)
    {
        $per = (string) $r->periode;
        $q = fn () => $this->base()->where('t.status', '<>', 'batal')->when($per !== '', fn ($x) => $x->where('t.periode', $per));
        $prodi = $q()->groupBy('p.kode', 'p.nama')->selectRaw('p.kode, p.nama, COUNT(DISTINCT t.mahasiswa_id) mhs, SUM(t.jumlah) j, SUM(t.terbayar) b, SUM(t.potongan) pot')->orderBy('p.kode')->get();
        $biaya = $q()->join('jenis_biaya as jb', 'jb.id', '=', 't.jenis_biaya_id')->groupBy('jb.kode', 'jb.nama')
            ->selectRaw('jb.kode, jb.nama, COUNT(*) n, SUM(t.jumlah) j, SUM(t.terbayar) b')->orderBy('jb.kode')->get();

        if ($f = Export::format()) {
            $rows = $prodi->map(fn ($x) => [$x->kode, $x->nama, $x->mhs, $x->j, $x->pot, $x->b, $x->j - $x->b, pct($x->b, $x->j) . '%'])->all();
            return Export::table($f, 'rekap_prodi_' . date('Ymd'), 'Rekap Tagihan per Prodi' . ($per ? " — $per" : ''),
                ['Kode', 'Prodi', 'Mahasiswa', 'Tagihan', 'Potongan', 'Terbayar', 'Sisa', 'Rasio'], $rows,
                ['money' => [3, 4, 5, 6], 'footer' => ['TOTAL', '', $prodi->sum('mhs'), $prodi->sum('j'), $prodi->sum('pot'), $prodi->sum('b'), $prodi->sum('j') - $prodi->sum('b'), pct($prodi->sum('b'), $prodi->sum('j')) . '%']]);
        }
        $chart = ['type' => 'bar', 'labels' => $prodi->pluck('kode')->all(), 'datasets' => [
            ['label' => 'Terbayar', 'data' => $prodi->pluck('b')->map(fn ($v) => (int) $v)->all(), 'series' => 1],
            ['label' => 'Sisa', 'data' => $prodi->map(fn ($x) => (int) ($x->j - $x->b))->all(), 'series' => 2],
        ]];
        return view('laporan.index', ['prodi' => $prodi, 'biaya' => $biaya, 'chart' => $chart, 'per' => $per,
            'periodeList' => Tagihan::distinct()->orderByDesc('periode')->pluck('periode')]);
    }

    public function tunggakan(Request $r)
    {
        $today = now()->toDateString();
        $scope = $this->user()->prodiScope();
        $q = $this->base()->whereIn('t.status', ['belum', 'sebagian'])->where('t.jatuh_tempo', '<', $today)
            ->when(!$scope && $r->filled('prodi'), fn ($x) => $x->where('m.prodi_id', (int) $r->prodi));
        $rows = (clone $q)->groupBy('m.id', 'm.nim', 'm.nama', 'm.hp', 'p.kode')
            ->selectRaw('m.id, m.nim, m.nama, m.hp, p.kode pk, COUNT(*) n, SUM(t.jumlah - t.terbayar) sisa, MIN(t.jatuh_tempo) tertua')->orderByDesc('sisa')->limit(2000)->get();
        $rows->each(fn ($x) => $x->hari = (int) Carbon::parse($x->tertua)->diffInDays(now()->startOfDay()));

        if ($f = Export::format()) {
            return Export::table($f, 'tunggakan_' . $today, 'Laporan Tunggakan per ' . tgl($today), ['NIM', 'Nama', 'Prodi', 'Jml Tagihan', 'Sisa', 'Jatuh Tempo Tertua', 'Terlambat (hari)'],
                $rows->map(fn ($x) => [$x->nim, $x->nama, $x->pk, $x->n, $x->sisa, tgl($x->tertua), $x->hari])->all(),
                ['money' => [4], 'footer' => ['TOTAL', $rows->count() . ' mahasiswa', '', $rows->sum('n'), $rows->sum('sisa'), '', '']]);
        }
        // Aging per bucket & per prodi
        $buckets = ['1–30 hari' => 30, '31–60 hari' => 60, '61–90 hari' => 90, '91–180 hari' => 180, '> 180 hari' => PHP_INT_MAX];
        $aging = array_fill_keys(array_keys($buckets), 0); $agingN = $aging;
        foreach ((clone $q)->select('t.jatuh_tempo', DB::raw('t.jumlah - t.terbayar AS sisa'))->get() as $x) {
            $d = (int) Carbon::parse($x->jatuh_tempo)->diffInDays(now()->startOfDay());
            foreach ($buckets as $k => $max) if ($d <= $max) { $aging[$k] += (int) $x->sisa; $agingN[$k]++; break; }
        }
        $perProdi = (clone $q)->groupBy('p.kode')->selectRaw('p.kode, SUM(t.jumlah - t.terbayar) sisa')->orderByDesc('sisa')->get();
        $chartAging = ['type' => 'bar', 'labels' => array_keys($aging), 'datasets' => [['label' => 'Sisa tunggakan', 'data' => array_values($aging), 'color' => 'status-critical']]];
        $chartProdi = ['type' => 'bar', 'horizontal' => true, 'labels' => $perProdi->pluck('kode')->all(), 'datasets' => [['label' => 'Tunggakan', 'data' => $perProdi->pluck('sisa')->map(fn ($v) => (int) $v)->all(), 'series' => 1]]];
        return view('laporan.tunggakan', compact('rows', 'chartAging', 'chartProdi', 'aging', 'agingN') + ['prodi' => Prodi::orderBy('kode')->get()]);
    }

    public function harian(Request $r)
    {
        $d1 = $r->dari && strtotime($r->dari) ? $r->dari : now()->startOfMonth()->toDateString();
        $d2 = $r->sampai && strtotime($r->sampai) ? $r->sampai : now()->toDateString();
        $scope = $this->user()->prodiScope();
        $rows = DB::table('pembayaran as y')->join('tagihan as t', 't.id', '=', 'y.tagihan_id')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')
            ->where('y.status', 'valid')->whereBetween('y.tanggal', [$d1, $d2])->when($scope, fn ($q) => $q->where('m.prodi_id', $scope))
            ->groupBy('y.tanggal', 'y.metode')->selectRaw('y.tanggal, y.metode, COUNT(*) n, SUM(y.jumlah) total')->orderByDesc('y.tanggal')->orderBy('y.metode')->get();
        if ($f = Export::format()) {
            return Export::table($f, "penerimaan_{$d1}_{$d2}", 'Laporan Penerimaan ' . tgl($d1) . ' – ' . tgl($d2), ['Tanggal', 'Metode', 'Transaksi', 'Total'],
                $rows->map(fn ($x) => [tgl($x->tanggal), $x->metode, $x->n, $x->total])->all(), ['money' => [3], 'footer' => ['TOTAL', '', $rows->sum('n'), $rows->sum('total')]]);
        }
        $daily = [];
        for ($d = Carbon::parse($d1); $d->lte(Carbon::parse($d2)) && count($daily) < 370; $d->addDay()) $daily[$d->toDateString()] = 0;
        foreach ($rows as $x) if (isset($daily[$x->tanggal])) $daily[$x->tanggal] += (int) $x->total;
        $chart = ['type' => count($daily) > 45 ? 'line' : 'bar', 'labels' => array_map(fn ($k) => tgl($k, 'd/m'), array_keys($daily)),
            'datasets' => [['label' => 'Penerimaan', 'data' => array_values($daily), 'series' => 1]]];
        $metode = $rows->groupBy('metode')->map(fn ($g) => $g->sum('total'))->sortDesc();
        return view('laporan.harian', compact('rows', 'd1', 'd2', 'chart', 'metode'));
    }
}
