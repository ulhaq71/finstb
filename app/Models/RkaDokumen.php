<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RkaDokumen extends Model
{
    protected $table = 'rka_dokumen';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diajukan_at' => 'datetime', 'disahkan_at' => 'datetime'];
    }

    public function items() { return $this->hasMany(RkaItem::class, 'dokumen_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pengesah() { return $this->belongsTo(User::class, 'disahkan_oleh'); }
    public static function aktif(int $tahun): ?self
    {
        return static::where('tahun', $tahun)->where('status', 'disahkan')->orderByDesc('versi')->first();
    }
}
