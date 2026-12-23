<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mengosongkan data (misalnya data simulasi) agar bisa diganti dengan data riil.
 * Akun admin, kode rekening, sumber dana, menu, dan pengaturan tidak ikut dihapus.
 */
class DataReset
{
    public const GRUP = [
        'transaksi' => ['Tagihan & pembayaran', 'Semua tagihan, cicilan, pembayaran/kuitansi, dan potongan beasiswa per mahasiswa.'],
        'mahasiswa' => ['Mahasiswa', 'Data mahasiswa beserta akun portal mahasiswa. Otomatis ikut menghapus tagihan & pembayaran.'],
        'anggaran'  => ['RKAT & kas', 'Dokumen RKAT, pengeluaran (beserta lampiran), dan penerimaan lain.'],
        'master'    => ['Prodi, jenis biaya, beasiswa', 'Data master kampus. Otomatis ikut menghapus mahasiswa, tagihan, dan RKAT.'],
        'pengguna'  => ['Pengguna selain admin', 'Akun ketua, prodi, dan mahasiswa. Akun admin tetap ada.'],
        'konten'    => ['Halaman & pengumuman', 'Halaman buatan sendiri (beserta item menunya) dan pengumuman.'],
        'jurnal'    => ['Jurnal akuntansi', 'Semua jurnal umum, saldo awal, dan penyesuaian. Bagan akun (COA) tetap ada.'],
        'audit'     => ['Log audit', 'Riwayat aktivitas pengguna.'],
    ];

    /** Lengkapi pilihan dengan grup yang wajib ikut terhapus. */
    public static function lengkapi(array $pilih): array
    {
        $p = array_values(array_intersect(array_keys(self::GRUP), $pilih));
        if (in_array('master', $p, true)) $p = array_merge($p, ['mahasiswa', 'anggaran']);
        if (in_array('mahasiswa', $p, true)) $p[] = 'transaksi';
        return array_values(array_unique($p));
    }

    /** @return array<string,int> jumlah baris yang dihapus per tabel */
    public static function jalankan(array $pilih): array
    {
        $p = self::lengkapi($pilih);
        $has = fn ($g) => in_array($g, $p, true);
        $n = [];
        $hapus = function (string $tabel, ?callable $where = null) use (&$n) {
            $q = DB::table($tabel);
            if ($where) $where($q);
            $n[$tabel] = ($n[$tabel] ?? 0) + $q->delete();
        };
        $lampiran = [];

        DB::transaction(function () use ($has, $hapus, &$lampiran) {
            if ($has('jurnal')) { $hapus('jurnal_detail'); $hapus('jurnal'); }
            if ($has('transaksi')) {
                $ids = DB::table('jurnal')->where('sumber', 'pembayaran')->pluck('id');
                foreach ($ids->chunk(500) as $c) { $hapus('jurnal_detail', fn ($q) => $q->whereIn('jurnal_id', $c)); $hapus('jurnal', fn ($q) => $q->whereIn('id', $c)); }
                $hapus('pembayaran'); $hapus('cicilan'); $hapus('tagihan'); $hapus('potongan_mhs');
            }
            if ($has('mahasiswa')) {
                $hapus('users', fn ($q) => $q->where('role', 'mahasiswa'));
                $hapus('mahasiswa');
            }
            if ($has('anggaran')) {
                $lampiran = DB::table('pengeluaran')->whereNotNull('lampiran')->pluck('lampiran')->all();
                $ids = DB::table('jurnal')->whereIn('sumber', ['pengeluaran', 'penerimaan'])->pluck('id');
                foreach ($ids->chunk(500) as $c) { $hapus('jurnal_detail', fn ($q) => $q->whereIn('jurnal_id', $c)); $hapus('jurnal', fn ($q) => $q->whereIn('id', $c)); }
                $hapus('pengeluaran'); $hapus('penerimaan_lain'); $hapus('rka_item'); $hapus('rka_dokumen');
            }
            if ($has('master')) {
                $hapus('beasiswa'); $hapus('jenis_biaya');
                $hapus('unit_kerja', fn ($q) => $q->whereNotNull('prodi_id'));
                DB::table('users')->whereNotNull('prodi_id')->update(['prodi_id' => null]);
                $hapus('prodi');
            }
            if ($has('pengguna')) $hapus('users', fn ($q) => $q->where('role', '<>', 'admin'));
            if ($has('konten')) {
                $hapus('menus', fn ($q) => $q->where('tipe', 'page'));
                $hapus('pages'); $hapus('pengumuman');
            }
            if ($has('audit')) $hapus('audit_log');
        });

        foreach ($lampiran as $f) {
            if (is_string($f) && $f !== '' && !str_contains($f, '..')) Storage::disk('local')->delete(str_contains($f, '/') ? $f : 'lampiran/' . $f);
        }
        foreach (array_keys(array_filter($n, fn ($v, $t) => !in_array($t, ['users', 'menus', 'unit_kerja'], true), ARRAY_FILTER_USE_BOTH)) as $t) {
            self::resetId($t);
        }
        Cache::forget('finstb.menus');
        return array_filter($n);
    }

    /** Nomor ID mulai lagi dari 1 bila tabel sudah kosong (nomor kuitansi/bukti memakai ID). */
    private static function resetId(string $tabel): void
    {
        if (DB::table($tabel)->exists()) return;
        try {
            match (DB::getDriverName()) {
                'mysql', 'mariadb' => DB::statement("ALTER TABLE `$tabel` AUTO_INCREMENT = 1"),
                'sqlite' => DB::table('sqlite_sequence')->where('name', $tabel)->delete(),
                'pgsql' => DB::statement("ALTER SEQUENCE {$tabel}_id_seq RESTART WITH 1"),
                default => null,
            };
        } catch (\Throwable) {
            // tidak masalah bila gagal: ID hanya melanjutkan nomor sebelumnya
        }
    }
}
