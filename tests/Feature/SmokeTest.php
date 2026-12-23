<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\RkaDokumen;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/** Membuka setiap halaman untuk setiap peran dan memastikan tidak ada error. */
class SmokeTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        User::query()->update(['must_change' => false]);
    }

    private function pages(): array
    {
        $t = Tagihan::first(); $p = Pembayaran::first(); $m = Mahasiswa::first(); $d = RkaDokumen::first(); $dr = RkaDokumen::firstOrCreate(['tahun' => now()->year + 1, 'versi' => 1], ['status' => 'draft', 'dibuat_oleh' => 1]); $k = Pengeluaran::first();
        return [
            '/dashboard', '/cari?q=Ahmad', '/mahasiswa', "/mahasiswa/{$m->id}", '/mahasiswa/baru', '/mahasiswa/impor', "/mahasiswa/{$m->id}/edit",
            '/tagihan', '/tagihan?tunggak=1', "/tagihan/{$t->id}", '/tagihan/massal', '/pembayaran', '/pembayaran/baru', '/pembayaran/baru?q=a', "/pembayaran/baru?tagihan={$t->id}",
            "/pembayaran/{$p->id}/kuitansi", "/pembayaran/{$p->id}/cetak", '/wa', '/laporan', '/laporan/tunggakan', '/laporan/harian', '/rka', "/rka/{$d->id}", "/rka/{$dr->id}", "/rka/{$dr->id}/item",
            '/pengeluaran', '/pengeluaran/baru', "/pengeluaran/{$k->id}", '/penerimaan', '/penerimaan/baru', '/anggaran', '/anggaran/unit', '/anggaran/bulanan', '/anggaran/sumber',
            '/referensi', '/referensi?tab=unit', '/referensi?tab=sumber', '/prodi', '/prodi/create', '/biaya', '/biaya/create', '/beasiswa', '/beasiswa/create', '/beasiswa/1/penerima',
            '/users', '/users/create', '/audit', '/menu', '/halaman', '/halaman/create', '/halaman/rekening-pembayaran', '/pengumuman', '/pengumuman/create', '/pengaturan', '/akun', '/portal',
            '/referensi?tab=coa', '/referensi?tab=akun', '/akuntansi/jurnal', '/akuntansi/jurnal?sumber=pembayaran&status=void', '/akuntansi/jurnal/baru', '/akuntansi/jurnal/' . (\App\Models\Jurnal::value('id') ?? 1),
            '/akuntansi/buku-besar', '/akuntansi/buku-besar?dari=2020-01-01', '/akuntansi/neraca-saldo', '/akuntansi/neraca', '/akuntansi/neraca?banding=' . now()->subMonths(3)->toDateString(),
            '/akuntansi/laba-rugi', '/akuntansi/laba-rugi?mode=bulanan',
        ];
    }

    public function test_semua_halaman_per_peran(): void
    {
        $expect = [
            'admin' => fn ($u) => !str_starts_with($u, '/portal'),
            'ketua' => fn ($u) => !preg_match('#^/(portal|mahasiswa/(baru|impor|\d+/edit)|tagihan/massal|pembayaran/baru|wa|penerimaan/baru|prodi/create|biaya/create|beasiswa/create|users|menu|halaman(/create)?$|pengumuman|pengaturan|pengeluaran/baru|rka/\d+/item|akuntansi/jurnal/baru)#', $u),
            'prodi' => fn ($u) => preg_match('#^/(dashboard|cari|mahasiswa$|mahasiswa/\d+$|tagihan$|tagihan\?|tagihan/\d+$|pembayaran$|pembayaran/\d+/(kuitansi|cetak)|laporan|rka$|rka/\d+$|rka/\d+/item|pengeluaran$|pengeluaran/baru|anggaran|akun$|halaman/rekening)#', $u) === 1,
            'mahasiswa' => fn ($u) => preg_match('#^/(portal|akun$|halaman/rekening|pembayaran/\d+/(kuitansi|cetak))#', $u) === 1,
        ];
        foreach ($expect as $role => $ok) {
            $user = User::where('role', $role)->first();
            foreach ($this->pages() as $url) {
                $res = $this->actingAs($user)->get($url);
                $code = $res->getStatusCode();
                if ($ok($url)) {
                    $this->assertContains($code, [200], "$role $url → $code\n" . mb_substr(strip_tags((string) $res->getContent()), 0, 600));
                } else {
                    $this->assertContains($code, [403, 404, 302], "$role $url seharusnya ditolak, dapat $code");
                }
            }
        }
    }

    public function test_mahasiswa_tidak_bisa_lihat_kuitansi_orang_lain(): void
    {
        $u = User::where('role', 'mahasiswa')->first();
        $lain = Pembayaran::whereHas('tagihan', fn ($q) => $q->where('mahasiswa_id', '<>', $u->mahasiswa_id))->first();
        $this->actingAs($u)->get("/pembayaran/{$lain->id}/kuitansi")->assertNotFound();
        $this->actingAs($u)->get("/pembayaran/{$lain->id}/cetak")->assertNotFound();
        $this->actingAs($u)->get("/pembayaran/{$lain->id}/cetak?pdf=1")->assertNotFound();
        $prodi = User::where('role', 'prodi')->first();
        $luar = Pembayaran::whereHas('tagihan.mahasiswa', fn ($q) => $q->where('prodi_id', '<>', $prodi->prodi_id))->first();
        $this->actingAs($prodi)->get("/pembayaran/{$luar->id}/kuitansi")->assertNotFound();
    }

    public function test_ekspor(): void
    {
        $admin = User::where('role', 'admin')->first();
        foreach (['/tagihan', '/pembayaran', '/mahasiswa', '/laporan', '/laporan/tunggakan', '/laporan/harian', '/anggaran', '/anggaran/unit', '/anggaran/bulanan', '/anggaran/sumber', '/audit', '/pengeluaran', '/penerimaan'] as $u) {
            foreach (['xlsx', 'csv', 'pdf'] as $f) {
                $res = $this->actingAs($admin)->get("$u?export=$f");
                $this->assertSame(200, $res->getStatusCode(), "$u $f");
            }
        }
        $this->actingAs($admin)->get('/rka/' . RkaDokumen::first()->id . '/export?template=1')->assertOk();
    }

    public function test_alur_pembayaran_cicilan_void(): void
    {
        $admin = User::where('role', 'admin')->first();
        $t = Tagihan::where('status', 'belum')->where('jumlah', '>', 1000000)->first();
        $this->actingAs($admin)->post("/tagihan/{$t->id}/cicilan", ['n' => 3, 'pertama' => now()->toDateString(), 'interval' => 1])->assertSessionHas('ok');
        $this->assertSame(3, $t->cicilan()->count());
        $this->actingAs($admin)->post('/pembayaran', ['tagihan_id' => $t->id, 'jumlah' => '100.000', 'tanggal' => now()->toDateString(), 'metode' => 'Tunai'])->assertRedirect();
        $t->refresh();
        $this->assertSame('sebagian', $t->status);
        $this->assertSame(100000, (int) $t->terbayar);
        $p = Pembayaran::where('tagihan_id', $t->id)->latest('id')->first();
        $this->assertStringStartsWith('KW', $p->no_kuitansi);
        $this->actingAs($admin)->post('/pembayaran', ['tagihan_id' => $t->id, 'jumlah' => (string) ($t->sisa + 1), 'tanggal' => now()->toDateString(), 'metode' => 'Tunai'])->assertSessionHas('err');
        $this->actingAs($admin)->post("/pembayaran/{$p->id}/void", ['alasan' => 'salah input'])->assertSessionHas('ok');
        $this->assertSame(0, (int) $t->fresh()->terbayar);
        $this->assertSame('belum', $t->fresh()->status);
    }

    public function test_tagihan_massal_dengan_beasiswa(): void
    {
        $admin = User::where('role', 'admin')->first();
        $res = $this->actingAs($admin)->post('/tagihan/massal', ['biaya_id' => \App\Models\JenisBiaya::where('kode', 'WIS')->value('id'), 'periode' => '2099/2100 Ganjil', 'jumlah' => '1.500.000', 'jatuh_tempo' => '2099-08-01']);
        $res->assertSessionHas('ok');
        $n = Tagihan::where('periode', '2099/2100 Ganjil')->count();
        $this->assertSame(Mahasiswa::where('status', 'aktif')->count(), $n);
        $this->assertTrue(Tagihan::where('periode', '2099/2100 Ganjil')->where('potongan', '>', 0)->exists(), 'penerima KIP harus mendapat potongan');
        // jalankan ulang: semua dilewati
        $this->actingAs($admin)->post('/tagihan/massal', ['biaya_id' => \App\Models\JenisBiaya::where('kode', 'WIS')->value('id'), 'periode' => '2099/2100 Ganjil', 'jumlah' => '1.500.000', 'jatuh_tempo' => '2099-08-01']);
        $this->assertSame($n, Tagihan::where('periode', '2099/2100 Ganjil')->count());
    }

    public function test_pengeluaran_berjenjang_dan_pagu(): void
    {
        $admin = User::where('role', 'admin')->first(); $ketua = User::where('role', 'ketua')->first();
        $unit = \App\Models\UnitKerja::where('kode', 'INST')->value('id'); $akun = \App\Models\AkunAnggaran::where('kode', '5.3.01')->value('id'); $sd = \App\Models\SumberDana::value('id');
        $this->actingAs($admin)->post('/pengeluaran', ['tanggal' => now()->toDateString(), 'unit_id' => $unit, 'akun_id' => $akun, 'sumber_dana_id' => $sd, 'jumlah' => '999.000.000', 'uraian' => 'x'])->assertSessionHas('err');
        $this->actingAs($admin)->post('/pengeluaran', ['tanggal' => now()->toDateString(), 'unit_id' => $unit, 'akun_id' => $akun, 'sumber_dana_id' => $sd, 'jumlah' => '6.000.000', 'uraian' => 'ATK besar']);
        $p = Pengeluaran::latest('id')->first();
        $this->assertSame('diajukan', $p->status);
        $this->actingAs($admin)->post("/pengeluaran/{$p->id}/verifikasi")->assertSessionHas('ok');
        $this->actingAs($admin)->post("/pengeluaran/{$p->id}/setujui")->assertSessionHas('err'); // di atas batas → harus Ketua
        $this->actingAs($ketua)->post("/pengeluaran/{$p->id}/setujui")->assertSessionHas('ok');
        $this->actingAs($admin)->post("/pengeluaran/{$p->id}/bayar", ['tanggal_bayar' => now()->toDateString()])->assertSessionHas('ok');
        $this->assertSame('dibayar', $p->fresh()->status);
    }

    public function test_menu_dinamis(): void
    {
        $admin = User::where('role', 'admin')->first();
        $grp = \App\Models\Menu::whereNull('parent_id')->first();
        $this->actingAs($admin)->post('/menu', ['tipe' => 'url', 'parent_id' => $grp->id, 'label' => 'SIAKAD', 'icon' => 'link', 'target' => 'https://siakad.example.ac.id', 'roles' => ['admin', 'mahasiswa'], 'tab_baru' => 1])->assertSessionHas('ok');
        $this->actingAs($admin)->get('/dashboard')->assertSee('SIAKAD')->assertSee('https://siakad.example.ac.id', false);
        $this->actingAs(User::where('role', 'ketua')->first())->get('/dashboard')->assertDontSee('SIAKAD');
        $this->actingAs($admin)->post('/menu', ['tipe' => 'group', 'label' => 'Tautan Kampus'])->assertSessionHas('ok');
        // sembunyikan menu bawaan Pembayaran
        $m = \App\Models\Menu::where('target', 'pembayaran.index')->first();
        $this->actingAs($admin)->put("/menu/{$m->id}", ['tipe' => 'route', 'parent_id' => $m->parent_id, 'label' => 'Kas Masuk', 'icon' => 'cash', 'target' => 'pembayaran.index', 'aktif' => 0])->assertSessionHas('ok');
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('truncate">Kas Masuk', false);
        $this->actingAs($admin)->delete("/menu/{$m->id}")->assertSessionHas('err');
        $this->actingAs($admin)->post("/menu/{$m->id}/geser/naik")->assertRedirect();
        $this->actingAs($admin)->post('/menu/reset')->assertSessionHas('ok');
        $this->actingAs($admin)->get('/dashboard')->assertSee('Pembayaran')->assertDontSee('SIAKAD');
    }

    public function test_login_dan_wajib_ganti_sandi(): void
    {
        $u = User::where('role', 'ketua')->first();
        $u->update(['must_change' => true]);
        $this->post('/login', ['username' => 'ketua', 'password' => 'salah'])->assertSessionHas('err');
        $this->post('/login', ['username' => 'ketua', 'password' => 'Demo12345!'])->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/akun');
        $this->put('/akun', ['lama' => 'Demo12345!', 'baru' => 'SandiBaru2026', 'baru_confirmation' => 'SandiBaru2026'])->assertRedirect();
        $this->get('/dashboard')->assertOk();
    }

    public function test_upload_logo(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->get('/logo')->assertNotFound();
        $data = array_merge(app(\App\Services\Settings::class)->all(), ['batas_ketua' => '5.000.000']); unset($data['logo']);
        $png = \Illuminate\Http\UploadedFile::fake()->image('logo.png', 200, 200);
        $this->actingAs($admin)->put('/pengaturan', $data + ['logo' => $png])->assertSessionHas('ok');
        $this->assertStringStartsWith('branding/', setting('logo'));
        $this->get('/logo')->assertOk();
        $url = logo_url();
        $this->assertNotNull($url);
        $this->actingAs($admin)->get('/dashboard')->assertSee($url, false);
        $this->actingAs($admin)->get('/tagihan?export=pdf')->assertOk();
        $kw = \App\Models\Pembayaran::first();
        $this->actingAs($admin)->get("/pembayaran/{$kw->id}/cetak")->assertOk()->assertSee('140mm 217mm', false)->assertSee('class="wm"', false)->assertSee($url, false);
        $this->actingAs($admin)->get("/pembayaran/{$kw->id}/cetak?o=landscape")->assertOk()->assertSee('217mm 140mm', false);
        $pdf = $this->actingAs($admin)->get("/pembayaran/{$kw->id}/cetak?pdf=1")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // file selain gambar ditolak
        $this->actingAs($admin)->put('/pengaturan', $data + ['logo' => \Illuminate\Http\UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put('/pengaturan', $data + ['hapus_logo' => '1'])->assertSessionHas('ok');
        $this->assertNull(logo_url());
        auth()->logout();
        $this->get('/login')->assertOk()->assertDontSee('/logo?v=', false);
    }

    public function test_kosongkan_data_simulasi(): void
    {
        $admin = User::where('role', 'admin')->first();
        $admin->update(['password' => 'Rahasia123!']);
        $this->actingAs($admin)->get('/pengaturan')->assertOk()->assertSee('Kosongkan data');
        $this->actingAs($admin)->post('/pengaturan/kosongkan', ['grup' => ['mahasiswa'], 'konfirmasi' => 'kosongkan', 'password' => 'Rahasia123!'])->assertSessionHasErrors('konfirmasi');
        $this->actingAs($admin)->post('/pengaturan/kosongkan', ['grup' => ['mahasiswa'], 'konfirmasi' => 'KOSONGKAN', 'password' => 'salah'])->assertSessionHasErrors('password');
        $this->assertTrue(Mahasiswa::exists());
        $ketua = User::where('role', 'ketua')->first();
        $this->actingAs($ketua)->post('/pengaturan/kosongkan', ['grup' => ['master'], 'konfirmasi' => 'KOSONGKAN', 'password' => 'Demo12345!'])->assertForbidden();

        $this->actingAs($admin)->post('/pengaturan/kosongkan', ['grup' => ['master', 'pengguna', 'konten'], 'konfirmasi' => 'KOSONGKAN', 'password' => 'Rahasia123!'])->assertSessionHas('ok');
        foreach (['mahasiswa', 'tagihan', 'pembayaran', 'prodi', 'jenis_biaya', 'beasiswa', 'rka_dokumen', 'pengeluaran', 'penerimaan_lain', 'pages', 'pengumuman'] as $t) {
            $this->assertSame(0, \DB::table($t)->count(), $t);
        }
        $this->assertSame(['admin'], User::pluck('role')->all());
        $this->assertTrue(\DB::table('akun_anggaran')->exists());
        $this->assertTrue(\DB::table('menus')->exists());
        foreach (['/dashboard', '/mahasiswa', '/tagihan', '/pembayaran', '/laporan', '/laporan/tunggakan', '/anggaran', '/rka', '/pengeluaran', '/wa'] as $u) {
            $this->actingAs($admin)->get($u)->assertOk();
        }
        // data riil bisa langsung dimasukkan lagi
        $this->actingAs($admin)->post('/prodi', ['kode' => '063', 'nama' => 'Informatika', 'jenjang' => 'S1'])->assertSessionHasNoErrors();
        $this->assertSame(1, (int) \App\Models\Prodi::first()->id);
    }

    public function test_akuntansi(): void
    {
        $admin = User::where('role', 'admin')->first();
        $admin->update(['password' => 'Demo12345!']);
        $A = \App\Services\Akuntansi::class;
        $this->assertSame(100, \App\Models\Coa::count());
        $this->assertSame(0, \App\Models\AkunAnggaran::whereNull('coa_id')->count());
        // semua transaksi otomatis terjurnal
        $harus = Pembayaran::where('status', 'valid')->count() + Pengeluaran::where('status', 'dibayar')->count() + \App\Models\PenerimaanLain::where('status', 'valid')->count();
        $this->assertSame($harus, \App\Models\Jurnal::where('status', 'posted')->count());
        $this->assertSame(['dibuat' => 0, 'gagal' => 0], $A::sinkron());

        // neraca balance & neraca saldo seimbang
        $n = $A::neraca(now()->toDateString());
        $this->assertSame($n['tAset'], $n['tKew'] + $n['tAb']);
        $this->assertNotEquals(0, $n['tAset']);
        $m = $A::mutasi(null, null);
        $this->assertSame($m->sum('d'), $m->sum('k'));

        // jurnal manual: tidak seimbang ditolak, akun induk ditolak, seimbang diterima
        $kas = \App\Models\Coa::where('kode', '1118')->first(); $listrik = \App\Models\Coa::where('kode', '5052')->first(); $induk = \App\Models\Coa::where('kode', '1110')->first();
        $base = ['tanggal' => now()->toDateString(), 'keterangan' => 'Token listrik', 'sumber' => 'manual'];
        $this->actingAs($admin)->post('/akuntansi/jurnal', $base + ['baris' => [['coa_id' => $listrik->id, 'debit' => '200.000'], ['coa_id' => $kas->id, 'kredit' => '150.000']]])->assertSessionHasErrors('baris');
        $this->actingAs($admin)->post('/akuntansi/jurnal', $base + ['baris' => [['coa_id' => $listrik->id, 'debit' => '200.000'], ['coa_id' => $induk->id, 'kredit' => '200.000']]])->assertSessionHasErrors('baris');
        $sebelum = $A::neraca(now()->toDateString());
        $this->actingAs($admin)->post('/akuntansi/jurnal', $base + ['baris' => [['coa_id' => $listrik->id, 'debit' => '200.000'], ['coa_id' => $kas->id, 'kredit' => '200.000']]])->assertSessionHas('ok');
        $j = \App\Models\Jurnal::where('sumber', 'manual')->latest('id')->first();
        $this->assertSame(200000, (int) $j->detail()->sum('debit'));
        $sesudah = $A::neraca(now()->toDateString());
        $this->assertSame($sebelum['tAset'] - 200000, $sesudah['tAset']);
        $this->assertSame($sesudah['tAset'], $sesudah['tKew'] + $sesudah['tAb']);
        $ketua = User::where('role', 'ketua')->first();
        $this->actingAs($ketua)->post('/akuntansi/jurnal', $base + ['baris' => []])->assertForbidden();
        $this->actingAs($admin)->post("/akuntansi/jurnal/{$j->id}/void", ['alasan' => 'salah input'])->assertSessionHas('ok');
        $this->assertSame('void', $j->fresh()->status);

        // void pembayaran -> jurnalnya ikut batal
        $p = Pembayaran::where('status', 'valid')->first();
        $this->actingAs($admin)->post("/pembayaran/{$p->id}/void", ['alasan' => 'salah catat'])->assertSessionHasNoErrors();
        $this->assertSame('void', \App\Models\Jurnal::where('sumber', 'pembayaran')->where('sumber_id', $p->id)->value('status'));

        // laba rugi = surplus tahun berjalan di neraca
        $awal = $A::awalTahunBuku(now())->toDateString();
        $res = $this->actingAs($admin)->get('/akuntansi/laba-rugi?dari=' . $awal . '&sampai=' . now()->toDateString())->assertOk();
        $this->assertSame($A::neraca(now()->toDateString())['surplusBerjalan'], $res->viewData('surplus')['total']);

        foreach (['/akuntansi/jurnal', '/akuntansi/buku-besar', '/akuntansi/neraca-saldo', '/akuntansi/neraca', '/akuntansi/laba-rugi', '/akuntansi/laba-rugi?mode=bulanan'] as $u) {
            foreach (['xlsx', 'pdf'] as $f) $this->actingAs($admin)->get($u . (str_contains($u, '?') ? '&' : '?') . 'export=' . $f)->assertOk();
        }

        // impor COA dari Excel (format APLIKASI AKUNTANSI: No Coa | Nama | Normal | Pos | Anggaran)
        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ss->getActiveSheet()->setTitle('COAkun')->fromArray([['No Coa', 'Nama Perkiraan', 'Normal', 'Pos/Unpostable', 'Anggaran'], [5068, 'Biaya Akreditasi', 'D', 'Y', 25000000], [4103, 'SPP Mahasiswa', 'K', 'Y', 400000000], [5068, 'Duplikat', 'D', 'Y', 0]]);
        $f = tempnam(sys_get_temp_dir(), 'coa') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($f);
        $up = new \Illuminate\Http\UploadedFile($f, 'coa.xlsx', null, null, true);
        $this->actingAs($admin)->post('/referensi/coa/impor', ['berkas' => $up])->assertSessionHas('ok');
        $this->assertSame('Biaya Akreditasi', \App\Models\Coa::where('kode', '5068')->value('nama'));
        $this->assertSame('beban', \App\Models\Coa::where('kode', '5068')->value('kategori'));
        $this->assertSame(400000000, (int) \App\Models\Coa::where('kode', '4103')->value('anggaran'));

        // kosongkan jurnal
        $this->actingAs($admin)->post('/pengaturan/kosongkan', ['grup' => ['jurnal'], 'konfirmasi' => 'KOSONGKAN', 'password' => 'Demo12345!'])->assertSessionHas('ok');
        $this->assertSame(0, \App\Models\Jurnal::count());
        $this->actingAs($admin)->post('/akuntansi/sinkron')->assertSessionHas('ok');
        $this->assertGreaterThan(0, \App\Models\Jurnal::count());
    }
}
