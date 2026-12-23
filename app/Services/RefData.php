<?php

namespace App\Services;

use App\Models\AkunAnggaran;
use App\Models\JenisBiaya;
use App\Models\Prodi;
use App\Models\SumberDana;
use App\Models\UnitKerja;

/** Data referensi anggaran perguruan tinggi swasta (4.x pendapatan, 5.x belanja). */
class RefData
{
    public const AKUN = [
        ['4.1.01', 'Uang Kuliah Tunggal / SPP', 'pendapatan', '4.1 Pendapatan Mahasiswa'],
        ['4.1.02', 'Registrasi & Daftar Ulang', 'pendapatan', '4.1 Pendapatan Mahasiswa'],
        ['4.1.03', 'Biaya Praktikum & Laboratorium', 'pendapatan', '4.1 Pendapatan Mahasiswa'],
        ['4.1.04', 'Wisuda, Yudisium & Ujian Akhir', 'pendapatan', '4.1 Pendapatan Mahasiswa'],
        ['4.1.99', 'Pendapatan Mahasiswa Lainnya', 'pendapatan', '4.1 Pendapatan Mahasiswa'],
        ['4.2.01', 'Bantuan Yayasan', 'pendapatan', '4.2 Hibah & Bantuan'],
        ['4.2.02', 'Hibah / Bantuan Pemerintah', 'pendapatan', '4.2 Hibah & Bantuan'],
        ['4.2.03', 'Hibah Swasta / CSR', 'pendapatan', '4.2 Hibah & Bantuan'],
        ['4.2.04', 'Dana Kerja Sama / Kemitraan', 'pendapatan', '4.2 Hibah & Bantuan'],
        ['4.3.01', 'Jasa Pelatihan & Sertifikasi', 'pendapatan', '4.3 Pendapatan Usaha Lain'],
        ['4.3.02', 'Sewa Fasilitas Kampus', 'pendapatan', '4.3 Pendapatan Usaha Lain'],
        ['4.3.03', 'Bunga Bank & Pendapatan Lain-lain', 'pendapatan', '4.3 Pendapatan Usaha Lain'],
        ['5.1.01', 'Gaji & Tunjangan Dosen Tetap', 'belanja', '5.1 Belanja Pegawai'],
        ['5.1.02', 'Gaji & Tunjangan Tenaga Kependidikan', 'belanja', '5.1 Belanja Pegawai'],
        ['5.1.03', 'Honorarium Dosen Tidak Tetap', 'belanja', '5.1 Belanja Pegawai'],
        ['5.1.04', 'BPJS & Jaminan Pegawai', 'belanja', '5.1 Belanja Pegawai'],
        ['5.2.01', 'Penyelenggaraan Perkuliahan & Praktikum', 'belanja', '5.2 Operasional Akademik'],
        ['5.2.02', 'Ujian, Yudisium & Wisuda', 'belanja', '5.2 Operasional Akademik'],
        ['5.2.03', 'Perpustakaan & Langganan Jurnal', 'belanja', '5.2 Operasional Akademik'],
        ['5.2.04', 'Akreditasi & Penjaminan Mutu', 'belanja', '5.2 Operasional Akademik'],
        ['5.3.01', 'Alat Tulis Kantor & Percetakan', 'belanja', '5.3 Operasional Umum'],
        ['5.3.02', 'Listrik, Air & Internet', 'belanja', '5.3 Operasional Umum'],
        ['5.3.03', 'Pemeliharaan Gedung, Lab & Peralatan', 'belanja', '5.3 Operasional Umum'],
        ['5.3.04', 'Kebersihan & Keamanan', 'belanja', '5.3 Operasional Umum'],
        ['5.3.05', 'Perjalanan Dinas', 'belanja', '5.3 Operasional Umum'],
        ['5.3.06', 'Konsumsi, Rapat & Humas', 'belanja', '5.3 Operasional Umum'],
        ['5.4.01', 'Kegiatan Kemahasiswaan', 'belanja', '5.4 Kemahasiswaan & Kampus Hijau'],
        ['5.4.02', 'Beasiswa (di luar potongan tagihan)', 'belanja', '5.4 Kemahasiswaan & Kampus Hijau'],
        ['5.4.03', 'Program Kampus Hijau (penghijauan, sampah, energi)', 'belanja', '5.4 Kemahasiswaan & Kampus Hijau'],
        ['5.5.01', 'Penelitian Dosen', 'belanja', '5.5 Penelitian & Pengabdian'],
        ['5.5.02', 'Pengabdian kepada Masyarakat', 'belanja', '5.5 Penelitian & Pengabdian'],
        ['5.5.03', 'Publikasi & Hak Kekayaan Intelektual', 'belanja', '5.5 Penelitian & Pengabdian'],
        ['5.6.01', 'Pengadaan Komputer & Peralatan Laboratorium', 'belanja', '5.6 Belanja Modal'],
        ['5.6.02', 'Perangkat Lunak & Lisensi', 'belanja', '5.6 Belanja Modal'],
        ['5.6.03', 'Sarana & Prasarana Kampus', 'belanja', '5.6 Belanja Modal'],
        ['5.9.01', 'Cadangan & Belanja Tak Terduga', 'belanja', '5.9 Cadangan'],
    ];

    public const SUMBER = [
        ['MHS', 'Mahasiswa (UKT/SPP & biaya lain)'], ['YYS', 'Yayasan'], ['HBH', 'Hibah / Bantuan Pemerintah'],
        ['CSR', 'Hibah Swasta / CSR'], ['KRJ', 'Kerja Sama / Kemitraan'], ['LNN', 'Sumber Lain'],
    ];

    public const MAP_BIAYA = ['UKT' => '4.1.01', 'SPP' => '4.1.01', 'REG' => '4.1.02', 'PRAK' => '4.1.03', 'WIS' => '4.1.04'];

    public static function seed(): void
    {
        if (!AkunAnggaran::count()) {
            foreach (self::AKUN as [$k, $n, $j, $g]) AkunAnggaran::create(['kode' => $k, 'nama' => $n, 'jenis' => $j, 'kelompok' => $g]);
        }
        if (!SumberDana::count()) {
            foreach (self::SUMBER as [$k, $n]) SumberDana::create(['kode' => $k, 'nama' => $n]);
        }
        if (!UnitKerja::whereNull('prodi_id')->exists()) {
            UnitKerja::create(['kode' => 'INST', 'nama' => 'Institusi / Pusat']);
            UnitKerja::create(['kode' => 'KEM', 'nama' => 'Kemahasiswaan & Kampus Hijau']);
        }
        self::syncUnitProdi();
        Akuntansi::seedCoa();
        Akuntansi::mapDefault();
        foreach (self::MAP_BIAYA as $kb => $ka) {
            $akun = AkunAnggaran::where('kode', $ka)->value('id');
            if ($akun) JenisBiaya::where('kode', $kb)->whereNull('akun_id')->update(['akun_id' => $akun]);
        }
    }

    /** Pastikan setiap prodi punya unit kerja (kode unit = kode prodi). */
    public static function syncUnitProdi(): void
    {
        foreach (Prodi::whereDoesntHave('unit')->get() as $p) {
            $kode = UnitKerja::where('kode', $p->kode)->exists() ? 'P-' . $p->kode : $p->kode;
            UnitKerja::create(['kode' => mb_substr($kode, 0, 20), 'nama' => 'Prodi ' . $p->nama, 'prodi_id' => $p->id]);
        }
    }
}
