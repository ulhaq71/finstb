<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['admin' => 'Admin Keuangan', 'ketua' => 'Ketua', 'prodi' => 'Prodi', 'mahasiswa' => 'Mahasiswa'];

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'aktif' => 'boolean', 'must_change' => 'boolean', 'last_login' => 'datetime'];
    }

    public function prodi() { return $this->belongsTo(Prodi::class); }
    public function mahasiswa() { return $this->belongsTo(Mahasiswa::class); }

    public function hasRole(string ...$roles): bool { return in_array($this->role, $roles, true); }
    public function roleLabel(): string { return self::ROLES[$this->role] ?? $this->role; }

    /** prodi_id bila pengguna berperan prodi (data dibatasi), selain itu null. */
    public function prodiScope(): ?int { return $this->role === 'prodi' ? (int) $this->prodi_id : null; }

    /** unit kerja milik pengguna prodi; -1 jika tidak punya unit; null untuk peran lain. */
    public function unitScope(): ?int
    {
        if ($this->role !== 'prodi') return null;
        return (int) (UnitKerja::where('prodi_id', $this->prodi_id)->value('id') ?: -1);
    }

    public function inisial(): string
    {
        $p = preg_split('/\s+/', trim($this->nama));
        return mb_strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
    }
}
