<?php

namespace App\Services;

use App\Models\Cicilan;
use App\Models\Tagihan;

class TagihanService
{
    /** Jadwal cicilan; pembayaran dialokasikan berurutan (cicilan terlama dulu). */
    public static function cicilanRows(Tagihan $t): array
    {
        $rows = Cicilan::where('tagihan_id', $t->id)->orderBy('urutan')->get();
        $sisaBayar = (int) $t->terbayar; $today = now()->toDateString(); $out = [];
        foreach ($rows as $c) {
            $bayar = min((int) $c->jumlah, $sisaBayar);
            $sisaBayar -= $bayar;
            $sisa = (int) $c->jumlah - $bayar;
            $out[] = (object) [
                'urutan' => $c->urutan, 'jumlah' => (int) $c->jumlah, 'jatuh_tempo' => $c->jatuh_tempo->toDateString(),
                'bayar' => $bayar, 'sisa' => $sisa,
                'status' => $sisa <= 0 ? 'lunas' : ($bayar > 0 ? 'sebagian' : 'belum'),
                'telat' => $sisa > 0 && $c->jatuh_tempo->toDateString() < $today,
            ];
        }
        return $out;
    }

    /** Jatuh tempo tagihan = cicilan terdekat yang belum lunas. */
    public static function syncJatuhTempo(Tagihan $t): void
    {
        $t->refresh();
        $rows = self::cicilanRows($t);
        if (!$rows) return;
        $due = end($rows)->jatuh_tempo;
        foreach ($rows as $r) if ($r->sisa > 0) { $due = $r->jatuh_tempo; break; }
        $t->update(['jatuh_tempo' => $due]);
    }

    /** Hitung potongan beasiswa yang berlaku untuk mahasiswa, jenis biaya, dan periode tertentu. */
    public static function potonganOtomatis(int $mhsId, int $biayaId, string $periode, int $jumlah): array
    {
        $pot = 0; $names = [];
        $list = \App\Models\PotonganMhs::with('beasiswa')->where('mahasiswa_id', $mhsId)->get();
        foreach ($list as $pm) {
            if (!$pm->beasiswa || !$pm->beasiswa->aktif) continue;
            if ($pm->jenis_biaya_id !== null && (int) $pm->jenis_biaya_id !== $biayaId) continue;
            if ($pm->periode !== null && $pm->periode !== $periode) continue;
            $pot += $pm->beasiswa->tipe === 'persen' ? (int) round($jumlah * (int) $pm->beasiswa->nilai / 100) : (int) $pm->beasiswa->nilai;
            $names[] = $pm->beasiswa->nama;
        }
        return [min($pot, $jumlah), $names];
    }
}
