<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    protected $table = 'unit_kerja';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function prodi() { return $this->belongsTo(Prodi::class); }
    public function label(): string { return $this->kode . ' — ' . $this->nama; }
}
