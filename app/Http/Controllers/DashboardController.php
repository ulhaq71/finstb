<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;
use App\Models\RkaDokumen;
use App\Services\Anggaran;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $u = $this->user();
        $scope = $u->prodiScope();
        $today = now()->toDateString();
        $tg = fn () => DB::table('tagihan as t')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')->when($scope, fn ($q) => $q->where('m.prodi_id', $scope));
        $by = fn () => DB::table('pembayaran as y')->join('tagihan as t', 't.id', '=', 'y.tagihan_id')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')
            ->where('y.status', 'valid')->when($scope, fn ($q) => $q->where('m.prodi_id', $scope));

        $tot = $tg()->where('t.status', '<>', 'batal')->selectRaw('COALESCE(SUM(t.jumlah),0) j, COALESCE(SUM(t.terbayar),0) b, COALESCE(SUM(t.potongan),0) p')->first();
        $tunggak = $tg()->whereIn('t.status', ['belum', 'sebagian'])->where('t.jatuh_tempo', '<', $today);
        $s = [
            'tagihan' => (int) $tot->j, 'terbayar' => (int) $tot->b, 'potongan' => (int) $tot->p,
            'tunggakan' => (int) (clone $tunggak)->sum(DB::raw('t.jumlah - t.terbayar')),
            'n_tunggak' => (int) (clone $tunggak)->distinct()->count('t.mahasiswa_id'),
            'hari_ini' => (int) $by()->where('y.tanggal', $today)->sum('y.jumlah'),
            'bulan_ini' => (int) $by()->where('y.tanggal', '>=', now()->startOfMonth()->toDateString())->sum('y.jumlah'),
            'bulan_lalu' => (int) $by()->whereBetween('y.tanggal', [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()])->sum('y.jumlah'),
            'mhs' => DB::table('mahasiswa as m')->where('status', 'aktif')->when($scope, fn ($q) => $q->where('m.prodi_id', $scope))->count(),
            'segera' => $tg()->whereIn('t.status', ['belum', 'sebagian'])->whereBetween('t.jatuh_tempo', [$today, now()->addDays((int) setting('wa_hari_sebelum', 7))->toDateString()])->distinct()->count('t.mahasiswa_id'),
        ];
        $s['rasio'] = pct($s['terbayar'], $s['tagihan']);

        // Penerimaan 12 bulan terakhir (grafik garis)
        $bln = [];
        for ($i = 11; $i >= 0; $i--) $bln[now()->startOfMonth()->subMonths($i)->format('Y-m')] = 0;
        foreach ($by()->where('y.tanggal', '>=', array_key_first($bln) . '-01')->select('y.tanggal', 'y.jumlah')->get() as $r) {
            $k = substr($r->tanggal, 0, 7);
            if (isset($bln[$k])) $bln[$k] += (int) $r->jumlah;
        }
        $chartPenerimaan = [
            'type' => 'line',
            'labels' => array_map(fn ($k) => bulan_nama((int) substr($k, 5, 2)) . ' ' . substr($k, 2, 2), array_keys($bln)),
            'datasets' => [['label' => 'Penerimaan', 'data' => array_values($bln), 'series' => 1]],
        ];

        // Komposisi status tagihan (batang bersegmen)
        $status = $tg()->where('t.status', '<>', 'batal')->groupBy('t.status')->selectRaw('t.status, COUNT(*) n')->pluck('n', 'status')->all();

        // Per prodi: tingkat penagihan
        $perProdi = $tg()->join('prodi as p', 'p.id', '=', 'm.prodi_id')->where('t.status', '<>', 'batal')
            ->groupBy('p.id', 'p.kode', 'p.nama')->selectRaw('p.kode, p.nama, SUM(t.jumlah) j, SUM(t.terbayar) b')->orderBy('p.kode')->get();

        // Umur tunggakan (aging)
        $aging = ['1–30 hari' => 0, '31–60 hari' => 0, '61–90 hari' => 0, '> 90 hari' => 0];
        foreach ((clone $tunggak)->select('t.jatuh_tempo', DB::raw('t.jumlah - t.terbayar AS sisa'))->get() as $r) {
            $d = now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($r->jatuh_tempo)->startOfDay(), true);
            $k = $d <= 30 ? '1–30 hari' : ($d <= 60 ? '31–60 hari' : ($d <= 90 ? '61–90 hari' : '> 90 hari'));
            $aging[$k] += (int) $r->sisa;
        }
        $chartAging = ['type' => 'bar', 'labels' => array_keys($aging), 'datasets' => [['label' => 'Sisa tunggakan', 'data' => array_values($aging), 'color' => 'status-critical']]];

        $terbaru = $by()->select('y.id', 'y.no_kuitansi', 'y.tanggal', 'y.jumlah', 'y.metode', 'm.nim', 'm.nama')->orderByDesc('y.id')->limit(6)->get();

        // Anggaran tahun berjalan
        $ang = null; $chartAnggaran = null;
        if ($u->hasRole('admin', 'ketua')) {
            $ang = Anggaran::ringkasan((int) now()->year);
            $labels = array_map(fn ($i) => bulan_nama($i), range(1, 12));
            $chartAnggaran = ['type' => 'bar', 'labels' => $labels, 'datasets' => [
                ['label' => 'Rencana belanja', 'data' => $ang['bulan_rencana_belanja'], 'series' => 1],
                ['label' => 'Realisasi belanja', 'data' => $ang['bulan_realisasi_belanja'], 'series' => 2],
            ]];
            $ang['rka_tunggu'] = RkaDokumen::where('status', 'diajukan')->count();
            $ang['belanja_proses'] = Pengeluaran::whereIn('status', ['diajukan', 'diverifikasi', 'disetujui'])->count();
        }

        return view('dashboard', compact('s', 'chartPenerimaan', 'status', 'perProdi', 'chartAging', 'aging', 'terbaru', 'ang', 'chartAnggaran'));
    }
}
