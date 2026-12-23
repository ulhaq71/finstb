<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prodi extends Model
{
    protected $table = 'prodi';
    protected $guarded = ['id'];

    public function mahasiswa() { return $this->hasMany(Mahasiswa::class); }
    public function unit() { return $this->hasOne(UnitKerja::class); }
}
