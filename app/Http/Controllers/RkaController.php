<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\RkaDokumen;
use App\Models\RkaItem;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\Anggaran;
use App\Services\Export;
use App\Services\RefData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * RKAT — Rencana Kerja & Anggaran Tahunan (tahun kalender).
 * Alur: draft → diajukan (Admin) → disahkan (Ketua). Revisi = versi baru; versi lama menjadi "digantikan".
 * Prodi boleh mengusulkan item untuk unitnya sendiri selama dokumen masih draft.
 */
class RkaController extends Controller
{
    private function bisaEdit(RkaDokumen $d, int $unit): bool
    {
        if ($d->status !== 'draft') return false;
        $u = $this->user();
        return $u->hasRole('admin') || ($u->hasRole('prodi') && $unit === $u->unitScope());
    }

    public function index()
    {
        RefData::syncUnitProdi();
        $docs = RkaDokumen::with(['pembuat', 'pengesah'])->orderByDesc('tahun')->orderByDesc('versi')->get();
        $jenis = Anggaran::jenisAkun();
        $tot = [];
        foreach (RkaItem::whereIn('dokumen_id', $docs->pluck('id'))->get() as $i) {
            $tot[$i->dokumen_id][$jenis[$i->akun_id] ?? 'belanja'] = ($tot[$i->dokumen_id][$jenis[$i->akun_id] ?? 'belanja'] ?? 0) + $i->total;
        }
        return view('rka.index', compact('docs', 'tot'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['tahun' => 'required|integer|min:2000|max:2100']);
        if (RkaDokumen::where('tahun', $d['tahun'])->exists()) return back()->with('err', "RKAT tahun {$d['tahun']} sudah ada. Gunakan tombol Revisi untuk membuat versi baru.");
        $doc = RkaDokumen::create(['tahun' => $d['tahun'], 'versi' => 1, 'status' => 'draft', 'dibuat_oleh' => auth()->id()]);
        // Opsional: salin item dari RKAT disahkan tahun sebelumnya sebagai titik awal.
        if ($r->boolean('salin') && ($prev = RkaDokumen::aktif($d['tahun'] - 1))) {
            foreach ($prev->items as $it) RkaItem::create(collect($it->getAttributes())->except(['id', 'dokumen_id', 'created_at', 'updated_at'])->all() + ['dokumen_id' => $doc->id]);
        }
        audit('rka_baru', "tahun={$d['tahun']}");
        return redirect()->route('rka.show', $doc)->with('ok', "Draft RKAT {$d['tahun']} dibuat. Tambahkan item pendapatan dan belanja, atau impor dari Excel.");
    }

    public function revisi(RkaDokumen $rka)
    {
        if (RkaDokumen::where('tahun', $rka->tahun)->whereIn('status', ['draft', 'diajukan'])->exists()) return back()->with('err', 'Masih ada versi draft/diajukan pada tahun ini. Selesaikan dulu.');
        $new = DB::transaction(function () use ($rka) {
            $v = (int) RkaDokumen::where('tahun', $rka->tahun)->max('versi') + 1;
            $doc = RkaDokumen::create(['tahun' => $rka->tahun, 'versi' => $v, 'status' => 'draft', 'catatan' => "Revisi dari versi {$rka->versi}", 'dibuat_oleh' => auth()->id()]);
            foreach ($rka->items as $it) RkaItem::create(collect($it->getAttributes())->except(['id', 'dokumen_id', 'created_at', 'updated_at'])->all() + ['dokumen_id' => $doc->id]);
            return $doc;
        });
        audit('rka_revisi', "tahun={$rka->tahun} dari=v{$rka->versi}");
        return redirect()->route('rka.show', $new)->with('ok', "Versi revisi dibuat (draft) dari v{$rka->versi}. Ubah item yang diperlukan lalu ajukan kembali.");
    }

    public function destroy(RkaDokumen $rka)
    {
        if ($rka->status !== 'draft') return back()->with('err', 'Hanya draft yang dapat dihapus.');
        DB::transaction(fn () => [$rka->items()->delete(), $rka->delete()]);
        audit('rka_hapus', "tahun={$rka->tahun} v{$rka->versi}");
        return redirect()->route('rka.index')->with('ok', 'Draft dihapus.');
    }

    public function ajukan(RkaDokumen $rka)
    {
        if ($rka->status !== 'draft') return back()->with('err', 'Dokumen bukan draft.');
        if (!$rka->items()->exists()) return back()->with('err', 'Belum ada item anggaran.');
        $rka->update(['status' => 'diajukan', 'diajukan_at' => now()]);
        audit('rka_ajukan', "tahun={$rka->tahun} v{$rka->versi}");
        return back()->with('ok', 'RKAT diajukan kepada Ketua untuk disahkan.');
    }

    public function sahkan(RkaDokumen $rka)
    {
        if ($rka->status !== 'diajukan') return back()->with('err', 'Dokumen belum diajukan.');
        DB::transaction(function () use ($rka) {
            RkaDokumen::where('tahun', $rka->tahun)->where('status', 'disahkan')->update(['status' => 'digantikan']);
            $rka->update(['status' => 'disahkan', 'disahkan_oleh' => auth()->id(), 'disahkan_at' => now()]);
        });
        audit('rka_sahkan', "tahun={$rka->tahun} v{$rka->versi}");
        return back()->with('ok', "RKAT {$rka->tahun} versi {$rka->versi} disahkan dan menjadi acuan pagu.");
    }

    public function kembalikan(Request $r, RkaDokumen $rka)
    {
        $d = $r->validate(['catatan' => 'required|string|min:5|max:200']);
        if ($rka->status !== 'diajukan') return back()->with('err', 'Dokumen belum diajukan.');
        $rka->update(['status' => 'draft', 'catatan' => 'Dikembalikan Ketua: ' . $d['catatan']]);
        audit('rka_kembalikan', "tahun={$rka->tahun} v{$rka->versi}");
        return back()->with('warn', 'RKAT dikembalikan ke draft dengan catatan.');
    }

    public function show(Request $r, RkaDokumen $rka)
    {
        $us = $this->user()->unitScope();
        $items = RkaItem::with(['unit', 'akun', 'sumberDana'])->where('dokumen_id', $rka->id)
            ->when($us !== null, fn ($q) => $q->where('unit_id', $us))
            ->when($r->filled('unit') && $us === null, fn ($q) => $q->where('unit_id', (int) $r->unit))
            ->get()->sortBy(fn ($i) => $i->akun->kode . '|' . $i->unit->kode);
        $grp = $items->groupBy(fn ($i) => $i->akun->jenis);
        $tot = ['pendapatan' => ($grp['pendapatan'] ?? collect())->sum('total'), 'belanja' => ($grp['belanja'] ?? collect())->sum('total')];
        $bulan = fn ($j) => array_map(fn ($m) => ($grp[$j] ?? collect())->sum('m' . $m), range(1, 12));
        $chart = ['type' => 'bar', 'labels' => array_map(fn ($i) => bulan_nama($i), range(1, 12)), 'datasets' => [
            ['label' => 'Pendapatan', 'data' => $bulan('pendapatan'), 'series' => 1], ['label' => 'Belanja', 'data' => $bulan('belanja'), 'series' => 2]]];
        $perKelompok = ($grp['belanja'] ?? collect())->groupBy(fn ($i) => $i->akun->kelompok ?: 'Lainnya')->map->sum('total')->sortDesc();
        $units = UnitKerja::where('aktif', true)->orderBy('kode')->get();
        return view('rka.show', ['d' => $rka->load(['pembuat', 'pengesah']), 'grp' => $grp, 'tot' => $tot, 'chart' => $chart, 'perKelompok' => $perKelompok,
            'units' => $units, 'us' => $us, 'bisaTambah' => $rka->status === 'draft' && ($this->user()->hasRole('admin') || ($us && $us > 0))]);
    }

    public function itemForm(Request $r, RkaDokumen $rka)
    {
        $it = $r->filled('id') ? RkaItem::where('dokumen_id', $rka->id)->findOrFail((int) $r->id) : new RkaItem();
        $us = $this->user()->unitScope();
        if ($it->exists && !$this->bisaEdit($rka, (int) $it->unit_id)) abort(403);
        if (!$it->exists && ($rka->status !== 'draft' || !($this->user()->hasRole('admin') || ($us !== null && $us > 0)))) abort(403);
        return view('rka.item', [
            'd' => $rka, 'it' => $it,
            'units' => UnitKerja::where('aktif', true)->when($us !== null, fn ($q) => $q->where('id', $us))->orderBy('kode')->get(),
            'akun' => AkunAnggaran::where('aktif', true)->orderBy('kode')->get()->groupBy('kelompok'),
            'sumber' => SumberDana::where('aktif', true)->orderBy('kode')->get(),
        ]);
    }

    public function itemSave(Request $r, RkaDokumen $rka)
    {
        $d = $r->validate([
            'id' => 'nullable|integer',
            'unit_id' => 'required|exists:unit_kerja,id', 'akun_id' => 'required|exists:akun_anggaran,id', 'sumber_dana_id' => 'required|exists:sumber_dana,id',
            'keterangan' => 'nullable|max:255',
        ]);
        if (!$this->bisaEdit($rka, (int) $d['unit_id'])) abort(403, 'Anda tidak dapat mengubah item pada unit/dokumen ini.');
        $m = []; for ($i = 1; $i <= 12; $i++) $m['m' . $i] = parse_rupiah($r->input('m' . $i));
        if (array_sum($m) === 0 && ($tot = parse_rupiah($r->total)) > 0) {
            foreach (Anggaran::bagiRata($tot) as $i => $v) $m['m' . $i] = $v;
        }
        if (array_sum($m) <= 0) return back()->withInput()->with('err', 'Isi nominal per bulan, atau isi total tahunan untuk dibagi rata.');
        $dup = RkaItem::where(['dokumen_id' => $rka->id, 'unit_id' => $d['unit_id'], 'akun_id' => $d['akun_id'], 'sumber_dana_id' => $d['sumber_dana_id']])
            ->where('id', '<>', (int) ($d['id'] ?? 0))->exists();
        if ($dup) return back()->withInput()->with('err', 'Kombinasi unit + akun + sumber dana ini sudah ada. Ubah item yang sudah ada.');
        $data = $m + ['unit_id' => $d['unit_id'], 'akun_id' => $d['akun_id'], 'sumber_dana_id' => $d['sumber_dana_id'], 'keterangan' => $d['keterangan'] ?? null];
        if (!empty($d['id'])) {
            $it = RkaItem::where('dokumen_id', $rka->id)->findOrFail((int) $d['id']);
            if (!$this->bisaEdit($rka, (int) $it->unit_id)) abort(403);
            $it->update($data);
        } else {
            RkaItem::create($data + ['dokumen_id' => $rka->id]);
        }
        audit('rka_item_simpan', "dok={$rka->id} unit={$d['unit_id']} akun={$d['akun_id']} total=" . array_sum($m));
        return redirect()->route('rka.show', $rka)->with('ok', 'Item anggaran tersimpan.');
    }

    public function itemDelete(RkaItem $item)
    {
        $d = RkaDokumen::findOrFail($item->dokumen_id);
        if (!$this->bisaEdit($d, (int) $item->unit_id)) abort(403, 'Item tidak dapat diubah.');
        $item->delete();
        audit('rka_item_hapus', "dok={$d->id} item={$item->id}");
        return back()->with('ok', 'Item dihapus.');
    }

    /** Ekspor item RKAT (format sama dengan template impor). ?template=1 untuk template kosong. */
    public function export(Request $r, RkaDokumen $rka)
    {
        $hdr = array_merge(['Kode Unit', 'Kode Akun', 'Kode Sumber Dana'], array_map(fn ($i) => bulan_nama($i), range(1, 12)), ['Total', 'Keterangan', 'Nama Akun']);
        $us = $this->user()->unitScope();
        $rows = $r->boolean('template')
            ? [['INST', '4.2.01', 'YYS', ...array_fill(0, 12, 0), 0, 'Contoh bantuan yayasan', ''], ['INST', '5.3.02', 'MHS', ...array_fill(0, 12, 0), 0, 'Contoh belanja listrik', '']]
            : RkaItem::with(['unit', 'akun', 'sumberDana'])->where('dokumen_id', $rka->id)->when($us !== null, fn ($q) => $q->where('unit_id', $us))->get()
                ->sortBy(fn ($i) => $i->akun->kode)->map(fn ($i) => [$i->unit->kode, $i->akun->kode, $i->sumberDana->kode,
                    ...array_map(fn ($m) => (int) $i->{'m' . $m}, range(1, 12)), $i->total, $i->keterangan, $i->akun->nama])->values()->all();
        return Export::table(Export::format() ?? 'xlsx', ($r->boolean('template') ? 'template_' : '') . "rkat_{$rka->tahun}_v{$rka->versi}",
            "RKAT {$rka->tahun} v{$rka->versi}", $hdr, $rows, ['money' => range(3, 15), 'landscape' => true]);
    }

    public function import(Request $r, RkaDokumen $rka)
    {
        if ($rka->status !== 'draft') return back()->with('err', 'Impor hanya untuk dokumen draft.');
        $r->validate(['berkas' => 'required|file|max:2048|mimes:xlsx,csv,txt']);
        try {
            $rows = IOFactory::load($r->file('berkas')->getRealPath())->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable) {
            return back()->with('err', 'Berkas tidak dapat dibaca. Gunakan template Excel (.xlsx) atau CSV.');
        }
        $hi = null;
        foreach ($rows as $i => $x) if (strtolower(trim((string) ($x[0] ?? ''))) === 'kode unit') { $hi = $i; break; }
        if ($hi === null) return back()->with('err', 'Baris judul tidak ditemukan. Kolom pertama harus bernama "Kode Unit". Gunakan template.');
        $U = UnitKerja::where('aktif', true)->pluck('id', 'kode')->mapWithKeys(fn ($v, $k) => [strtoupper($k) => $v]);
        $A = AkunAnggaran::where('aktif', true)->pluck('id', 'kode')->mapWithKeys(fn ($v, $k) => [strtoupper($k) => $v]);
        $S = SumberDana::where('aktif', true)->pluck('id', 'kode')->mapWithKeys(fn ($v, $k) => [strtoupper($k) => $v]);
        $num = fn ($v) => is_numeric($v) ? max(0, (int) round((float) $v)) : parse_rupiah((string) $v);
        $ok = 0; $skip = [];
        DB::transaction(function () use ($rows, $hi, $rka, $U, $A, $S, $num, &$ok, &$skip) {
            for ($i = $hi + 1; $i < count($rows); $i++) {
                $x = $rows[$i]; $line = $i + 1;
                if (!array_filter($x, fn ($v) => $v !== null && $v !== '')) continue;
                $u = $U[strtoupper(trim((string) ($x[0] ?? '')))] ?? 0; $a = $A[strtoupper(trim((string) ($x[1] ?? '')))] ?? 0; $s = $S[strtoupper(trim((string) ($x[2] ?? '')))] ?? 0;
                if (!$u || !$a || !$s) { $skip[] = "baris $line (kode tidak dikenal)"; continue; }
                $m = []; for ($k = 1; $k <= 12; $k++) $m['m' . $k] = $num($x[2 + $k] ?? 0);
                if (array_sum($m) <= 0) { $skip[] = "baris $line (nominal kosong)"; continue; }
                RkaItem::updateOrCreate(['dokumen_id' => $rka->id, 'unit_id' => $u, 'akun_id' => $a, 'sumber_dana_id' => $s],
                    $m + ['keterangan' => mb_substr((string) ($x[16] ?? ''), 0, 255) ?: null]);
                $ok++;
            }
        });
        audit('rka_import', "dok={$rka->id} ok=$ok skip=" . count($skip));
        return back()->with($skip ? 'warn' : 'ok', "$ok baris diimpor." . ($skip ? ' Dilewati: ' . implode('; ', array_slice($skip, 0, 15)) : ''));
    }
}
