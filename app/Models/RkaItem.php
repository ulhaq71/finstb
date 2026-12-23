<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RkaItem extends Model
{
    protected $table = 'rka_item';
    protected $guarded = ['id'];

    public function unit() { return $this->belongsTo(UnitKerja::class, 'unit_id'); }
    public function akun() { return $this->belongsTo(AkunAnggaran::class, 'akun_id'); }
    public function sumberDana() { return $this->belongsTo(SumberDana::class, 'sumber_dana_id'); }
    public function getTotalAttribute(): int
    {
        $t = 0;
        for ($i = 1; $i <= 12; $i++) $t += (int) $this->{'m' . $i};
        return $t;
    }
}
