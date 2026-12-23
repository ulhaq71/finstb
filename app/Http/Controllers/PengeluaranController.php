<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\Pengeluaran;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\Anggaran;
use App\Services\Export;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Pengeluaran dengan persetujuan berjenjang:
 * diajukan → [Admin] diverifikasi → [Admin bila ≤ batas, Ketua bila > batas] disetujui → [Admin] dibayar.
 * Dicek terhadap pagu RKAT yang disahkan (unit + akun). Realisasi dihitung saat berstatus "dibayar".
 */
class PengeluaranController extends Controller
{
    private function find(Pengeluaran $p): Pengeluaran
    {
        $us = $this->user()->unitScope();
        if ($us !== null && (int) $p->unit_id !== $us) abort(404);
        return $p;
    }

    private function bisaSetujui(Pengeluaran $p): bool
    {
        $u = $this->user();
        return $u->hasRole('ketua') || ($u->hasRole('admin') && (int) $p->jumlah <= Anggaran::batasKetua());
    }

    public function index(Request $r)
    {
        $us = $this->user()->unitScope();
        $tahun = $this->tahun($r);
        [$a, $b] = Anggaran::tahunRange($tahun);
        $q = Pengeluaran::with(['unit', 'akun', 'pengaju'])->whereBetween('tanggal', [$a, $b])
            ->when($us !== null, fn ($x) => $x->where('unit_id', $us))
            ->when($us === null && $r->filled('unit'), fn ($x) => $x->where('unit_id', (int) $r->unit))
            ->when(in_array($r->status, Pengeluaran::STATUS, true), fn ($x) => $x->where('status', $r->status))
            ->when($r->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('no_bukti', 'like', like_escape($r->q))->orWhere('uraian', 'like', like_escape($r->q))->orWhere('penerima', 'like', like_escape($r->q))));
        $count = (clone $q)->reorder()->groupBy('status')->selectRaw('status, COUNT(*) n, SUM(jumlah) j')->get()->keyBy('status');
        if ($f = Export::format()) {
            return Export::table($f, "pengeluaran_$tahun", "Pengeluaran $tahun", ['No. Bukti', 'Tanggal', 'Unit', 'Akun', 'Uraian', 'Penerima', 'Jumlah', 'Status', 'Tgl Bayar'],
                $q->orderBy('tanggal')->limit(20000)->get()->map(fn ($p) => [$p->no_bukti, tgl($p->tanggal), $p->unit->kode, $p->akun->kode, $p->uraian, $p->penerima, $p->jumlah, $p->status, tgl($p->tanggal_bayar)])->all(),
                ['money' => [6]]);
        }
        $rows = $q->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString();
        return view('pengeluaran.index', ['rows' => $rows, 'count' => $count, 'tahun' => $tahun, 'units' => UnitKerja::orderBy('kode')->get(), 'us' => $us]);
    }

    public function create()
    {
        $u = $this->user();
        if (!$u->hasRole('admin', 'prodi')) abort(403);
        $us = $u->unitScope();
        if ($us !== null && $us <= 0) return redirect()->route('pengeluaran.index')->with('err', 'Prodi Anda belum memiliki unit kerja.');
        return view('pengeluaran.create', [
            'units' => UnitKerja::where('aktif', true)->when($us !== null, fn ($q) => $q->where('id', $us))->orderBy('kode')->get(),
            'akun' => AkunAnggaran::where('aktif', true)->where('jenis', 'belanja')->orderBy('kode')->get()->groupBy('kelompok'),
            'sumber' => SumberDana::where('aktif', true)->orderBy('kode')->get(),
            'batas' => Anggaran::batasKetua(),
        ]);
    }

    public function store(Request $r)
    {
        $u = $this->user();
        if (!$u->hasRole('admin', 'prodi')) abort(403);
        $r->merge(['jumlah' => parse_rupiah($r->jumlah)]);
        $d = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:' . now()->addDays(31)->toDateString(),
            'unit_id' => ['required', Rule::exists('unit_kerja', 'id')->where('aktif', true)],
            'akun_id' => ['required', Rule::exists('akun_anggaran', 'id')->where('aktif', true)->where('jenis', 'belanja')],
            'sumber_dana_id' => ['required', Rule::exists('sumber_dana', 'id')->where('aktif', true)],
            'jumlah' => 'required|integer|min:1',
            'uraian' => 'required|max:255',
            'penerima' => 'nullable|max:150',
            'lampiran' => 'nullable|file|max:3072|mimes:pdf,jpg,jpeg,png',
        ]);
        $us = $u->unitScope();
        if ($us !== null && (int) $d['unit_id'] !== $us) return back()->withInput()->with('err', 'Anda hanya dapat mengajukan untuk unit Anda sendiri.');
        if ($e = Anggaran::cekPagu((int) $d['unit_id'], (int) $d['akun_id'], (int) $d['jumlah'], $d['tanggal'])) return back()->withInput()->with('err', $e);
        [$file, $nama] = $this->simpanLampiran($r->file('lampiran'));
        $p = DB::transaction(function () use ($d, $file, $nama) {
            $p = Pengeluaran::create(collect($d)->except('lampiran')->all() + ['no_bukti' => 'TMP-' . bin2hex(random_bytes(8)), 'status' => 'diajukan',
                'pengaju_id' => auth()->id(), 'lampiran' => $file, 'lampiran_nama' => $nama]);
            $p->update(['no_bukti' => setting('bukti_prefix', 'BK') . date('ym') . '-' . str_pad((string) $p->id, 6, '0', STR_PAD_LEFT)]);
            return $p;
        });
        audit('belanja_ajukan', "id={$p->id} jumlah={$p->jumlah} unit={$p->unit_id} akun={$p->akun_id}");
        $batas = Anggaran::batasKetua();
        return redirect()->route('pengeluaran.show', $p)->with('ok', 'Pengajuan dicatat. ' . ($p->jumlah > $batas ? 'Karena melebihi ' . rupiah($batas) . ', persetujuan akhir oleh Ketua.' : 'Menunggu verifikasi Admin Keuangan.'));
    }

    private function simpanLampiran(?UploadedFile $f): array
    {
        if (!$f) return [null, null];
        $name = bin2hex(random_bytes(16)) . '.' . strtolower($f->extension() === 'jpeg' ? 'jpg' : $f->extension());
        $f->storeAs('lampiran', $name, 'local');
        return [$name, mb_substr(preg_replace('/[^A-Za-z0-9._ -]/', '_', $f->getClientOriginalName()), 0, 120)];
    }

    public function show(Pengeluaran $pengeluaran)
    {
        $p = $this->find($pengeluaran)->load(['unit', 'akun', 'sumberDana', 'pengaju', 'verifikator', 'penyetuju', 'pembayar']);
        $thn = (int) $p->tanggal->format('Y');
        $pagu = Anggaran::paguUnitAkun($thn, (int) $p->unit_id, (int) $p->akun_id);
        $terpakai = Anggaran::paguTerpakai($thn, (int) $p->unit_id, (int) $p->akun_id);
        return view('pengeluaran.show', ['p' => $p, 'pagu' => $pagu, 'terpakai' => $terpakai, 'batas' => Anggaran::batasKetua(), 'bisaSetujui' => $this->bisaSetujui($p)]);
    }

    public function transisi(Request $r, Pengeluaran $pengeluaran, string $aksi)
    {
        $p = $this->find($pengeluaran);
        $u = $this->user(); $admin = $u->hasRole('admin');
        $fail = fn ($m = 'Aksi tidak tersedia.') => back()->with('err', $m);
        switch ($aksi) {
            case 'verifikasi':
                if (!$admin || $p->status !== 'diajukan') return $fail();
                if ($e = Anggaran::cekPagu((int) $p->unit_id, (int) $p->akun_id, (int) $p->jumlah, $p->tanggal->toDateString(), $p->id)) return $fail($e);
                $p->update(['status' => 'diverifikasi', 'verifikator_id' => $u->id, 'verif_at' => now()]);
                $msg = 'Pengeluaran diverifikasi. ' . ($p->jumlah > Anggaran::batasKetua() ? 'Menunggu persetujuan Ketua.' : 'Menunggu persetujuan Admin Keuangan.');
                break;
            case 'setujui':
                if ($p->status !== 'diverifikasi' || !$this->bisaSetujui($p)) return $fail('Anda tidak berwenang menyetujui pengeluaran ini (di atas ' . rupiah(Anggaran::batasKetua()) . ' harus Ketua).');
                if ($e = Anggaran::cekPagu((int) $p->unit_id, (int) $p->akun_id, (int) $p->jumlah, $p->tanggal->toDateString(), $p->id)) return $fail($e);
                $p->update(['status' => 'disetujui', 'penyetuju_id' => $u->id, 'setuju_at' => now()]);
                $msg = 'Pengeluaran disetujui. Admin Keuangan dapat mencatat pembayaran.';
                break;
            case 'tolak':
                $boleh = ($p->status === 'diajukan' && $admin) || ($p->status === 'diverifikasi' && $this->bisaSetujui($p));
                if (!$boleh) return $fail();
                $al = trim((string) $r->alasan);
                if (mb_strlen($al) < 5) return $fail('Alasan penolakan wajib diisi (min. 5 karakter).');
                $p->update(['status' => 'ditolak', 'alasan_tolak' => mb_substr($al, 0, 255)]);
                $msg = 'Pengajuan ditolak.';
                break;
            case 'bayar':
                if (!$admin || $p->status !== 'disetujui') return $fail();
                $tb = (string) $r->tanggal_bayar;
                if (!strtotime($tb) || $tb > now()->toDateString()) return $fail('Tanggal pembayaran tidak valid.');
                $kas = $r->filled('kas_coa_id') ? \App\Models\Coa::where('postable', true)->where('kategori', 'aset')->find((int) $r->kas_coa_id) : null;
                $p->update(['status' => 'dibayar', 'pembayar_id' => $u->id, 'tanggal_bayar' => $tb, 'kas_coa_id' => $kas?->id]);
                $msg = 'Pembayaran dicatat sebagai realisasi belanja.';
                break;
            case 'batal':
                if (!in_array($p->status, ['diajukan', 'diverifikasi'], true) || !($admin || (int) $p->pengaju_id === $u->id)) return $fail();
                $p->update(['status' => 'batal']);
                $msg = 'Pengajuan dibatalkan.';
                break;
            case 'lampiran':
                if (!($admin || (int) $p->pengaju_id === $u->id) || in_array($p->status, ['dibayar', 'ditolak', 'batal'], true)) return $fail();
                $r->validate(['lampiran' => 'required|file|max:3072|mimes:pdf,jpg,jpeg,png']);
                if ($p->lampiran) Storage::disk('local')->delete('lampiran/' . $p->lampiran);
                [$file, $nama] = $this->simpanLampiran($r->file('lampiran'));
                $p->update(['lampiran' => $file, 'lampiran_nama' => $nama]);
                $msg = 'Lampiran tersimpan.';
                break;
            default:
                abort(404);
        }
        audit('belanja_' . $aksi, "id={$p->id} jumlah={$p->jumlah}" . ($aksi === 'setujui' && (int) $p->pengaju_id === $u->id ? ' PENGAJU=PENYETUJU' : ''));
        return back()->with($aksi === 'tolak' ? 'warn' : 'ok', $msg);
    }

    public function lampiran(Pengeluaran $pengeluaran)
    {
        $p = $this->find($pengeluaran);
        if (!$p->lampiran || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $p->lampiran) || !Storage::disk('local')->exists('lampiran/' . $p->lampiran)) abort(404);
        return Storage::disk('local')->download('lampiran/' . $p->lampiran, $p->lampiran_nama ?: $p->lampiran);
    }
}
