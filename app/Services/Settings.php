<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Pengaturan aplikasi yang dapat diubah dari menu Pengaturan (disimpan di tabel settings). */
class Settings
{
    public const DEFAULTS = [
        'app_name'          => 'Finstb',
        'campus_name'       => 'STIMIK Tunas Bangsa',
        'tagline'           => 'Sistem Keuangan Kampus',
        'alamat'            => '',
        'kota_kuitansi'     => '',
        'kuitansi_orientasi' => 'portrait',
        'logo'              => '',
        'warna'             => 'emerald',
        'wa_hari_sebelum'   => '7',
        'wa_pengingat'      => "Yth. {nama} ({nim}),\nKami dari Bagian Keuangan {kampus} mengingatkan bahwa terdapat tagihan sebesar {sisa} dengan jatuh tempo {jatuh_tempo}.\nMohon segera melakukan pembayaran. Abaikan pesan ini jika sudah membayar.\nTerima kasih.",
        'wa_kuitansi'       => "Yth. {nama} ({nim}),\nPembayaran {biaya} sebesar {jumlah} telah kami terima pada {tanggal} (No. kuitansi {kuitansi}).\nSisa tagihan: {sisa}.\nTerima kasih - Keuangan {kampus}.",
        'batas_ketua'       => '5000000',
        'blokir_lewat_pagu' => '1',
        'kuitansi_prefix'   => 'KW',
        'bukti_prefix'      => 'BK',
        'target_penagihan'  => '90',
        // akuntansi: kode akun COA untuk jurnal otomatis
        'bulan_awal_buku'   => '8',
        'coa_tunai'         => '1111',
        'coa_transfer'      => '1121',
        'coa_va'            => '1123',
        'coa_qris'          => '1122',
        'coa_lainnya'       => '1111',
        'coa_kas_keluar'    => '1121',
        'coa_kas_masuk'     => '1121',
        'coa_pendapatan_default' => '4109',
    ];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache === null) {
            $db = [];
            try {
                if (Schema::hasTable('settings')) {
                    $db = Cache::rememberForever('finstb.settings', fn () => Setting::pluck('value', 'key')->all());
                }
            } catch (\Throwable) {
                $db = [];
            }
            $this->cache = array_merge(self::DEFAULTS, $db);
        }
        return $this->cache;
    }

    public function get(string $key, $default = null)
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(array $values): void
    {
        foreach ($values as $k => $v) Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        Cache::forget('finstb.settings');
        $this->cache = null;
    }
}
