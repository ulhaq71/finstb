<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\PenerimaanLain;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\Anggaran;
use App\Services\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Penerimaan non-mahasiswa: yayasan, hibah, CSR, kerja sama, sewa, dll. */
class PenerimaanController extends Controller
{
    public function index(Request $r)
    {
        $tahun = $this->tahun($r);
        [$a, $b] = Anggaran::tahunRange($tahun);
        $q = PenerimaanLain::with(['unit', 'akun', 'sumberDana'])->whereBetween('tanggal', [$a, $b])
            ->when($r->filled('sumber'), fn ($x) => $x->where('sumber_dana_id', (int) $r->sumber));
        $total = (int) (clone $q)->where('status', 'valid')->sum('jumlah');
        $perSumber = (clone $q)->where('status', 'valid')->reorder()->groupBy('sumber_dana_id')->selectRaw('sumber_dana_id, SUM(jumlah) j')->pluck('j', 'sumber_dana_id');
        if ($f = Export::format()) {
            return Export::table($f, "penerimaan_lain_$tahun", "Penerimaan Lain $tahun", ['No. Bukti', 'Tanggal', 'Unit', 'Akun', 'Sumber', 'Uraian', 'Jumlah', 'Status'],
                $q->orderBy('tanggal')->get()->map(fn ($p) => [$p->no_bukti, tgl($p->tanggal), $p->unit->kode, $p->akun->kode, $p->sumberDana->kode, $p->uraian, $p->jumlah, $p->status])->all(),
                ['money' => [6], 'footer' => ['TOTAL VALID', '', '', '', '', '', $total, '']]);
        }
        return view('penerimaan.index', ['rows' => $q->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString(), 'total' => $total,
            'perSumber' => $perSumber, 'sumber' => SumberDana::orderBy('kode')->get(), 'tahun' => $tahun]);
    }

    public function create()
    {
        return view('penerimaan.create', [
            'units' => UnitKerja::where('aktif', true)->orderBy('kode')->get(),
            'akun' => AkunAnggaran::where('aktif', true)->where('jenis', 'pendapatan')->orderBy('kode')->get()->groupBy('kelompok'),
            'sumber' => SumberDana::where('aktif', true)->orderBy('kode')->get(),
            'kas' => \App\Services\Akuntansi::pilihan(['aset']),
        ]);
    }

    public function store(Request $r)
    {
        $r->merge(['jumlah' => parse_rupiah($r->jumlah)]);
        $d = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'unit_id' => ['required', Rule::exists('unit_kerja', 'id')->where('aktif', true)],
            'akun_id' => ['required', Rule::exists('akun_anggaran', 'id')->where('aktif', true)->where('jenis', 'pendapatan')],
            'sumber_dana_id' => ['required', Rule::exists('sumber_dana', 'id')->where('aktif', true)],
            'jumlah' => 'required|integer|min:1',
            'uraian' => 'required|max:255',
            'kas_coa_id' => ['nullable', Rule::exists('coa', 'id')->where('postable', true)->where('kategori', 'aset')],
        ]);
        $p = DB::transaction(function () use ($d) {
            $p = PenerimaanLain::create($d + ['no_bukti' => 'TMP-' . bin2hex(random_bytes(8)), 'status' => 'valid', 'dibuat_oleh' => auth()->id()]);
            $p->update(['no_bukti' => 'PL' . date('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
            return $p;
        });
        audit('penerimaan_lain', "id={$p->id} jumlah={$p->jumlah} akun={$p->akun_id}");
        return redirect()->route('penerimaan.index')->with('ok', "Penerimaan {$p->no_bukti} tercatat.");
    }

    public function void(Request $r, PenerimaanLain $penerimaan)
    {
        $d = $r->validate(['alasan' => 'required|min:5|max:255']);
        if ($penerimaan->status !== 'valid') return back()->with('err', 'Data sudah di-void.');
        $penerimaan->update(['status' => 'void', 'void_alasan' => $d['alasan']]);
        audit('penerimaan_void', "id={$penerimaan->id} alasan={$d['alasan']}");
        return back()->with('ok', 'Penerimaan di-void.');
    }
}
