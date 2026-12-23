<?php

namespace App\Services;

use App\Models\AkunAnggaran;
use App\Models\Coa;
use App\Models\Jurnal;
use App\Models\Pembayaran;
use App\Models\PenerimaanLain;
use App\Models\Pengeluaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Akuntansi berbasis kas: bagan akun (COA), jurnal umum, buku besar, neraca, dan laporan aktivitas.
 * Pembayaran mahasiswa, pengeluaran yang dibayar, dan penerimaan lain dijurnal otomatis.
 */
class Akuntansi
{
    /** Bagan akun STIMIK Tunas Bangsa (dari APLIKASI AKUNTANSI STIMIK 2021): kode, nama, saldo normal, bisa diposting, anggaran/tahun. */
    public const COA = [
        ['1000', 'Aset', 'D', false, 0],
        ['1100', 'Aset Lancar', 'D', false, 0],
        ['1110', 'Kas', 'D', false, 0],
        ['1111', 'Kas Bendahara', 'D', true, 0],
        ['1118', 'Kas Kecil', 'D', true, 0],
        ['1120', 'Bank', 'D', false, 0],
        ['1121', 'Bank BSM', 'D', true, 0],
        ['1122', 'Bank MANDIRI', 'D', true, 0],
        ['1123', 'Virtual Account (MANDIRI)', 'D', true, 0],
        ['1124', 'Bank BRI', 'D', true, 0],
        ['1125', 'Sea Bank', 'D', true, 0],
        ['1126', 'Bank BTN', 'D', true, 0],
        ['1150', 'Aset Lancar Lainnya', 'D', false, 0],
        ['1151', 'Bon Operasional', 'D', true, 0],
        ['1152', 'Bon STIT', 'D', true, 0],
        ['1153', 'Kas Bon', 'D', true, 0],
        ['1200', 'Aset Tetap', 'D', false, 0],
        ['1201', 'Tanah', 'D', true, 0],
        ['1202', 'Bangunan', 'D', true, 0],
        ['1203', 'Akum Penyusutan Bangunan', 'K', true, 0],
        ['1204', 'Perlengkapan/Perabot', 'D', true, 0],
        ['1205', 'Akum Peny Perlengkapan/Perabot', 'K', true, 0],
        ['1206', 'Peralatan / Equipment', 'D', true, 0],
        ['1207', 'Akum Peny Peralatan  / Equipment', 'K', true, 0],
        ['1208', 'Kendaraan', 'D', true, 0],
        ['1209', 'Akum Penyusutan Kendaraan', 'K', true, 0],
        ['2000', 'Kewajiban & Aset Bersih', 'K', false, 0],
        ['2100', 'Kewajiban Jangka Pendek', 'K', false, 0],
        ['2101', 'Utang Artha Perwira', 'K', true, 0],
        ['2102', 'Utang Internal', 'K', true, 0],
        ['2103', 'Utang Lembaga Keuangan', 'K', true, 0],
        ['2119', 'Utang Gaji', 'K', true, 0],
        ['2151', 'Utang Lainnya', 'K', true, 0],
        ['2200', 'Kewajiban Lainnya', 'K', false, 0],
        ['2201', 'Titipan Mahasiswa', 'K', true, 0],
        ['2202', 'Titipan Donasi', 'K', true, 0],
        ['2209', 'Titipan Lainnya', 'K', true, 0],
        ['2300', 'Kewajiban Jangka Panjang', 'K', true, 0],
        ['2301', 'Utang  Jangka Panjang', 'K', true, 0],
        ['3001', 'Modal STIMIK', 'K', true, 0],
        ['3002', 'Prive', 'D', true, 0],
        ['3100', 'Aset Bersih', 'K', false, 0],
        ['3110', 'Aset Bersih', 'K', true, 0],
        ['3111', 'Saldo Awal', 'K', true, 0],
        ['3112', 'Surplus/Defisit', 'K', true, 0],
        ['3113', 'Saldo Akhir', 'K', true, 0],
        ['4000', 'Penerimaan Sumbangan', 'K', false, 0],
        ['4001', 'Uang Pangkal', 'K', true, 0],
        ['4002', 'Sumbangan Masyarakan', 'K', true, 0],
        ['4003', 'Sumbangan Pemerintah', 'K', true, 0],
        ['4100', 'Penerimaan Pendidikan', 'K', false, 0],
        ['4101', 'Biaya awal kuliah Reguler', 'K', true, 0],
        ['4102', 'Biaya awal kuliah Program lain', 'K', true, 0],
        ['4103', 'SPP', 'K', true, 400000000],
        ['4104', 'KP', 'K', true, 50000000],
        ['4105', 'Skripsi', 'K', true, 0],
        ['4106', 'KIP Kuliah', 'K', true, 0],
        ['4107', 'Tanggungan Alumni', 'K', true, 0],
        ['4108', 'SKS', 'K', true, 0],
        ['4109', 'Administrasi Lainnya', 'K', true, 0],
        ['4110', 'Wisuda', 'K', true, 0],
        ['4111', 'Penrimaan UKT/SPP kemendikbud', 'K', true, 0],
        ['4112', 'Sumbangan Institusi', 'K', true, 0],
        ['5000', 'Beban Tenaga Kerja', 'D', false, 0],
        ['5001', 'Gaji Karyawan & Dosen', 'D', true, 0],
        ['5002', 'Transport Dinas Luar', 'D', true, 0],
        ['5007', 'THR', 'D', true, 0],
        ['5008', 'Honor Pelaksanaan UAS & UTS', 'D', true, 0],
        ['5009', 'BPJS Ketenagakerjaan (JKK,JKM, JHT)', 'D', true, 0],
        ['5010', 'Buruh Harian Lepas', 'D', true, 0],
        ['5050', 'Beban Operasional', 'D', false, 0],
        ['5051', 'Biaya ATK / Barang Cetak /Fot Copy', 'D', true, 0],
        ['5052', 'Listrik', 'D', true, 0],
        ['5053', 'Perlengkapan yg tdk Dikapitalisir', 'D', true, 0],
        ['5054', 'Telekomunikasi', 'D', true, 0],
        ['5055', 'Rumah Tangga', 'D', true, 0],
        ['5056', 'Speddy', 'D', true, 0],
        ['5057', 'Pemeliharaan & Perbaikan Bangunan', 'D', true, 0],
        ['5058', 'Pemeliharaan & Perbaikan Peralatan/Perlengkapan', 'D', true, 0],
        ['5060', 'Rapat / Perjamuan PT', 'D', true, 0],
        ['5061', 'Transport Pak Fajar', 'D', true, 0],
        ['5062', 'Operasional Yayasan', 'D', true, 0],
        ['5063', 'Marketing (Pulsa admin Paket data, reword, doorprize)', 'D', true, 0],
        ['5064', 'Pelatihan/ Investasi SDM', 'D', true, 0],
        ['5065', 'Kegiatan Kampus', 'D', true, 0],
        ['5066', 'Pembuatan KTM dan Almamater', 'D', true, 0],
        ['5067', 'Biaya Peralatan', 'D', true, 0],
        ['5900', 'Biaya Penyusutan', 'D', false, 0],
        ['5901', 'Beban Penyusutan Bangunan', 'D', true, 0],
        ['5902', 'Beban Penyusutan Perlengkapan/Perabot', 'D', true, 0],
        ['5903', 'Beban Penyusutan Peralatan/Equitment', 'D', true, 0],
        ['5904', 'Beban Penyusutan Kendaraan', 'D', true, 0],
        ['6000', 'Pendapatan Diluar Usaha', 'K', false, 0],
        ['6001', 'Bagi Hasil Bank', 'K', true, 0],
        ['6002', 'Pendapatan Lainnya', 'K', true, 0],
        ['6010', 'Biaya Diluar Usaha', 'D', false, 0],
        ['6014', 'Dana Sosial', 'D', true, 0],
        ['6015', 'Transport Tamu', 'D', true, 0],
        ['7000', 'Beban Lainnya', 'D', false, 0],
        ['5011', 'BPJS Kesehatan', 'D', true, 0],
    ];

    /** Pemetaan bawaan akun RKAT -> akun COA. */
    public const MAP_AKUN = [
        '4.1.01' => '4103', '4.1.02' => '4101', '4.1.03' => '4109', '4.1.04' => '4110', '4.1.99' => '4109',
        '4.2.01' => '4112', '4.2.02' => '4003', '4.2.03' => '4002', '4.2.04' => '4002',
        '4.3.01' => '6002', '4.3.02' => '6002', '4.3.03' => '6001',
        '5.1.01' => '5001', '5.1.02' => '5001', '5.1.03' => '5008', '5.1.04' => '5009',
        '5.2.01' => '5065', '5.2.02' => '5008', '5.2.03' => '5053', '5.2.04' => '5064',
        '5.3.01' => '5051', '5.3.02' => '5052', '5.3.03' => '5058', '5.3.04' => '5055', '5.3.05' => '5002', '5.3.06' => '5060',
        '5.4.01' => '5065', '5.4.02' => '6014', '5.4.03' => '5065',
        '5.5.01' => '5064', '5.5.02' => '6014', '5.5.03' => '5064',
        '5.6.01' => '1206', '5.6.02' => '5067', '5.6.03' => '1204', '5.9.01' => '5053',
    ];

    /** Kunci pengaturan akun kas/bank per metode pembayaran. */
    public const KAS_METODE = [
        'Tunai' => 'coa_tunai', 'Transfer Bank' => 'coa_transfer', 'Virtual Account' => 'coa_va', 'QRIS' => 'coa_qris', 'Lainnya' => 'coa_lainnya',
    ];

    public const KATEGORI = [
        'aset' => 'Aset', 'kewajiban' => 'Kewajiban', 'aset_bersih' => 'Aset Bersih',
        'pendapatan' => 'Pendapatan', 'beban' => 'Beban', 'pendapatan_lain' => 'Pendapatan di Luar Usaha', 'beban_lain' => 'Beban di Luar Usaha',
    ];

    public const SUMBER = ['manual' => 'Jurnal umum', 'saldo_awal' => 'Saldo awal', 'penyesuaian' => 'Penyesuaian',
        'pembayaran' => 'Pembayaran mahasiswa', 'pengeluaran' => 'Pengeluaran', 'penerimaan' => 'Penerimaan lain'];

    public static function kategori(string $kode, string $normal): string
    {
        return match ($kode[0] ?? '') {
            '1' => 'aset', '2' => 'kewajiban', '3' => 'aset_bersih', '4' => 'pendapatan', '5' => 'beban',
            default => $normal === 'K' ? 'pendapatan_lain' : 'beban_lain',
        };
    }

    /** Kategori bersaldo normal debit (aset & beban): saldo = debit - kredit. */
    public static function debitNormal(string $kategori): bool
    {
        return in_array($kategori, ['aset', 'beban', 'beban_lain'], true);
    }

    public static function seedCoa(): void
    {
        if (Coa::exists()) return;
        foreach (self::COA as $i => [$k, $n, $norm, $pos, $ang]) {
            Coa::create(['kode' => $k, 'nama' => $n, 'normal' => $norm, 'postable' => $pos, 'anggaran' => $ang, 'kategori' => self::kategori($k, $norm)]);
        }
        self::mapDefault();
    }

    public static function mapDefault(): void
    {
        $coa = Coa::pluck('id', 'kode');
        foreach (self::MAP_AKUN as $ka => $kc) {
            if (isset($coa[$kc])) AkunAnggaran::where('kode', $ka)->whereNull('coa_id')->update(['coa_id' => $coa[$kc]]);
        }
    }

    public static function coaKode(?string $kode): ?Coa
    {
        return $kode ? Coa::where('kode', $kode)->where('postable', true)->first() : null;
    }

    public static function kasUntukMetode(string $metode): ?Coa
    {
        return self::coaKode(setting(self::KAS_METODE[$metode] ?? 'coa_lainnya'));
    }

    /** Daftar akun yang bisa diposting, untuk pilihan di form. */
    public static function pilihan(?array $kategori = null): Collection
    {
        return Coa::where('postable', true)->where('aktif', true)
            ->when($kategori, fn ($q) => $q->whereIn('kategori', $kategori))->orderBy('kode')->get();
    }

    public static function awalTahunBuku(Carbon|string $tgl): Carbon
    {
        $t = Carbon::parse($tgl); $m = max(1, min(12, (int) setting('bulan_awal_buku', 1)));
        $y = $t->month >= $m ? $t->year : $t->year - 1;
        return Carbon::create($y, $m, 1)->startOfDay();
    }

    // ---------------------------------------------------------------- membuat jurnal

    /**
     * @param array $h ['tanggal','keterangan','sumber','sumber_id','ref']
     * @param array $baris [['coa_id','debit','kredit','keterangan'], ...]
     */
    public static function buat(array $h, array $baris): Jurnal
    {
        $baris = array_values(array_filter($baris, fn ($b) => (int) ($b['debit'] ?? 0) > 0 || (int) ($b['kredit'] ?? 0) > 0));
        if (count($baris) < 2) throw ValidationException::withMessages(['baris' => 'Jurnal minimal berisi dua baris (debit dan kredit).']);
        $d = $k = 0;
        $ids = Coa::whereIn('id', array_column($baris, 'coa_id'))->where('postable', true)->pluck('id')->all();
        foreach ($baris as $i => $b) {
            $bd = (int) ($b['debit'] ?? 0); $bk = (int) ($b['kredit'] ?? 0);
            if ($bd < 0 || $bk < 0 || ($bd > 0 && $bk > 0)) throw ValidationException::withMessages(['baris' => 'Baris ' . ($i + 1) . ': isi debit atau kredit saja, tidak boleh keduanya.']);
            if (!in_array((int) $b['coa_id'], $ids)) throw ValidationException::withMessages(['baris' => 'Baris ' . ($i + 1) . ': akun tidak valid atau akun induk (tidak bisa diposting).']);
            $d += $bd; $k += $bk;
        }
        if ($d !== $k) throw ValidationException::withMessages(['baris' => 'Jurnal tidak seimbang: debit ' . rupiah($d) . ', kredit ' . rupiah($k) . '.']);

        return DB::transaction(function () use ($h, $baris) {
            $j = Jurnal::create([
                'no_jurnal' => 'TMP-' . bin2hex(random_bytes(8)), 'tanggal' => $h['tanggal'], 'keterangan' => mb_substr((string) $h['keterangan'], 0, 255),
                'sumber' => $h['sumber'] ?? 'manual', 'sumber_id' => $h['sumber_id'] ?? null, 'ref' => $h['ref'] ?? null,
                'status' => 'posted', 'dibuat_oleh' => $h['dibuat_oleh'] ?? auth()->id(),
            ]);
            $j->update(['no_jurnal' => 'JU' . Carbon::parse($h['tanggal'])->format('ym') . '-' . str_pad((string) $j->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($baris as $b) {
                $j->detail()->create(['coa_id' => (int) $b['coa_id'], 'debit' => (int) ($b['debit'] ?? 0), 'kredit' => (int) ($b['kredit'] ?? 0),
                    'keterangan' => isset($b['keterangan']) && $b['keterangan'] !== '' ? mb_substr((string) $b['keterangan'], 0, 255) : null]);
            }
            return $j;
        });
    }

    private static function otomatis(string $sumber, int $id): ?Jurnal
    {
        return Jurnal::where('sumber', $sumber)->where('sumber_id', $id)->first();
    }

    private static function batalkan(?Jurnal $j, string $alasan): void
    {
        if ($j && $j->status === 'posted') $j->update(['status' => 'void', 'void_alasan' => mb_substr($alasan, 0, 255)]);
    }

    /** @return bool|null true = dijurnal, false = akun belum dipetakan, null = tidak perlu */
    public static function jurnalPembayaran(Pembayaran $p): ?bool
    {
        $j = self::otomatis('pembayaran', $p->id);
        if ($p->status === 'void') { self::batalkan($j, 'Pembayaran di-void: ' . $p->void_alasan); return null; }
        if ($j) { if ($j->ref !== $p->no_kuitansi) $j->update(['ref' => $p->no_kuitansi]); return null; }
        $t = $p->tagihan()->with(['mahasiswa', 'jenisBiaya.akun.coa'])->first();
        $kas = self::kasUntukMetode($p->metode);
        $pend = $t?->jenisBiaya?->akun?->coa ?? self::coaKode(setting('coa_pendapatan_default'));
        if (!$t || !$kas || !$pend || !$pend->postable) return false;
        $ket = trim($t->mahasiswa->nama . ' (' . $t->mahasiswa->nim . ') ' . $t->jenisBiaya->nama . ' ' . $t->periode);
        self::buat(['tanggal' => $p->tanggal->toDateString(), 'keterangan' => $ket, 'sumber' => 'pembayaran', 'sumber_id' => $p->id, 'ref' => $p->no_kuitansi, 'dibuat_oleh' => $p->dibuat_oleh],
            [['coa_id' => $kas->id, 'debit' => $p->jumlah], ['coa_id' => $pend->id, 'kredit' => $p->jumlah]]);
        return true;
    }

    public static function jurnalPengeluaran(Pengeluaran $p): ?bool
    {
        $j = self::otomatis('pengeluaran', $p->id);
        if ($p->status !== 'dibayar') { if ($j) self::batalkan($j, 'Status pengeluaran: ' . $p->status); return null; }
        if ($j) { if ($j->ref !== $p->no_bukti) $j->update(['ref' => $p->no_bukti]); return null; }
        $beban = $p->akun?->coa;
        $kas = $p->kas_coa_id ? Coa::where('postable', true)->find($p->kas_coa_id) : self::coaKode(setting('coa_kas_keluar'));
        if (!$beban || !$beban->postable || !$kas) return false;
        self::buat(['tanggal' => ($p->tanggal_bayar ?? $p->tanggal)->toDateString(), 'keterangan' => $p->uraian . ($p->penerima ? ' - ' . $p->penerima : ''), 'sumber' => 'pengeluaran',
            'sumber_id' => $p->id, 'ref' => $p->no_bukti, 'dibuat_oleh' => $p->pembayar_id],
            [['coa_id' => $beban->id, 'debit' => $p->jumlah], ['coa_id' => $kas->id, 'kredit' => $p->jumlah]]);
        return true;
    }

    public static function jurnalPenerimaan(PenerimaanLain $p): ?bool
    {
        $j = self::otomatis('penerimaan', $p->id);
        if ($p->status === 'void') { self::batalkan($j, 'Penerimaan di-void: ' . $p->void_alasan); return null; }
        if ($j) { if ($j->ref !== $p->no_bukti) $j->update(['ref' => $p->no_bukti]); return null; }
        $pend = $p->akun?->coa;
        $kas = $p->kas_coa_id ? Coa::where('postable', true)->find($p->kas_coa_id) : self::coaKode(setting('coa_kas_masuk'));
        if (!$pend || !$pend->postable || !$kas) return false;
        self::buat(['tanggal' => $p->tanggal->toDateString(), 'keterangan' => $p->uraian, 'sumber' => 'penerimaan', 'sumber_id' => $p->id, 'ref' => $p->no_bukti, 'dibuat_oleh' => $p->dibuat_oleh],
            [['coa_id' => $kas->id, 'debit' => $p->jumlah], ['coa_id' => $pend->id, 'kredit' => $p->jumlah]]);
        return true;
    }

    /** Buat jurnal untuk transaksi yang belum terjurnal (aman dijalankan berulang). */
    public static function sinkron(): array
    {
        $hasil = ['dibuat' => 0, 'gagal' => 0];
        $catat = function (?bool $r) use (&$hasil) { if ($r === true) $hasil['dibuat']++; elseif ($r === false) $hasil['gagal']++; };
        $ada = fn (string $s) => Jurnal::where('sumber', $s)->pluck('sumber_id')->flip();
        $a = $ada('pembayaran');
        Pembayaran::where('status', 'valid')->orderBy('id')->chunkById(500, function ($rows) use ($a, $catat) {
            foreach ($rows as $p) if (!isset($a[$p->id])) $catat(self::jurnalPembayaran($p));
        });
        $a = $ada('pengeluaran');
        foreach (Pengeluaran::with('akun.coa')->where('status', 'dibayar')->get() as $p) if (!isset($a[$p->id])) $catat(self::jurnalPengeluaran($p));
        $a = $ada('penerimaan');
        foreach (PenerimaanLain::with('akun.coa')->where('status', 'valid')->get() as $p) if (!isset($a[$p->id])) $catat(self::jurnalPenerimaan($p));
        // jurnal otomatis yang sumbernya sudah dibatalkan
        foreach (['pembayaran' => [Pembayaran::class, 'valid'], 'penerimaan' => [PenerimaanLain::class, 'valid'], 'pengeluaran' => [Pengeluaran::class, 'dibayar']] as $s => [$m, $ok]) {
            $batal = Jurnal::where('sumber', $s)->where('status', 'posted')->whereNotIn('sumber_id', $m::where('status', $ok)->select('id'))->get();
            foreach ($batal as $j) self::batalkan($j, 'Transaksi sumber dibatalkan');
        }
        return $hasil;
    }

    // ---------------------------------------------------------------- laporan

    /** Jumlah debit & kredit per akun untuk jurnal posted dalam rentang tanggal. */
    public static function mutasi(?string $dari, ?string $sampai): Collection
    {
        return DB::table('jurnal_detail as d')->join('jurnal as j', 'j.id', '=', 'd.jurnal_id')->where('j.status', 'posted')
            ->when($dari, fn ($q) => $q->where('j.tanggal', '>=', $dari))->when($sampai, fn ($q) => $q->where('j.tanggal', '<=', $sampai))
            ->groupBy('d.coa_id')->select('d.coa_id', DB::raw('SUM(d.debit) AS d'), DB::raw('SUM(d.kredit) AS k'))->get()
            ->keyBy('coa_id')->map(fn ($x) => ['d' => (int) $x->d, 'k' => (int) $x->k]);
    }

    /** Saldo akun (sudah disesuaikan saldo normal kategorinya). */
    public static function saldo(Coa $c, array $m): int
    {
        return self::debitNormal($c->kategori) ? $m['d'] - $m['k'] : $m['k'] - $m['d'];
    }

    /**
     * Susun akun dalam kelompok (berdasarkan akun induk terdekat) beserta nilainya.
     * @return array<int,array{induk:?Coa,akun:array,total:int}>
     */
    public static function kelompok(Collection $coa, callable $nilai, bool $sembunyikanNol = true): array
    {
        $out = []; $induk = null; $key = 'x';
        foreach ($coa->sortBy('kode', SORT_STRING) as $c) {
            if (!$c->postable) { $induk = $c; $key = $c->kode; continue; }
            if ($induk && $induk->kode[0] !== $c->kode[0]) { $induk = null; $key = 'x' . $c->kode[0]; }
            $v = $nilai($c);
            if ($sembunyikanNol && collect((array) $v)->every(fn ($x) => (int) $x === 0)) continue;
            $out[$key] ??= ['induk' => $induk, 'akun' => [], 'total' => is_array($v) ? array_fill_keys(array_keys($v), 0) : 0];
            $out[$key]['akun'][] = ['coa' => $c, 'v' => $v];
            if (is_array($v)) foreach ($v as $i => $x) $out[$key]['total'][$i] += $x; else $out[$key]['total'] += $v;
        }
        return array_values($out);
    }

    /** Neraca per tanggal. */
    public static function neraca(string $tanggal): array
    {
        $awal = self::awalTahunBuku($tanggal)->toDateString();
        $m = self::mutasi(null, $tanggal);
        $coa = Coa::orderBy('kode')->get();
        $val = fn (Coa $c) => self::saldo($c, $m[$c->id] ?? ['d' => 0, 'k' => 0]);
        $surplusBerjalan = self::surplus(self::mutasi($awal, $tanggal), $coa);
        $surplusLalu = self::surplus(self::mutasi(null, Carbon::parse($awal)->subDay()->toDateString()), $coa);
        $aset = self::kelompok($coa->where('kategori', 'aset'), $val);
        $kew = self::kelompok($coa->where('kategori', 'kewajiban'), $val);
        $ab = self::kelompok($coa->where('kategori', 'aset_bersih'), $val);
        $tAset = array_sum(array_column($aset, 'total'));
        $tKew = array_sum(array_column($kew, 'total'));
        $tAb = array_sum(array_column($ab, 'total')) + $surplusBerjalan + $surplusLalu;
        return compact('aset', 'kew', 'ab', 'tAset', 'tKew', 'tAb', 'surplusBerjalan', 'surplusLalu', 'awal');
    }

    public static function surplus(Collection $m, Collection $coa): int
    {
        $s = 0;
        foreach ($coa as $c) {
            if (!in_array($c->kategori, ['pendapatan', 'pendapatan_lain', 'beban', 'beban_lain'], true) || !isset($m[$c->id])) continue;
            $v = $m[$c->id]['k'] - $m[$c->id]['d'];
            $s += $v; // pendapatan menambah, beban (debit) mengurangi
        }
        return $s;
    }
}
