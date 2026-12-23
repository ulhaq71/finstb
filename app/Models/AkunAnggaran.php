<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AkunAnggaran extends Model
{
    protected $table = 'akun_anggaran';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function coa() { return $this->belongsTo(Coa::class); }
    public function label(): string { return $this->kode . ' — ' . $this->nama; }
}
