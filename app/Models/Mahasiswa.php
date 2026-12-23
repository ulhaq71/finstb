<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';
    protected $guarded = ['id'];

    public const STATUS = ['aktif', 'cuti', 'lulus', 'nonaktif'];
    public function prodi() { return $this->belongsTo(Prodi::class); }
    public function tagihan() { return $this->hasMany(Tagihan::class); }
    public function potongan() { return $this->hasMany(PotonganMhs::class); }
    public function user() { return $this->hasOne(User::class); }
}
