<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisBiaya extends Model
{
    protected $table = 'jenis_biaya';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function tagihan() { return $this->hasMany(Tagihan::class); }
    public function akun() { return $this->belongsTo(AkunAnggaran::class, 'akun_id'); }
}
