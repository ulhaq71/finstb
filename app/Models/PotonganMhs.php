<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PotonganMhs extends Model
{
    protected $table = 'potongan_mhs';
    protected $guarded = ['id'];

    public function mahasiswa() { return $this->belongsTo(Mahasiswa::class); }
    public function beasiswa() { return $this->belongsTo(Beasiswa::class); }
    public function jenisBiaya() { return $this->belongsTo(JenisBiaya::class); }
}
