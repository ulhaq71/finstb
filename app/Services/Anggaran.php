<?php

namespace App\Services;

use App\Models\AkunAnggaran;
use App\Models\RkaDokumen;
use App\Models\RkaItem;
use App\Models\SumberDana;
use Illuminate\Support\Facades\DB;

/** Perhitungan RKAT: pagu, realisasi pendapatan & belanja, komitmen. */
class Anggaran
{
    public static function batasKetua(): int { return (int) setting('batas_ketua', 5000000); }
    public static function blokir(): bool { return (bool) (int) setting('blokir_lewat_pagu', 1); }

    public static function tahunRange(int $t): array { return [sprintf('%04d-01-01', $t), sprintf('%04d-12-31', $t)]; }

    public static function bagiRata(int $total): array
    {
        $b = intdiv($total, 12); $m = array_fill(1, 12, $b);
        $m[12] += $total - $b * 12;
        return $m;
    }

    private static function sumCols(string $alias = ''): string
    {
        return implode(' + ', array_map(fn ($i) => $alias . "m$i", range(1, 12)));
    }

    public static function paguUnitAkun(int $tahun, int $unit, int $akun): ?int
    {
        $d = RkaDokumen::aktif($tahun);
        if (!$d) return null;
        $v = RkaItem::where('dokumen_id', $d->id)->where('unit_id', $unit)->where('akun_id', $akun)
            ->selectRaw('SUM(' . self::sumCols() . ') AS v')->value('v');
        return $v === null ? null : (int) $v;
    }

    public static function paguTerpakai(int $tahun, int $unit, int $akun, int $exceptId = 0): int
    {
        [$a, $b] = self::tahunRange($tahun);
        return (int) DB::table('pengeluaran')->where('unit_id', $unit)->where('akun_id', $akun)->where('id', '<>', $exceptId)
            ->whereBetween('tanggal', [$a, $b])->whereIn('status', ['diajukan', 'diverifikasi', 'disetujui', 'dibayar'])->sum('jumlah');
    }

    /** Pesan error bila melampaui pagu (dan pemblokiran aktif); null bila lolos. */
    public static function cekPagu(int $unit, int $akun, int $jumlah, string $tanggal, int $exceptId = 0): ?string
    {
        $thn = (int) substr($tanggal, 0, 4);
        $pagu = self::paguUnitAkun($thn, $unit, $akun);
        if ($pagu === null) {
            return self::blokir() ? "Belum ada pagu pada RKAT $thn yang disahkan untuk unit dan akun ini. Ajukan revisi RKAT terlebih dahulu." : null;
        }
        $sisa = $pagu - self::paguTerpakai($thn, $unit, $akun, $exceptId);
        if ($jumlah > $sisa && self::blokir()) {
            return 'Melebihi sisa pagu: sisa ' . rupiah(max(0, $sisa)) . ', diajukan ' . rupiah($jumlah) . '. Ajukan revisi RKAT bila perlu tambahan.';
        }
        return null;
    }

    private static function bln(string $col): string
    {
        return DB::getDriverName() === 'sqlite' ? "CAST(strftime('%m', $col) AS INTEGER)" : "MONTH($col)";
    }

    /** Baris realisasi pendapatan: [akun, unit, sd, bln, jml]. */
    public static function realisasiPendapatan(int $tahun): array
    {
        [$a, $b] = self::tahunRange($tahun);
        $sdMhs = (int) SumberDana::where('kode', 'MHS')->value('id');
        $out = [];
        $rows = DB::table('pembayaran as y')->join('tagihan as t', 't.id', '=', 'y.tagihan_id')
            ->join('jenis_biaya as jb', 'jb.id', '=', 't.jenis_biaya_id')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')
            ->leftJoin('unit_kerja as u', 'u.prodi_id', '=', 'm.prodi_id')
            ->where('y.status', 'valid')->whereBetween('y.tanggal', [$a, $b])
            ->selectRaw('COALESCE(jb.akun_id,0) AS a_id, COALESCE(u.id,0) AS u_id, ' . self::bln('y.tanggal') . ' AS bln, SUM(y.jumlah) AS jml')
            ->groupBy('a_id', 'u_id', 'bln')->get();
        foreach ($rows as $r) $out[] = ['akun' => (int) $r->a_id, 'unit' => (int) $r->u_id, 'sd' => $sdMhs, 'bln' => (int) $r->bln, 'jml' => (int) $r->jml];
        $rows = DB::table('penerimaan_lain')->where('status', 'valid')->whereBetween('tanggal', [$a, $b])
            ->selectRaw('akun_id AS a_id, unit_id AS u_id, sumber_dana_id AS s_id, ' . self::bln('tanggal') . ' AS bln, SUM(jumlah) AS jml')
            ->groupBy('a_id', 'u_id', 's_id', 'bln')->get();
        foreach ($rows as $r) $out[] = ['akun' => (int) $r->a_id, 'unit' => (int) $r->u_id, 'sd' => (int) $r->s_id, 'bln' => (int) $r->bln, 'jml' => (int) $r->jml];
        return $out;
    }

    /** Realisasi belanja = pengeluaran berstatus dibayar (menurut bulan pembayaran). */
    public static function realisasiBelanja(int $tahun): array
    {
        [$a, $b] = self::tahunRange($tahun);
        return DB::table('pengeluaran')->where('status', 'dibayar')->whereBetween('tanggal_bayar', [$a, $b])
            ->selectRaw('akun_id AS a_id, unit_id AS u_id, sumber_dana_id AS s_id, ' . self::bln('tanggal_bayar') . ' AS bln, SUM(jumlah) AS jml')
            ->groupBy('a_id', 'u_id', 's_id', 'bln')->get()
            ->map(fn ($r) => ['akun' => (int) $r->a_id, 'unit' => (int) $r->u_id, 'sd' => (int) $r->s_id, 'bln' => (int) $r->bln, 'jml' => (int) $r->jml])->all();
    }

    /** Komitmen = sudah diajukan/disetujui tetapi belum dibayar. */
    public static function komitmenBelanja(int $tahun): array
    {
        [$a, $b] = self::tahunRange($tahun);
        return DB::table('pengeluaran')->whereIn('status', ['diajukan', 'diverifikasi', 'disetujui'])->whereBetween('tanggal', [$a, $b])
            ->selectRaw('akun_id AS a_id, unit_id AS u_id, SUM(jumlah) AS jml')->groupBy('a_id', 'u_id')->get()
            ->map(fn ($r) => ['akun' => (int) $r->a_id, 'unit' => (int) $r->u_id, 'sd' => 0, 'bln' => 0, 'jml' => (int) $r->jml])->all();
    }

    public static function rencanaRows(?int $dokId): array
    {
        if (!$dokId) return [];
        $out = [];
        foreach (RkaItem::where('dokumen_id', $dokId)->get() as $r) {
            for ($i = 1; $i <= 12; $i++) {
                if ((int) $r->{'m' . $i} > 0) {
                    $out[] = ['akun' => (int) $r->akun_id, 'unit' => (int) $r->unit_id, 'sd' => (int) $r->sumber_dana_id, 'bln' => $i, 'jml' => (int) $r->{'m' . $i}];
                }
            }
        }
        return $out;
    }

    /** Jumlahkan baris menurut dimensi. Kunci = nilai dimensi digabung '|'. */
    public static function sumBy(array $rows, array $dims, ?int $unit = null): array
    {
        $o = [];
        foreach ($rows as $r) {
            if ($unit !== null && $r['unit'] !== $unit) continue;
            $k = implode('|', array_map(fn ($d) => $r[$d], $dims));
            $o[$k] = ($o[$k] ?? 0) + $r['jml'];
        }
        return $o;
    }

    public static function jenisAkun(): array
    {
        return AkunAnggaran::pluck('jenis', 'id')->all();
    }

    /** Ringkasan tahunan: rencana & realisasi pendapatan/belanja, total dan per bulan. */
    public static function ringkasan(int $tahun, ?int $unit = null): array
    {
        $dok = RkaDokumen::aktif($tahun);
        $jenis = self::jenisAkun();
        $rencana = self::rencanaRows($dok?->id);
        $rp = self::realisasiPendapatan($tahun);
        $rb = self::realisasiBelanja($tahun);
        $f = fn ($rows, $j) => array_values(array_filter($rows, fn ($r) => ($jenis[$r['akun']] ?? '') === $j && ($unit === null || $r['unit'] === $unit)));
        $renP = $f($rencana, 'pendapatan'); $renB = $f($rencana, 'belanja');
        $rp = array_values(array_filter($rp, fn ($r) => $unit === null || $r['unit'] === $unit));
        $rb = array_values(array_filter($rb, fn ($r) => $unit === null || $r['unit'] === $unit));
        $bulanan = fn ($rows) => array_map(fn ($i) => self::sumBy($rows, ['bln'])[$i] ?? 0, range(1, 12));
        return [
            'dok' => $dok,
            'rencana_pendapatan' => array_sum(array_column($renP, 'jml')),
            'rencana_belanja' => array_sum(array_column($renB, 'jml')),
            'realisasi_pendapatan' => array_sum(array_column($rp, 'jml')),
            'realisasi_belanja' => array_sum(array_column($rb, 'jml')),
            'bulan_rencana_pendapatan' => $bulanan($renP), 'bulan_rencana_belanja' => $bulanan($renB),
            'bulan_realisasi_pendapatan' => $bulanan($rp), 'bulan_realisasi_belanja' => $bulanan($rb),
        ];
    }
}
