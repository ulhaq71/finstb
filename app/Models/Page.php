<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'aktif' => 'boolean'];
    }

    public function bolehUntuk(string $role): bool
    {
        return empty($this->roles) || in_array($role, $this->roles, true);
    }
}
