<?php

namespace Database\Seeders;

use App\Models\AkunAnggaran;
use App\Models\Beasiswa;
use App\Models\JenisBiaya;
use App\Models\Mahasiswa;
use App\Models\Page;
use App\Models\Pembayaran;
use App\Models\PenerimaanLain;
use App\Models\Pengeluaran;
use App\Models\Pengumuman;
use App\Models\PotonganMhs;
use App\Models\Prodi;
use App\Models\RkaDokumen;
use App\Models\RkaItem;
use App\Models\SumberDana;
use App\Models\Tagihan;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\Anggaran;
use App\Services\RefData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Data contoh untuk mencoba Finstb: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        mt_srand(42);
        $now = Carbon::now();

        $prodi = collect([['TI', 'Teknik Informatika', 'S1'], ['SI', 'Sistem Informasi', 'S1'], ['MI', 'Manajemen Informatika', 'D3'], ['KA', 'Komputerisasi Akuntansi', 'D3']])
            ->map(fn ($p) => Prodi::firstOrCreate(['kode' => $p[0]], ['nama' => $p[1], 'jenjang' => $p[2]]));
        RefData::syncUnitProdi();

        $biaya = collect([['UKT', 'Uang Kuliah (UKT/SPP)', 3500000], ['REG', 'Registrasi & Daftar Ulang', 500000], ['PRAK', 'Praktikum Laboratorium', 750000], ['WIS', 'Wisuda', 1500000]])
            ->map(fn ($b) => JenisBiaya::firstOrCreate(['kode' => $b[0]], ['nama' => $b[1], 'nominal_default' => $b[2]]));
        RefData::seed();

        $bPres = Beasiswa::firstOrCreate(['kode' => 'PRES'], ['nama' => 'Beasiswa Prestasi', 'tipe' => 'persen', 'nilai' => 50]);
        $bKip = Beasiswa::firstOrCreate(['kode' => 'KIP'], ['nama' => 'KIP Kuliah', 'tipe' => 'persen', 'nilai' => 100]);
        $bYat = Beasiswa::firstOrCreate(['kode' => 'YTM'], ['nama' => 'Keringanan Yatim', 'tipe' => 'nominal', 'nilai' => 1000000]);

        $depan = ['Ahmad', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko', 'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rizky', 'Sari', 'Taufik', 'Ulfa', 'Wahyu', 'Yuni', 'Zahra', 'Bayu', 'Nisa'];
        $belakang = ['Saputra', 'Lestari', 'Pratama', 'Wulandari', 'Hidayat', 'Siregar', 'Nasution', 'Rahmawati', 'Kurniawan', 'Harahap', 'Permata', 'Simanjuntak', 'Ramadhan', 'Fitriani'];
        if (!Mahasiswa::exists()) {
            $n = 0;
            foreach ($prodi as $p) foreach ([$now->year - 3, $now->year - 2, $now->year - 1, $now->year] as $ang) {
                for ($i = 1; $i <= 9; $i++) {
                    $n++;
                    Mahasiswa::create(['nim' => $ang . $p->kode . str_pad((string) $i, 3, '0', STR_PAD_LEFT), 'nama' => $depan[array_rand($depan)] . ' ' . $belakang[array_rand($belakang)],
                        'prodi_id' => $p->id, 'angkatan' => $ang, 'status' => $i === 9 && $ang < $now->year - 2 ? 'cuti' : 'aktif',
                        'hp' => $i % 4 ? '0812' . str_pad((string) mt_rand(1000000, 9999999), 8, '0', STR_PAD_LEFT) : null, 'email' => null]);
                }
            }
        }
        $mhs = Mahasiswa::where('status', 'aktif')->get();
        foreach ($mhs->random(8) as $m) PotonganMhs::firstOrCreate(['mahasiswa_id' => $m->id, 'beasiswa_id' => $bPres->id, 'jenis_biaya_id' => $biaya[0]->id]);
        foreach ($mhs->random(4) as $m) PotonganMhs::firstOrCreate(['mahasiswa_id' => $m->id, 'beasiswa_id' => $bKip->id]);
        foreach ($mhs->random(3) as $m) PotonganMhs::firstOrCreate(['mahasiswa_id' => $m->id, 'beasiswa_id' => $bYat->id, 'jenis_biaya_id' => $biaya[0]->id]);

        $admin = User::where('role', 'admin')->first();
        if (!User::where('username', 'ketua')->exists()) {
            User::create(['username' => 'ketua', 'nama' => 'Dr. Ketua STIMIK', 'password' => 'Demo12345!', 'role' => 'ketua']);
            User::create(['username' => 'prodi.ti', 'nama' => 'Kaprodi TI', 'password' => 'Demo12345!', 'role' => 'prodi', 'prodi_id' => $prodi[0]->id]);
            $m1 = $mhs->first();
            User::create(['username' => $m1->nim, 'nama' => $m1->nama, 'password' => 'Demo12345!', 'role' => 'mahasiswa', 'mahasiswa_id' => $m1->id]);
        }

        // Tagihan dua semester + pembayaran tersebar 12 bulan terakhir
        if (!Tagihan::exists()) {
            $periods = [
                [($now->year - 1) . '/' . $now->year . ' Genap', $now->copy()->subMonths(9)->startOfMonth()->addDays(14)],
                [$now->year . '/' . ($now->year + 1) . ' Ganjil', $now->copy()->subMonths(3)->startOfMonth()->addDays(14)],
            ];
            $metode = Pembayaran::METODE;
            foreach ($periods as $pi => [$per, $due]) {
                foreach ($mhs as $m) {
                    foreach ([[$biaya[0], 3500000], [$biaya[1], 500000], [$biaya[2], 750000]] as [$b, $jml]) {
                        if ($b->kode === 'PRAK' && $m->prodi->jenjang === 'S1' && $pi === 0) continue;
                        [$pot, $names] = \App\Services\TagihanService::potonganOtomatis($m->id, $b->id, $per, $jml);
                        $net = $jml - $pot;
                        $t = Tagihan::create(['mahasiswa_id' => $m->id, 'jenis_biaya_id' => $b->id, 'periode' => $per, 'jumlah' => $net, 'terbayar' => 0,
                            'jatuh_tempo' => $due->toDateString(), 'status' => $net === 0 ? 'lunas' : 'belum', 'jumlah_awal' => $pot ? $jml : null, 'potongan' => $pot,
                            'ket_potongan' => $pot ? implode('; ', $names) : null]);
                        if ($net === 0) continue;
                        $r = mt_rand(1, 100);
                        $bayar = $pi === 0 ? ($r <= 80 ? $net : ($r <= 92 ? intdiv($net, 2) : 0)) : ($r <= 55 ? $net : ($r <= 75 ? intdiv($net, 2) : 0));
                        $sisa = $bayar; $k = 0;
                        while ($sisa > 0) {
                            $part = $sisa > 1000000 && mt_rand(0, 1) ? intdiv($sisa, 2) : $sisa;
                            $tgl = $due->copy()->subDays(20)->addDays(mt_rand(0, 75) + $k * 30);
                            if ($tgl->isFuture()) $tgl = $now->copy()->subDays(mt_rand(0, 10));
                            $p = Pembayaran::create(['no_kuitansi' => 'TMP' . uniqid(), 'tagihan_id' => $t->id, 'jumlah' => $part, 'tanggal' => $tgl->toDateString(),
                                'metode' => $metode[mt_rand(0, 3)], 'status' => 'valid', 'dibuat_oleh' => $admin->id]);
                            $p->update(['no_kuitansi' => 'KW' . $tgl->format('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
                            $sisa -= $part; $k++;
                        }
                        $t->update(['terbayar' => $bayar, 'status' => Tagihan::statusDari($net, $bayar)]);
                    }
                }
            }
        }

        // RKAT tahun berjalan (disahkan) + pengeluaran & penerimaan lain
        $thn = $now->year;
        if (!RkaDokumen::where('tahun', $thn)->exists()) {
            $ketua = User::where('role', 'ketua')->first();
            $doc = RkaDokumen::create(['tahun' => $thn, 'versi' => 1, 'status' => 'disahkan', 'dibuat_oleh' => $admin->id, 'diajukan_at' => now(), 'disahkan_oleh' => $ketua->id, 'disahkan_at' => now()]);
            $A = AkunAnggaran::pluck('id', 'kode'); $S = SumberDana::pluck('id', 'kode'); $U = UnitKerja::pluck('id', 'kode');
            $items = [
                ['TI', '4.1.01', 'MHS', 420000000], ['SI', '4.1.01', 'MHS', 380000000], ['MI', '4.1.01', 'MHS', 260000000], ['KA', '4.1.01', 'MHS', 240000000],
                ['INST', '4.1.02', 'MHS', 70000000], ['INST', '4.1.03', 'MHS', 90000000], ['INST', '4.2.01', 'YYS', 250000000], ['INST', '4.2.02', 'HBH', 150000000],
                ['INST', '5.1.01', 'MHS', 600000000], ['INST', '5.1.02', 'MHS', 240000000], ['INST', '5.1.03', 'MHS', 120000000], ['INST', '5.3.02', 'MHS', 96000000],
                ['INST', '5.3.03', 'YYS', 80000000], ['INST', '5.3.01', 'MHS', 36000000], ['TI', '5.2.01', 'MHS', 60000000], ['SI', '5.2.01', 'MHS', 50000000],
                ['TI', '5.6.01', 'HBH', 120000000], ['KEM', '5.4.01', 'MHS', 45000000], ['KEM', '5.4.03', 'YYS', 30000000], ['INST', '5.5.01', 'HBH', 40000000],
            ];
            foreach ($items as [$u, $a, $s, $tot]) {
                $m = []; foreach (Anggaran::bagiRata($tot) as $i => $v) $m['m' . $i] = $v;
                RkaItem::create($m + ['dokumen_id' => $doc->id, 'unit_id' => $U[$u], 'akun_id' => $A[$a], 'sumber_dana_id' => $S[$s]]);
            }
            $belanja = [['INST', '5.1.01', 'MHS', 50000000, 'Gaji dosen tetap'], ['INST', '5.1.02', 'MHS', 20000000, 'Gaji tendik'], ['INST', '5.3.02', 'MHS', 7800000, 'Listrik & internet'],
                ['INST', '5.1.03', 'MHS', 9500000, 'Honor dosen LB'], ['TI', '5.2.01', 'MHS', 4200000, 'Bahan praktikum jaringan']];
            // simulasi: bayar dari kas/bank yang saldonya paling besar saat itu
            $kasIds = \App\Models\Coa::whereIn('kode', ['1121', '1122', '1123', '1111'])->pluck('id')->values();
            $kasTerbesar = fn () => \Illuminate\Support\Facades\DB::table('jurnal_detail as d')->join('jurnal as j', 'j.id', '=', 'd.jurnal_id')->where('j.status', 'posted')
                ->whereIn('d.coa_id', $kasIds)->groupBy('d.coa_id')->select('d.coa_id', \Illuminate\Support\Facades\DB::raw('SUM(d.debit) - SUM(d.kredit) AS s'))
                ->orderByDesc('s')->value('coa_id') ?? $kasIds->first();
            for ($mo = 1; $mo <= $now->month; $mo++) {
                foreach ($belanja as [$u, $a, $s, $j, $ur]) {
                    $tgl = Carbon::create($thn, $mo, mt_rand(2, 25));
                    if ($tgl->isFuture()) $tgl = $now->copy();
                    $last = $mo === $now->month;
                    $st = $last ? ['diajukan', 'diverifikasi', 'disetujui', 'dibayar'][mt_rand(0, 3)] : 'dibayar';
                    $p = Pengeluaran::create(['no_bukti' => 'TMP' . uniqid(), 'tanggal' => $tgl->toDateString(), 'unit_id' => $U[$u], 'akun_id' => $A[$a], 'sumber_dana_id' => $S[$s],
                        'jumlah' => (int) round($j * (0.85 + mt_rand(0, 30) / 100), -3), 'uraian' => "$ur " . bulan_nama($mo, true), 'status' => $st, 'pengaju_id' => $admin->id,
                        'verifikator_id' => $st !== 'diajukan' ? $admin->id : null, 'penyetuju_id' => in_array($st, ['disetujui', 'dibayar']) ? $ketua->id : null,
                        'pembayar_id' => $st === 'dibayar' ? $admin->id : null, 'tanggal_bayar' => $st === 'dibayar' ? $tgl->toDateString() : null,
                        'kas_coa_id' => $st === 'dibayar' && $kasIds->count() ? $kasTerbesar() : null]);
                    $p->update(['no_bukti' => 'BK' . $tgl->format('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
                }
                if ($mo % 3 === 0) {
                    $p = PenerimaanLain::create(['no_bukti' => 'TMP' . uniqid(), 'tanggal' => Carbon::create($thn, $mo, 10)->toDateString(), 'unit_id' => $U['INST'], 'akun_id' => $A['4.2.01'],
                        'sumber_dana_id' => $S['YYS'], 'jumlah' => 60000000, 'uraian' => 'Bantuan operasional yayasan triwulan ' . ($mo / 3), 'status' => 'valid', 'dibuat_oleh' => $admin->id]);
                    $p->update(['no_bukti' => 'PL' . Carbon::create($thn, $mo, 10)->format('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
                }
            }
        }

        if (!Page::exists()) {
            Page::create(['slug' => 'rekening-pembayaran', 'judul' => 'Rekening Pembayaran', 'aktif' => true, 'konten' => "## Cara membayar biaya kuliah\n\nTransfer ke rekening resmi kampus berikut:\n\n| Bank | No. Rekening | Atas Nama |\n|---|---|---|\n| Bank Contoh | 123-456-7890 | Yayasan Tunas Bangsa |\n\n1. Cantumkan **NIM** pada berita transfer.\n2. Simpan bukti transfer.\n3. Kuitansi akan muncul di menu **Tagihan Saya** setelah diverifikasi Bagian Keuangan.\n\n> Pembayaran tunai dapat dilakukan di loket keuangan, Senin–Jumat pukul 08.00–15.00."]);
            $grp = \App\Models\Menu::whereNull('parent_id')->where('label', 'Ringkasan')->first();
            if ($grp) \App\Models\Menu::create(['parent_id' => $grp->id, 'label' => 'Rekening Pembayaran', 'icon' => 'bank', 'tipe' => 'page', 'target' => 'rekening-pembayaran', 'urutan' => 30]);
            \Illuminate\Support\Facades\Cache::forget('finstb.menus');
            Pengumuman::create(['judul' => 'Batas pembayaran semester ganjil', 'isi' => 'Mohon lunasi tagihan sebelum ujian tengah semester.', 'tipe' => 'info', 'roles' => ['mahasiswa'], 'dibuat_oleh' => $admin->id]);
        }
        $this->command?->info('Data contoh dibuat. Akun demo: ketua / prodi.ti / ' . ($mhs->first()->nim ?? '-') . ' (kata sandi: Demo12345!)');
    }
}
