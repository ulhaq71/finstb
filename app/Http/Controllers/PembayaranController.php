<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\Export;
use App\Services\TagihanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function index(Request $r)
    {
        $scope = $this->user()->prodiScope();
        $st = $r->input('status', 'valid');
        $q = Pembayaran::query()->with(['tagihan.mahasiswa', 'tagihan.jenisBiaya'])
            ->join('tagihan as t', 't.id', '=', 'pembayaran.tagihan_id')->join('mahasiswa as m', 'm.id', '=', 't.mahasiswa_id')->select('pembayaran.*')
            ->when($scope, fn ($x) => $x->where('m.prodi_id', $scope))
            ->when($r->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('m.nim', 'like', like_escape($r->q))->orWhere('m.nama', 'like', like_escape($r->q))->orWhere('pembayaran.no_kuitansi', 'like', like_escape($r->q))))
            ->when($r->filled('dari'), fn ($x) => $x->where('pembayaran.tanggal', '>=', $r->dari))
            ->when($r->filled('sampai'), fn ($x) => $x->where('pembayaran.tanggal', '<=', $r->sampai))
            ->when(in_array($r->metode, Pembayaran::METODE, true), fn ($x) => $x->where('pembayaran.metode', $r->metode))
            ->when(in_array($st, ['valid', 'void'], true), fn ($x) => $x->where('pembayaran.status', $st));
        $sum = (int) (clone $q)->where('pembayaran.status', 'valid')->sum('pembayaran.jumlah');
        $perMetode = (clone $q)->where('pembayaran.status', 'valid')->reorder()->groupBy('pembayaran.metode')
            ->select(DB::raw('pembayaran.metode, SUM(pembayaran.jumlah) j, COUNT(*) n'))->toBase()->get();

        if ($f = Export::format()) {
            $rows = $q->orderBy('pembayaran.tanggal')->orderBy('pembayaran.id')->limit(20000)->get()->map(fn ($y) => [$y->no_kuitansi, tgl($y->tanggal),
                $y->tagihan->mahasiswa->nim, $y->tagihan->mahasiswa->nama, $y->tagihan->jenisBiaya->nama, $y->tagihan->periode, $y->metode, $y->jumlah, $y->status])->all();
            return Export::table($f, 'pembayaran_' . date('Ymd'), 'Daftar Pembayaran',
                ['No. Kuitansi', 'Tanggal', 'NIM', 'Nama', 'Biaya', 'Periode', 'Metode', 'Jumlah', 'Status'], $rows,
                ['money' => [7], 'footer' => ['TOTAL VALID', '', '', '', '', '', '', $sum, '']]);
        }
        $rows = $q->orderByDesc('pembayaran.tanggal')->orderByDesc('pembayaran.id')->paginate(20)->withQueryString();
        return view('pembayaran.index', compact('rows', 'sum', 'perMetode', 'st'));
    }

    public function create(Request $r)
    {
        $t = null; $mhs = collect(); $m = null; $open = collect();
        if ($r->filled('tagihan')) {
            $t = Tagihan::with(['mahasiswa.prodi', 'jenisBiaya'])->findOrFail((int) $r->tagihan);
            $cic = TagihanService::cicilanRows($t);
            $next = collect($cic)->firstWhere(fn ($c) => $c->sisa > 0);
            return view('pembayaran.create', compact('t', 'next'));
        }
        if ($r->filled('q')) {
            $mhs = Mahasiswa::with('prodi')->where('nim', $r->q)->orWhere('nama', 'like', like_escape($r->q))->orWhere('nim', 'like', like_escape($r->q))->limit(15)->get();
            if ($mhs->count() === 1) $m = $mhs->first();
        }
        if ($r->filled('mahasiswa')) $m = Mahasiswa::with('prodi')->find((int) $r->mahasiswa);
        if ($m) $open = $m->tagihan()->with('jenisBiaya')->whereIn('status', ['belum', 'sebagian'])->orderBy('jatuh_tempo')->get();
        return view('pembayaran.cari', compact('mhs', 'm', 'open'));
    }

    public function store(Request $r)
    {
        $r->merge(['jumlah' => parse_rupiah($r->jumlah)]);
        $d = $r->validate([
            'tagihan_id' => 'required|integer',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'metode' => ['required', Rule::in(Pembayaran::METODE)],
            'catatan' => 'nullable|max:255',
        ], ['tanggal.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.']);
        $res = DB::transaction(function () use ($d) {
            $t = Tagihan::lockForUpdate()->find($d['tagihan_id']);
            if (!$t) return 'Tagihan tidak ditemukan.';
            if (!$t->terbuka) return "Tagihan ini tidak dapat dibayar (status: {$t->status}).";
            if ($d['jumlah'] > $t->sisa) return 'Jumlah melebihi sisa tagihan (' . rupiah($t->sisa) . ').';
            $p = Pembayaran::create(['no_kuitansi' => 'TMP-' . bin2hex(random_bytes(8)), 'tagihan_id' => $t->id, 'jumlah' => $d['jumlah'],
                'tanggal' => $d['tanggal'], 'metode' => $d['metode'], 'catatan' => $d['catatan'] ?? null, 'status' => 'valid', 'dibuat_oleh' => auth()->id()]);
            $p->update(['no_kuitansi' => setting('kuitansi_prefix', 'KW') . date('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
            $baru = (int) $t->terbayar + $d['jumlah'];
            $t->update(['terbayar' => $baru, 'status' => Tagihan::statusDari((int) $t->jumlah, $baru)]);
            TagihanService::syncJatuhTempo($t);
            return $p;
        });
        if (is_string($res)) return back()->withInput()->with('err', $res);
        audit('bayar', "tagihan={$d['tagihan_id']} jumlah={$d['jumlah']} kuitansi={$res->no_kuitansi}");
        return redirect()->route('pembayaran.kuitansi', $res)->with('ok', 'Pembayaran tercatat.');
    }

    public function kuitansi(Pembayaran $pembayaran)
    {
        $u = $this->user();
        $k = $pembayaran->load(['tagihan.mahasiswa.prodi', 'tagihan.jenisBiaya', 'petugas']);
        if ($u->role === 'mahasiswa' && (int) $k->tagihan->mahasiswa_id !== (int) $u->mahasiswa_id) abort(404);
        $this->cekProdi($k->tagihan->mahasiswa->prodi_id);
        return view('pembayaran.kuitansi', ['k' => $k]);
    }

    /** Kuitansi siap cetak 14 x 21,7 cm, portrait atau landscape (HTML untuk printer, atau PDF dengan ?pdf=1). */
    public function cetak(Request $r, Pembayaran $pembayaran)
    {
        $u = $this->user();
        $k = $pembayaran->load(['tagihan.mahasiswa.prodi', 'tagihan.jenisBiaya', 'petugas']);
        if ($u->role === 'mahasiswa' && (int) $k->tagihan->mahasiswa_id !== (int) $u->mahasiswa_id) abort(404);
        $this->cekProdi($k->tagihan->mahasiswa->prodi_id);
        $o = in_array($r->query('o'), ['portrait', 'landscape'], true) ? $r->query('o') : (setting('kuitansi_orientasi') === 'landscape' ? 'landscape' : 'portrait');
        if ($r->boolean('pdf')) {
            // 14 cm x 21,7 cm = 396,9 x 615,1 pt
            $kertas = $o === 'portrait' ? [0, 0, 396.85, 615.12] : [0, 0, 615.12, 396.85];
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pembayaran.cetak', ['k' => $k, 'pdf' => true, 'o' => $o, 'logo' => logo_data_uri()])
                ->setPaper($kertas)->download('kuitansi_' . $k->no_kuitansi . '.pdf');
        }
        return view('pembayaran.cetak', ['k' => $k, 'pdf' => false, 'o' => $o, 'logo' => logo_url()]);
    }

    public function void(Request $r, Pembayaran $pembayaran)
    {
        $d = $r->validate(['alasan' => 'required|string|min:5|max:255'], [], ['alasan' => 'alasan void']);
        $err = DB::transaction(function () use ($pembayaran, $d) {
            $p = Pembayaran::lockForUpdate()->find($pembayaran->id);
            if ($p->status !== 'valid') return 'Pembayaran sudah di-void.';
            $t = Tagihan::lockForUpdate()->find($p->tagihan_id);
            $baru = max(0, (int) $t->terbayar - (int) $p->jumlah);
            $p->update(['status' => 'void', 'void_alasan' => $d['alasan'], 'void_oleh' => auth()->id(), 'void_at' => now()]);
            $t->update(['terbayar' => $baru, 'status' => $t->status === 'batal' ? 'batal' : Tagihan::statusDari((int) $t->jumlah, $baru)]);
            TagihanService::syncJatuhTempo($t);
            return null;
        });
        if ($err) return back()->with('err', $err);
        audit('bayar_void', "id={$pembayaran->id} alasan={$d['alasan']}");
        return back()->with('ok', 'Pembayaran di-void dan saldo tagihan dikembalikan.');
    }
}
