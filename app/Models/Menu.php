<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menus';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'aktif' => 'boolean', 'tab_baru' => 'boolean', 'sistem' => 'boolean'];
    }

    public function children() { return $this->hasMany(Menu::class, 'parent_id')->orderBy('urutan'); }
    public function parent() { return $this->belongsTo(Menu::class, 'parent_id'); }

    public function bolehUntuk(string $role): bool
    {
        if (!empty($this->roles) && !in_array($role, $this->roles, true)) return false;
        // Menu ke rute internal hanya tampil bila peran memang berhak membuka rute tersebut.
        if ($this->tipe === 'route' && $this->target) {
            $allowed = self::routeRoles($this->target);
            if ($allowed !== null && !in_array($role, $allowed, true)) return false;
        }
        if ($this->tipe === 'page' && $this->target) {
            $page = \App\Models\Page::where('slug', $this->target)->first();
            if (!$page || !$page->aktif || !$page->bolehUntuk($role)) return false;
        }
        return true;
    }

    /** Peran yang diizinkan middleware rute (null = semua pengguna login). */
    public static function routeRoles(string $name): ?array
    {
        static $cache = [];
        if (array_key_exists($name, $cache)) return $cache[$name];
        $r = \Illuminate\Support\Facades\Route::getRoutes()->getByName($name);
        $roles = null;
        foreach ($r?->gatherMiddleware() ?? [] as $m) {
            if (is_string($m) && str_starts_with($m, 'role:')) {
                $list = explode(',', substr($m, 5));
                $roles = $roles === null ? $list : array_values(array_intersect($roles, $list));
            }
        }
        return $cache[$name] = $roles;
    }

    public function href(): ?string
    {
        return match ($this->tipe) {
            'route' => \Illuminate\Support\Facades\Route::has($this->target) ? route($this->target) : null,
            'url'   => $this->target,
            'page'  => route('halaman.show', $this->target),
            default => null,
        };
    }

    /** Apakah menu ini sedang aktif (untuk penyorotan). */
    public function aktifSekarang(): bool
    {
        if ($this->tipe === 'route' && $this->target) {
            $now = (string) request()->route()?->getName();
            if ($now === $this->target || request()->routeIs($this->target . '.*')) return true;
            // halaman turunan (mis. mahasiswa.show) ikut menyalakan menu "*.index", kecuali halaman itu sendiri punya menu
            if (!str_ends_with($this->target, '.index') || array_key_exists($now, \App\Services\MenuDefaults::routeOptions())) return false;
            return request()->routeIs(\Illuminate\Support\Str::beforeLast($this->target, '.') . '.*');
        }
        if ($this->tipe === 'page') return request()->routeIs('halaman.show') && request()->route('slug') === $this->target;
        return false;
    }
}
