<?php

namespace App\Http\Controllers;

use App\Services\DataReset;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', ['s' => app(Settings::class)->all(), 'grupReset' => DataReset::GRUP,
            'kas' => \App\Services\Akuntansi::pilihan(['aset']), 'pend' => \App\Services\Akuntansi::pilihan(['pendapatan', 'pendapatan_lain'])]);
    }

    public function update(Request $r)
    {
        $r->merge(['batas_ketua' => parse_rupiah($r->batas_ketua)]);
        $d = $r->validate([
            'app_name' => 'required|max:40', 'campus_name' => 'required|max:120', 'tagline' => 'nullable|max:120', 'alamat' => 'nullable|max:200', 'kota_kuitansi' => 'nullable|max:60', 'kuitansi_orientasi' => 'nullable|in:portrait,landscape',
            'wa_hari_sebelum' => 'required|integer|min:1|max:60', 'wa_pengingat' => 'required|max:1000', 'wa_kuitansi' => 'required|max:1000',
            'batas_ketua' => 'required|integer|min:0', 'kuitansi_prefix' => 'required|alpha_num|max:6', 'bukti_prefix' => 'required|alpha_num|max:6',
            'target_penagihan' => 'required|integer|min:1|max:100',
            'bulan_awal_buku' => 'required|integer|min:1|max:12',
            'coa_tunai' => 'required|exists:coa,kode', 'coa_transfer' => 'required|exists:coa,kode', 'coa_va' => 'required|exists:coa,kode',
            'coa_qris' => 'required|exists:coa,kode', 'coa_lainnya' => 'required|exists:coa,kode', 'coa_kas_keluar' => 'required|exists:coa,kode',
            'coa_kas_masuk' => 'required|exists:coa,kode', 'coa_pendapatan_default' => 'required|exists:coa,kode',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:1024|dimensions:max_width=2000,max_height=2000',
        ], ['logo.mimes' => 'Logo harus berupa PNG, JPG, atau WEBP.', 'logo.max' => 'Ukuran logo maksimal 1 MB.']);
        unset($d['logo']);
        $lama = (string) setting('logo');
        if ($r->hasFile('logo') || $r->boolean('hapus_logo')) {
            if ($lama !== '' && str_starts_with($lama, 'branding/')) Storage::disk('local')->delete($lama);
            $d['logo'] = $r->hasFile('logo') ? $r->file('logo')->store('branding', 'local') : '';
        }
        $d['blokir_lewat_pagu'] = $r->boolean('blokir_lewat_pagu') ? '1' : '0';
        app(Settings::class)->set(array_map('strval', $d));
        audit('pengaturan_ubah');
        return back()->with('ok', 'Pengaturan disimpan.');
    }

    /** Hapus data simulasi/lama agar bisa diganti data riil. */
    public function kosongkan(Request $r)
    {
        $r->validate([
            'grup' => 'required|array|min:1', 'grup.*' => 'in:' . implode(',', array_keys(DataReset::GRUP)),
            'konfirmasi' => 'required|in:KOSONGKAN', 'password' => 'required|current_password',
        ], [
            'grup.required' => 'Pilih minimal satu jenis data.', 'konfirmasi.in' => 'Ketik KOSONGKAN (huruf besar) untuk konfirmasi.',
            'password.current_password' => 'Kata sandi salah.',
        ]);
        $grup = DataReset::lengkapi($r->grup);
        $n = DataReset::jalankan($grup);
        audit('data_kosongkan', implode(',', $grup) . ' ' . json_encode($n));
        return redirect()->route('pengaturan.index')->with('ok', 'Data dikosongkan: ' . implode(', ', array_map(fn ($g) => DataReset::GRUP[$g][0], $grup)) . ' (' . number_format(array_sum($n), 0, ',', '.') . ' baris).');
    }
}
