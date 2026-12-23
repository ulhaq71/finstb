<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Beasiswa extends Model
{
    protected $table = 'beasiswa';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function penerima() { return $this->hasMany(PotonganMhs::class); }
    public function label(): string { return $this->nama . ' (' . ($this->tipe === 'persen' ? $this->nilai . '%' : rupiah($this->nilai)) . ')'; }
}
