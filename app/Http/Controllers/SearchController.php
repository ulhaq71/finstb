<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use Illuminate\Http\Request;

/** Pencarian cepat: mahasiswa, kuitansi, dan bukti pengeluaran. */
class SearchController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->q);
        $scope = $this->user()->prodiScope();
        $mhs = collect(); $kw = collect(); $bk = collect();
        if (mb_strlen($q) >= 2) {
            $like = like_escape($q);
            $mhs = Mahasiswa::with('prodi')->when($scope, fn ($x) => $x->where('prodi_id', $scope))
                ->where(fn ($w) => $w->where('nim', 'like', $like)->orWhere('nama', 'like', $like)->orWhere('hp', 'like', $like))->limit(20)->get();
            $kw = Pembayaran::with('tagihan.mahasiswa')->where('no_kuitansi', 'like', $like)
                ->when($scope, fn ($x) => $x->whereHas('tagihan.mahasiswa', fn ($m) => $m->where('prodi_id', $scope)))->limit(10)->get();
            $us = $this->user()->unitScope();
            $bk = Pengeluaran::with('unit')->where(fn ($w) => $w->where('no_bukti', 'like', $like)->orWhere('uraian', 'like', $like))
                ->when($us !== null, fn ($x) => $x->where('unit_id', $us))->limit(10)->get();
            if ($mhs->count() === 1 && $kw->isEmpty() && $bk->isEmpty()) return redirect()->route('mahasiswa.show', $mhs->first());
        }
        return view('cari', compact('q', 'mhs', 'kw', 'bk'));
    }
}
