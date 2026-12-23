<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bagan akun (Chart of Accounts). */
class Coa extends Model
{
    protected $table = 'coa';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['postable' => 'boolean', 'aktif' => 'boolean', 'anggaran' => 'integer'];
    }

    public function label(): string { return $this->kode . ' — ' . $this->nama; }
    public function detail() { return $this->hasMany(JurnalDetail::class); }
}
