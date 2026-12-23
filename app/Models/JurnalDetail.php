<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';
    protected $guarded = ['id'];
    public $timestamps = false;

    protected function casts(): array
    {
        return ['debit' => 'integer', 'kredit' => 'integer'];
    }

    public function jurnal() { return $this->belongsTo(Jurnal::class); }
    public function coa() { return $this->belongsTo(Coa::class); }
}
