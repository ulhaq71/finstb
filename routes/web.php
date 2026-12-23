<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

// Logo kampus (dipakai juga di halaman login, jadi tanpa login)
Route::get('/logo', function () {
    $f = logo_path();
    abort_unless($f, 404);
    return response()->file($f, ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->name('logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [C\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [C\AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::post('/logout', [C\AuthController::class, 'logout'])->name('logout');
    Route::get('/', [C\AuthController::class, 'home'])->name('home');
    Route::get('/akun', [C\AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [C\AkunController::class, 'update'])->name('akun.update');
    Route::get('/halaman/{slug}', [C\PageController::class, 'show'])->where('slug', '(?!create$)[a-z0-9-]+')->name('halaman.show');

    // ---------- Portal mahasiswa ----------
    Route::middleware('role:mahasiswa')->get('/portal', [C\PortalController::class, 'index'])->name('portal.index');
    Route::get('/pembayaran/{pembayaran}/kuitansi', [C\PembayaranController::class, 'kuitansi'])->name('pembayaran.kuitansi');
    Route::get('/pembayaran/{pembayaran}/cetak', [C\PembayaranController::class, 'cetak'])->name('pembayaran.cetak');

    // ---------- Staf (admin, ketua, prodi) ----------
    Route::middleware('role:admin,ketua,prodi')->group(function () {
        Route::get('/dashboard', [C\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/cari', [C\SearchController::class, 'index'])->name('cari');

        Route::get('/mahasiswa', [C\MahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('/mahasiswa/{mahasiswa}', [C\MahasiswaController::class, 'show'])->whereNumber('mahasiswa')->name('mahasiswa.show');

        Route::get('/tagihan', [C\TagihanController::class, 'index'])->name('tagihan.index');
        Route::get('/tagihan/{tagihan}', [C\TagihanController::class, 'show'])->whereNumber('tagihan')->name('tagihan.show');

        Route::get('/pembayaran', [C\PembayaranController::class, 'index'])->name('pembayaran.index');

        Route::get('/laporan', [C\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/tunggakan', [C\LaporanController::class, 'tunggakan'])->name('laporan.tunggakan');
        Route::get('/laporan/harian', [C\LaporanController::class, 'harian'])->name('laporan.harian');

        Route::get('/rka', [C\RkaController::class, 'index'])->name('rka.index');
        Route::get('/rka/{rka}', [C\RkaController::class, 'show'])->whereNumber('rka')->name('rka.show');
        Route::get('/rka/{rka}/export', [C\RkaController::class, 'export'])->name('rka.export');
        Route::get('/rka/{rka}/item', [C\RkaController::class, 'itemForm'])->name('rka.item.form');
        Route::post('/rka/{rka}/item', [C\RkaController::class, 'itemSave'])->name('rka.item.save');
        Route::delete('/rka/item/{item}', [C\RkaController::class, 'itemDelete'])->name('rka.item.delete');

        Route::get('/pengeluaran', [C\PengeluaranController::class, 'index'])->name('pengeluaran.index');
        Route::get('/pengeluaran/baru', [C\PengeluaranController::class, 'create'])->name('pengeluaran.create');
        Route::post('/pengeluaran', [C\PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::get('/pengeluaran/{pengeluaran}', [C\PengeluaranController::class, 'show'])->name('pengeluaran.show');
        Route::post('/pengeluaran/{pengeluaran}/{aksi}', [C\PengeluaranController::class, 'transisi'])
            ->whereIn('aksi', ['verifikasi', 'setujui', 'tolak', 'bayar', 'batal', 'lampiran'])->name('pengeluaran.transisi');
        Route::get('/pengeluaran/{pengeluaran}/lampiran', [C\PengeluaranController::class, 'lampiran'])->name('pengeluaran.lampiran');

        Route::get('/anggaran', [C\AnggaranController::class, 'index'])->name('anggaran.index');
        Route::get('/anggaran/unit', [C\AnggaranController::class, 'unit'])->name('anggaran.unit');
        Route::get('/anggaran/bulanan', [C\AnggaranController::class, 'bulanan'])->name('anggaran.bulanan');
        Route::get('/anggaran/sumber', [C\AnggaranController::class, 'sumber'])->name('anggaran.sumber');
    });

    // ---------- Admin & Ketua (lihat) ----------
    Route::middleware('role:admin,ketua')->group(function () {
        Route::get('/prodi', [C\ProdiController::class, 'index'])->name('prodi.index');
        Route::get('/biaya', [C\JenisBiayaController::class, 'index'])->name('biaya.index');
        Route::get('/beasiswa', [C\BeasiswaController::class, 'index'])->name('beasiswa.index');
        Route::get('/beasiswa/{beasiswa}/penerima', [C\BeasiswaController::class, 'penerima'])->name('beasiswa.penerima');
        Route::get('/penerimaan', [C\PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/referensi', [C\ReferensiController::class, 'index'])->name('referensi.index');
        Route::get('/audit', [C\AuditController::class, 'index'])->name('audit.index');

        // Akuntansi (lihat)
        Route::get('/akuntansi/jurnal', [C\AkuntansiController::class, 'jurnal'])->name('akuntansi.jurnal');
        Route::get('/akuntansi/jurnal/{jurnal}', [C\AkuntansiController::class, 'jurnalShow'])->whereNumber('jurnal')->name('akuntansi.jurnal.show');
        Route::get('/akuntansi/buku-besar', [C\AkuntansiController::class, 'bukuBesar'])->name('akuntansi.bukubesar');
        Route::get('/akuntansi/neraca-saldo', [C\AkuntansiController::class, 'neracaSaldo'])->name('akuntansi.neracasaldo');
        Route::get('/akuntansi/neraca', [C\AkuntansiController::class, 'neraca'])->name('akuntansi.neraca');
        Route::get('/akuntansi/laba-rugi', [C\AkuntansiController::class, 'labaRugi'])->name('akuntansi.labarugi');
    });

    // ---------- Ketua: pengesahan RKAT ----------
    Route::middleware('role:ketua')->group(function () {
        Route::post('/rka/{rka}/sahkan', [C\RkaController::class, 'sahkan'])->name('rka.sahkan');
        Route::post('/rka/{rka}/kembalikan', [C\RkaController::class, 'kembalikan'])->name('rka.kembalikan');
    });

    // ---------- Admin (tulis) ----------
    Route::middleware('role:admin')->group(function () {
        Route::resource('prodi', C\ProdiController::class)->except(['index', 'show']);
        Route::resource('biaya', C\JenisBiayaController::class)->except(['index', 'show'])->parameters(['biaya' => 'biaya']);
        Route::resource('beasiswa', C\BeasiswaController::class)->except(['index', 'show']);
        Route::post('/beasiswa/beri', [C\BeasiswaController::class, 'beri'])->name('beasiswa.beri');
        Route::delete('/beasiswa/penerima/{potongan}', [C\BeasiswaController::class, 'cabut'])->name('beasiswa.cabut');

        Route::get('/mahasiswa/baru', [C\MahasiswaController::class, 'create'])->name('mahasiswa.create');
        Route::post('/mahasiswa', [C\MahasiswaController::class, 'store'])->name('mahasiswa.store');
        Route::get('/mahasiswa/{mahasiswa}/edit', [C\MahasiswaController::class, 'edit'])->name('mahasiswa.edit');
        Route::put('/mahasiswa/{mahasiswa}', [C\MahasiswaController::class, 'update'])->name('mahasiswa.update');
        Route::post('/mahasiswa/{mahasiswa}/akun', [C\MahasiswaController::class, 'akun'])->name('mahasiswa.akun');
        Route::get('/mahasiswa/impor', [C\MahasiswaController::class, 'importForm'])->name('mahasiswa.import');
        Route::post('/mahasiswa/impor', [C\MahasiswaController::class, 'import'])->name('mahasiswa.import.store');
        Route::get('/mahasiswa/impor/template', [C\MahasiswaController::class, 'importTemplate'])->name('mahasiswa.import.template');

        Route::get('/tagihan/massal', [C\TagihanController::class, 'create'])->name('tagihan.create');
        Route::post('/tagihan/massal', [C\TagihanController::class, 'store'])->name('tagihan.store');
        Route::post('/tagihan/{tagihan}/batal', [C\TagihanController::class, 'batal'])->name('tagihan.batal');
        Route::post('/tagihan/{tagihan}/cicilan', [C\TagihanController::class, 'cicilan'])->name('tagihan.cicilan');
        Route::delete('/tagihan/{tagihan}/cicilan', [C\TagihanController::class, 'cicilanHapus'])->name('tagihan.cicilan.hapus');
        Route::post('/tagihan/{tagihan}/potongan', [C\TagihanController::class, 'potongan'])->name('tagihan.potongan');
        Route::delete('/tagihan/{tagihan}/potongan', [C\TagihanController::class, 'potonganCabut'])->name('tagihan.potongan.cabut');

        Route::get('/pembayaran/baru', [C\PembayaranController::class, 'create'])->name('pembayaran.create');
        Route::post('/pembayaran', [C\PembayaranController::class, 'store'])->name('pembayaran.store');
        Route::post('/pembayaran/{pembayaran}/void', [C\PembayaranController::class, 'void'])->name('pembayaran.void');

        Route::get('/wa', [C\WaController::class, 'index'])->name('wa.index');
        Route::get('/wa/kuitansi/{pembayaran}', [C\WaController::class, 'kuitansi'])->name('wa.kuitansi');

        Route::post('/rka', [C\RkaController::class, 'store'])->name('rka.store');
        Route::post('/rka/{rka}/revisi', [C\RkaController::class, 'revisi'])->name('rka.revisi');
        Route::post('/rka/{rka}/ajukan', [C\RkaController::class, 'ajukan'])->name('rka.ajukan');
        Route::delete('/rka/{rka}', [C\RkaController::class, 'destroy'])->name('rka.destroy');
        Route::post('/rka/{rka}/import', [C\RkaController::class, 'import'])->name('rka.import');

        Route::get('/penerimaan/baru', [C\PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [C\PenerimaanController::class, 'store'])->name('penerimaan.store');
        Route::post('/penerimaan/{penerimaan}/void', [C\PenerimaanController::class, 'void'])->name('penerimaan.void');

        Route::post('/referensi/coa/impor', [C\ReferensiController::class, 'imporCoa'])->name('referensi.coa.impor');
        Route::post('/referensi/{jenis}', [C\ReferensiController::class, 'store'])->whereIn('jenis', ['akun', 'unit', 'sumber', 'coa'])->name('referensi.store');
        Route::put('/referensi/{jenis}/{id}', [C\ReferensiController::class, 'update'])->whereIn('jenis', ['akun', 'unit', 'sumber', 'coa'])->name('referensi.update');

        // Akuntansi (input)
        Route::get('/akuntansi/jurnal/baru', [C\AkuntansiController::class, 'jurnalCreate'])->name('akuntansi.jurnal.create');
        Route::post('/akuntansi/jurnal', [C\AkuntansiController::class, 'jurnalStore'])->name('akuntansi.jurnal.store');
        Route::post('/akuntansi/jurnal/{jurnal}/void', [C\AkuntansiController::class, 'jurnalVoid'])->name('akuntansi.jurnal.void');
        Route::post('/akuntansi/sinkron', [C\AkuntansiController::class, 'sinkron'])->name('akuntansi.sinkron');

        Route::resource('users', C\UserController::class)->except(['show', 'destroy']);
        Route::post('/users/{user}/reset', [C\UserController::class, 'reset'])->name('users.reset');
        Route::post('/users/{user}/toggle', [C\UserController::class, 'toggle'])->name('users.toggle');

        // Fitur baru: menu dinamis, halaman kustom, pengumuman, pengaturan
        Route::get('/menu', [C\MenuController::class, 'index'])->name('menu.index');
        Route::post('/menu', [C\MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{menu}', [C\MenuController::class, 'update'])->name('menu.update');
        Route::delete('/menu/{menu}', [C\MenuController::class, 'destroy'])->name('menu.destroy');
        Route::post('/menu/{menu}/geser/{arah}', [C\MenuController::class, 'geser'])->whereIn('arah', ['naik', 'turun'])->name('menu.geser');
        Route::post('/menu/reset', [C\MenuController::class, 'reset'])->name('menu.reset');

        Route::resource('halaman', C\PageController::class)->except(['show'])->parameters(['halaman' => 'page']);
        Route::resource('pengumuman', C\PengumumanController::class)->except(['show'])->parameters(['pengumuman' => 'pengumuman']);

        Route::get('/pengaturan', [C\SettingController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [C\SettingController::class, 'update'])->name('pengaturan.update');
        Route::post('/pengaturan/kosongkan', [C\SettingController::class, 'kosongkan'])->name('pengaturan.kosongkan');
    });
});
