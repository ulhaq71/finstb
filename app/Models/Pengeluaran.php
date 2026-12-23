<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'tanggal_bayar' => 'date:Y-m-d', 'verif_at' => 'datetime', 'setuju_at' => 'datetime'];
    }

    public const STATUS = ['diajukan', 'diverifikasi', 'disetujui', 'dibayar', 'ditolak', 'batal'];
    public function unit() { return $this->belongsTo(UnitKerja::class, 'unit_id'); }
    public function akun() { return $this->belongsTo(AkunAnggaran::class, 'akun_id'); }
    public function sumberDana() { return $this->belongsTo(SumberDana::class, 'sumber_dana_id'); }
    public function pengaju() { return $this->belongsTo(User::class, 'pengaju_id'); }
    public function verifikator() { return $this->belongsTo(User::class, 'verifikator_id'); }
    public function penyetuju() { return $this->belongsTo(User::class, 'penyetuju_id'); }
    public function kas() { return $this->belongsTo(Coa::class, 'kas_coa_id'); }
    public function pembayar() { return $this->belongsTo(User::class, 'pembayar_id'); }
}
