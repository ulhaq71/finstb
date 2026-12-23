<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanLain extends Model
{
    protected $table = 'penerimaan_lain';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }

    public function unit() { return $this->belongsTo(UnitKerja::class, 'unit_id'); }
    public function akun() { return $this->belongsTo(AkunAnggaran::class, 'akun_id'); }
    public function sumberDana() { return $this->belongsTo(SumberDana::class, 'sumber_dana_id'); }
    public function kas() { return $this->belongsTo(Coa::class, 'kas_coa_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}
