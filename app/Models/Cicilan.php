<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cicilan extends Model
{
    protected $table = 'cicilan';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date:Y-m-d'];
    }
}
