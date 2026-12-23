<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function user() { return auth()->user(); }

    /** Halaman yang terlihat oleh pengguna prodi harus milik prodinya. */
    protected function cekProdi(?int $prodiId): void
    {
        $s = $this->user()->prodiScope();
        if ($s && $s !== (int) $prodiId) abort(404);
    }

    protected function tahun(Request $r): int
    {
        $t = (int) $r->query('tahun');
        return ($t >= 2000 && $t <= 2100) ? $t : (int) now()->year;
    }
}
