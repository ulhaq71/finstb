<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jurnal extends Model
{
    protected $table = 'jurnal';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }

    public function detail() { return $this->hasMany(JurnalDetail::class)->orderByDesc('debit')->orderBy('id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function otomatis(): bool { return in_array($this->sumber, ['pembayaran', 'pengeluaran', 'penerimaan'], true); }

    /** Tautan ke transaksi sumber (jurnal otomatis). */
    public function linkSumber(): ?string
    {
        return match ($this->sumber) {
            'pembayaran' => route('pembayaran.kuitansi', $this->sumber_id),
            'pengeluaran' => route('pengeluaran.show', $this->sumber_id),
            'penerimaan' => route('penerimaan.index', ['q' => $this->ref]),
            default => null,
        };
    }
}
