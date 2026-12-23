<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'mulai' => 'date:Y-m-d', 'selesai' => 'date:Y-m-d'];
    }

    public function scopeBerlaku($q, string $role)
    {
        $today = now()->toDateString();
        return $q->where(fn ($w) => $w->whereNull('mulai')->orWhere('mulai', '<=', $today))
            ->where(fn ($w) => $w->whereNull('selesai')->orWhere('selesai', '>=', $today))
            ->get()->filter(fn ($p) => empty($p->roles) || in_array($role, $p->roles, true));
    }
}
