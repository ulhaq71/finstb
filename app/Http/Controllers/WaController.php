<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pengingat WhatsApp via tautan wa.me (tanpa API/biaya). */
class WaController extends Controller
{
    public function index(Request $r)
    {
        $today = now()->toDateString();
        $hari = max(1, min(60, (int) ($r->hari ?: setting('wa_hari_sebelum', 7))));
        $mode = in_array($r->mode, ['lewat', 'segera', 'semua'], true) ? $r->mode : 'semua';
        $limit = now()->addDays($hari)->toDateString();

        if ($r->filled('kirim')) return $this->kirim((int) $r->kirim);

        $rows = DB::table('tagihan as t')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')->join('prodi as p', 'p.id', '=', 'm.prodi_id')
            ->whereIn('t.status', ['belum', 'sebagian'])
            ->when($mode === 'semua', fn ($q) => $q->where('t.jatuh_tempo', '<=', $limit))
            ->when($mode === 'lewat', fn ($q) => $q->where('t.jatuh_tempo', '<', $today))
            ->when($mode === 'segera', fn ($q) => $q->whereBetween('t.jatuh_tempo', [$today, $limit]))
            ->when($r->filled('prodi'), fn ($q) => $q->where('m.prodi_id', (int) $r->prodi))
            ->groupBy('m.id', 'm.nim', 'm.nama', 'm.hp', 'p.kode')
            ->selectRaw('m.id, m.nim, m.nama, m.hp, p.kode AS pk, SUM(t.jumlah - t.terbayar) AS sisa, MIN(t.jatuh_tempo) AS due')
            ->orderBy('due')->orderBy('m.nim')->limit(500)->get();
        $last = AuditLog::where('aksi', 'wa_pengingat')->groupBy('detail')->selectRaw('detail, MAX(created_at) t')->pluck('t', 'detail');
        $tanpaHp = $rows->filter(fn ($x) => !wa_number($x->hp))->count();
        return view('wa.index', ['rows' => $rows, 'last' => $last, 'tanpaHp' => $tanpaHp, 'hari' => $hari, 'mode' => $mode, 'today' => $today,
            'prodi' => Prodi::orderBy('kode')->get()]);
    }

    private function kirim(int $mid)
    {
        $m = Mahasiswa::findOrFail($mid);
        $num = wa_number($m->hp);
        if (!$num) return redirect()->route('wa.index')->with('warn', 'Nomor HP belum diisi atau tidak valid.');
        $x = DB::table('tagihan')->where('mahasiswa_id', $mid)->whereIn('status', ['belum', 'sebagian'])
            ->selectRaw('COALESCE(SUM(jumlah - terbayar),0) sisa, MIN(jatuh_tempo) due')->first();
        if ((int) $x->sisa <= 0) return redirect()->route('wa.index')->with('info', 'Mahasiswa ini tidak memiliki tagihan terbuka.');
        $msg = wa_template('pengingat', ['nama' => $m->nama, 'nim' => $m->nim, 'sisa' => rupiah($x->sisa), 'jatuh_tempo' => tgl($x->due)]);
        audit('wa_pengingat', 'mid=' . $mid);
        return redirect()->away(wa_link($num, $msg));
    }

    public function kuitansi(Pembayaran $pembayaran)
    {
        $k = $pembayaran->load(['tagihan.mahasiswa', 'tagihan.jenisBiaya']);
        $num = wa_number($k->tagihan->mahasiswa->hp);
        if (!$num) return back()->with('warn', 'Nomor HP mahasiswa belum diisi atau tidak valid.');
        $msg = wa_template('kuitansi', ['nama' => $k->tagihan->mahasiswa->nama, 'nim' => $k->tagihan->mahasiswa->nim, 'biaya' => $k->tagihan->jenisBiaya->nama,
            'jumlah' => rupiah($k->jumlah), 'tanggal' => tgl($k->tanggal), 'kuitansi' => $k->no_kuitansi, 'sisa' => rupiah($k->tagihan->sisa)]);
        audit('wa_kuitansi', 'id=' . $k->id);
        return redirect()->away(wa_link($num, $msg));
    }
}
