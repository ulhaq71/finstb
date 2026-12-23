<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Facades\Cache;

/** Menu bawaan. Admin dapat menambah, mengubah urutan, menyembunyikan, dan mengatur peran setiap menu. */
class MenuDefaults
{
    public const GROUPS = [
        ['Ringkasan', null, [
            ['Dashboard', 'home', 'dashboard', ['admin', 'ketua', 'prodi']],
            ['Tagihan Saya', 'wallet', 'portal.index', ['mahasiswa']],
        ]],
        ['Transaksi', ['admin', 'ketua', 'prodi'], [
            ['Pembayaran', 'wallet', 'pembayaran.index', ['admin', 'ketua', 'prodi']],
            ['Tagihan & Cicilan', 'file', 'tagihan.index', ['admin', 'ketua', 'prodi']],
            ['Pengingat WhatsApp', 'chat', 'wa.index', ['admin']],
        ]],
        ['Data Master', ['admin', 'ketua', 'prodi'], [
            ['Mahasiswa', 'users', 'mahasiswa.index', ['admin', 'ketua', 'prodi']],
            ['Program Studi', 'academic', 'prodi.index', ['admin', 'ketua']],
            ['Jenis Biaya', 'tag', 'biaya.index', ['admin', 'ketua']],
            ['Beasiswa & Diskon', 'gift', 'beasiswa.index', ['admin', 'ketua']],
        ]],
        ['Anggaran (RKAT)', ['admin', 'ketua', 'prodi'], [
            ['RKAT', 'book', 'rka.index', ['admin', 'ketua', 'prodi']],
            ['Pengeluaran', 'cart', 'pengeluaran.index', ['admin', 'ketua', 'prodi']],
            ['Penerimaan Lain', 'inbox', 'penerimaan.index', ['admin', 'ketua']],
            ['Laporan Anggaran', 'chart-pie', 'anggaran.index', ['admin', 'ketua', 'prodi']],
            ['Kode Rekening & Unit', 'list', 'referensi.index', ['admin', 'ketua']],
        ]],
        ['Akuntansi', ['admin', 'ketua'], [
            ['Jurnal Umum', 'book', 'akuntansi.jurnal', ['admin', 'ketua']],
            ['Buku Besar', 'list', 'akuntansi.bukubesar', ['admin', 'ketua']],
            ['Neraca', 'bank', 'akuntansi.neraca', ['admin', 'ketua']],
            ['Laba Rugi', 'trend-up', 'akuntansi.labarugi', ['admin', 'ketua']],
        ]],
        ['Laporan', ['admin', 'ketua', 'prodi'], [
            ['Laporan Keuangan', 'chart', 'laporan.index', ['admin', 'ketua', 'prodi']],
            ['Analisis Tunggakan', 'alert', 'laporan.tunggakan', ['admin', 'ketua', 'prodi']],
        ]],
        ['Sistem', ['admin', 'ketua'], [
            ['Pengguna', 'user', 'users.index', ['admin']],
            ['Pengumuman', 'megaphone', 'pengumuman.index', ['admin']],
            ['Kelola Menu', 'menu', 'menu.index', ['admin']],
            ['Halaman Kustom', 'document', 'halaman.index', ['admin']],
            ['Pengaturan', 'cog', 'pengaturan.index', ['admin']],
            ['Jejak Audit', 'shield', 'audit.index', ['admin', 'ketua']],
        ]],
    ];

    public static function seed(bool $reset = false): void
    {
        if ($reset) Menu::query()->delete();
        if (Menu::count()) return;
        $g = 0;
        foreach (self::GROUPS as [$label, $roles, $items]) {
            $grp = Menu::create(['label' => $label, 'tipe' => 'group', 'roles' => $roles, 'urutan' => ++$g * 10, 'sistem' => true]);
            $i = 0;
            foreach ($items as [$l, $icon, $route, $r]) {
                Menu::create(['parent_id' => $grp->id, 'label' => $l, 'icon' => $icon, 'tipe' => 'route', 'target' => $route,
                    'roles' => $r, 'urutan' => ++$i * 10, 'sistem' => true]);
            }
        }
        Cache::forget('finstb.menus');
    }

    /**
     * Tambahkan grup/item bawaan yang belum ada (dipakai saat pembaruan aplikasi), tanpa mengubah susunan yang sudah diatur admin.
     */
    public static function tambahYangBaru(): void
    {
        if (!Menu::count()) return; // instalasi baru: seed() yang membuat semuanya
        $g = 0;
        foreach (self::GROUPS as [$label, $roles, $items]) {
            $g++;
            $baru = array_filter($items, fn ($it) => !Menu::where('tipe', 'route')->where('target', $it[2])->exists());
            if (!$baru) continue;
            $grp = Menu::whereNull('parent_id')->where('tipe', 'group')->where('label', $label)->first()
                ?? Menu::create(['label' => $label, 'tipe' => 'group', 'roles' => $roles, 'urutan' => $g * 10 - 5, 'sistem' => true]);
            $i = (int) Menu::where('parent_id', $grp->id)->max('urutan');
            foreach ($baru as [$l, $icon, $route, $r]) {
                Menu::create(['parent_id' => $grp->id, 'label' => $l, 'icon' => $icon, 'tipe' => 'route', 'target' => $route, 'roles' => $r, 'urutan' => $i += 10, 'sistem' => true]);
            }
        }
        Cache::forget('finstb.menus');
    }

    /** Pohon menu (grup -> item) dari cache. */
    public static function tree()
    {
        return Cache::rememberForever('finstb.menus', fn () => Menu::whereNull('parent_id')->with('children')->orderBy('urutan')->get());
    }

    /** Pilihan rute internal untuk form menu. */
    public static function routeOptions(): array
    {
        $o = [];
        foreach (self::GROUPS as [$g, , $items]) foreach ($items as [$l, , $route]) $o[$route] = "$g › $l";
        return $o;
    }
}
