<?php

namespace App\Providers;

use App\Models\Pengeluaran;
use App\Models\Pengumuman;
use App\Models\RkaDokumen;
use App\Services\Anggaran;
use App\Services\MenuDefaults;
use App\Services\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');
        \Illuminate\Support\Carbon::setLocale('id');

        // Jurnal otomatis: setiap pembayaran, pengeluaran dibayar, dan penerimaan lain langsung dibukukan.
        // Kegagalan (misalnya akun belum dipetakan) tidak menggagalkan transaksi; bisa disusulkan lewat "Sinkronkan jurnal".
        $jurnal = fn (callable $f) => function ($m) use ($f) {
            try { $f($m); } catch (\Throwable $e) { report($e); }
        };
        \App\Models\Pembayaran::saved($jurnal(fn ($m) => \App\Services\Akuntansi::jurnalPembayaran($m)));
        Pengeluaran::saved($jurnal(fn ($m) => \App\Services\Akuntansi::jurnalPengeluaran($m)));
        \App\Models\PenerimaanLain::saved($jurnal(fn ($m) => \App\Services\Akuntansi::jurnalPenerimaan($m)));

        View::composer('layouts.app', function ($view) {
            $u = auth()->user();
            if (!$u) return;

            // Menu dinamis: grup & item disaring menurut peran dan status aktif.
            $menu = MenuDefaults::tree()->filter(fn ($g) => $g->aktif && $g->bolehUntuk($u->role))
                ->map(function ($g) use ($u) {
                    $items = $g->children->filter(fn ($m) => $m->aktif && $m->bolehUntuk($u->role) && $m->href());
                    return (object) ['grup' => $g, 'items' => $items];
                })->filter(fn ($g) => $g->items->isNotEmpty() || ($g->grup->tipe !== 'group' && $g->grup->href()));

            // Notifikasi: pekerjaan yang menunggu tindakan pengguna ini.
            $notif = [];
            if ($u->hasRole('admin', 'ketua')) {
                $bt = Anggaran::batasKetua();
                if ($u->hasRole('admin')) {
                    $n = Pengeluaran::where('status', 'diajukan')->count();
                    if ($n) $notif[] = ['Pengeluaran menunggu verifikasi', $n, route('pengeluaran.index', ['status' => 'diajukan'])];
                    $n = Pengeluaran::where('status', 'diverifikasi')->where('jumlah', '<=', $bt)->count();
                    if ($n) $notif[] = ['Pengeluaran menunggu persetujuan Anda', $n, route('pengeluaran.index', ['status' => 'diverifikasi'])];
                    $n = Pengeluaran::where('status', 'disetujui')->count();
                    if ($n) $notif[] = ['Pengeluaran siap dibayar', $n, route('pengeluaran.index', ['status' => 'disetujui'])];
                } else {
                    $n = Pengeluaran::where('status', 'diverifikasi')->where('jumlah', '>', $bt)->count();
                    if ($n) $notif[] = ['Pengeluaran menunggu persetujuan Ketua', $n, route('pengeluaran.index', ['status' => 'diverifikasi'])];
                    $n = RkaDokumen::where('status', 'diajukan')->count();
                    if ($n) $notif[] = ['RKAT menunggu pengesahan', $n, route('rka.index')];
                }
            }
            $pengumuman = Pengumuman::berlaku($u->role);
            $view->with(compact('menu', 'notif', 'pengumuman'));
        });
    }
}
