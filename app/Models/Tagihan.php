<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tagihan extends Model
{
    protected $table = 'tagihan';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date:Y-m-d'];
    }

    public function mahasiswa() { return $this->belongsTo(Mahasiswa::class); }
    public function jenisBiaya() { return $this->belongsTo(JenisBiaya::class); }
    public function pembayaran() { return $this->hasMany(Pembayaran::class); }
    public function cicilan() { return $this->hasMany(Cicilan::class)->orderBy('urutan'); }
    public function getSisaAttribute(): int { return (int) $this->jumlah - (int) $this->terbayar; }
    public function getTerbukaAttribute(): bool { return in_array($this->status, ['belum', 'sebagian'], true); }
    public function getPersenAttribute(): float { return $this->jumlah > 0 ? round($this->terbayar / $this->jumlah * 100, 1) : 100.0; }

    public static function statusDari(int $jumlah, int $terbayar): string
    {
        if ($terbayar >= $jumlah) return 'lunas';
        return $terbayar > 0 ? 'sebagian' : 'belum';
    }

    /** Batasi ke prodi pengguna (peran prodi). */
    public function scopeUntukUser($q, ?User $u)
    {
        if ($u && $u->prodiScope()) {
            $q->whereHas('mahasiswa', fn ($m) => $m->where('prodi_id', $u->prodiScope()));
        }
        return $q;
    }
}
