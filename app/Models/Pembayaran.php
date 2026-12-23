<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'void_at' => 'datetime'];
    }

    public const METODE = ['Tunai', 'Transfer Bank', 'Virtual Account', 'QRIS', 'Lainnya'];
    public function tagihan() { return $this->belongsTo(Tagihan::class); }
    public function petugas() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}
