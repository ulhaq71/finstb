<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\TagihanService;

class PortalController extends Controller
{
    public function index()
    {
        $m = $this->user()->mahasiswa()->with('prodi')->firstOrFail();
        $tagihan = $m->tagihan()->with('jenisBiaya')->where('status', '<>', 'batal')->orderByDesc('jatuh_tempo')->get();
        $cicilan = $tagihan->filter->terbuka->mapWithKeys(fn ($t) => [$t->id => TagihanService::cicilanRows($t)]);
        $bayar = Pembayaran::with('tagihan.jenisBiaya')->whereIn('tagihan_id', $tagihan->pluck('id'))->orderByDesc('tanggal')->get();
        $sum = ['tagihan' => $tagihan->sum('jumlah'), 'bayar' => $tagihan->sum('terbayar'), 'potongan' => $tagihan->sum('potongan')];
        $sum['sisa'] = $sum['tagihan'] - $sum['bayar'];
        $next = $tagihan->filter->terbuka->sortBy('jatuh_tempo')->first();
        return view('portal.index', compact('m', 'tagihan', 'cicilan', 'bayar', 'sum', 'next'));
    }
}
