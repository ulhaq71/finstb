<?php

namespace App\Http\Controllers;

use App\Models\AkunAnggaran;
use App\Models\RkaDokumen;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\Anggaran;
use App\Services\Export;
use Illuminate\Http\Request;

/** Laporan anggaran: target (RKAT disahkan) vs realisasi. */
class AnggaranController extends Controller
{
    private function data(Request $r): array
    {
        $us = $this->user()->unitScope();
        $tahun = $this->tahun($r);
        $fu = $us ?? ((int) $r->unit ?: null);
        $doc = RkaDokumen::aktif($tahun); $note = '';
        if (!$doc) {
            $doc = RkaDokumen::where('tahun', $tahun)->orderByDesc('versi')->first();
            $note = $doc ? "RKAT $tahun v{$doc->versi} berstatus {$doc->status} (belum disahkan). Angka target bersifat sementara." : "Belum ada RKAT untuk tahun $tahun.";
        }
        $akun = AkunAnggaran::orderBy('kode')->get()->keyBy('id');
        $f = fn (array $rows, string $j) => array_values(array_filter($rows, fn ($x) => ($akun[$x['akun']]->jenis ?? '') === $j && ($fu === null || $x['unit'] === $fu)));
        $rencana = Anggaran::rencanaRows($doc?->id);
        $filt = fn ($rows) => array_values(array_filter($rows, fn ($x) => $fu === null || $x['unit'] === $fu));
        return [
            'tahun' => $tahun, 'fu' => $fu, 'us' => $us, 'doc' => $doc, 'note' => $note, 'akun' => $akun,
            'planP' => $f($rencana, 'pendapatan'), 'planB' => $f($rencana, 'belanja'),
            'realP' => $filt(Anggaran::realisasiPendapatan($tahun)), 'realB' => $filt(Anggaran::realisasiBelanja($tahun)), 'kom' => $filt(Anggaran::komitmenBelanja($tahun)),
            'units' => UnitKerja::orderBy('kode')->get(),
        ];
    }

    /** Per akun (default). */
    public function index(Request $r)
    {
        $D = $this->data($r);
        $rows = [];
        foreach (['pendapatan' => [$D['planP'], $D['realP']], 'belanja' => [$D['planB'], $D['realB']]] as $j => [$plan, $real]) {
            $p = Anggaran::sumBy($plan, ['akun']); $a = Anggaran::sumBy($real, ['akun']); $k = $j === 'belanja' ? Anggaran::sumBy($D['kom'], ['akun']) : [];
            foreach ($D['akun'] as $id => $ak) {
                if ($ak->jenis !== $j) continue;
                $x = ['kode' => $ak->kode, 'nama' => $ak->nama, 'kelompok' => $ak->kelompok, 'rencana' => $p[$id] ?? 0, 'realisasi' => $a[$id] ?? 0, 'komitmen' => $k[$id] ?? 0];
                if ($x['rencana'] || $x['realisasi'] || $x['komitmen']) $rows[$j][] = $x;
            }
            if (isset($a[0]) && $j === 'pendapatan') $rows[$j][] = ['kode' => '—', 'nama' => 'Pembayaran mahasiswa (jenis biaya belum dipetakan ke akun)', 'kelompok' => '', 'rencana' => 0, 'realisasi' => $a[0], 'komitmen' => 0];
        }
        if ($f = Export::format()) {
            $out = [];
            foreach (['pendapatan', 'belanja'] as $j) foreach ($rows[$j] ?? [] as $x)
                $out[] = [ucfirst($j), $x['kode'], $x['nama'], $x['rencana'], $x['realisasi'], $x['komitmen'], $x['rencana'] - $x['realisasi'] - $x['komitmen'], pct($x['realisasi'], $x['rencana']) . '%'];
            return Export::table($f, "realisasi_anggaran_{$D['tahun']}", "Realisasi Anggaran {$D['tahun']} per Akun", ['Jenis', 'Kode', 'Akun', 'Rencana', 'Realisasi', 'Komitmen', 'Sisa', '%'], $out, ['money' => [3, 4, 5, 6]]);
        }
        return view('anggaran.index', $D + ['rows' => $rows, 'tab' => 'index']);
    }

    public function unit(Request $r)
    {
        $D = $this->data($r);
        $rows = [];
        foreach ($D['units'] as $u) {
            $id = $u->id;
            if ($D['fu'] !== null && $id !== $D['fu']) continue;
            $x = ['kode' => $u->kode, 'nama' => $u->nama,
                'rp' => array_sum(Anggaran::sumBy($D['planP'], ['unit'], $id)), 'ap' => array_sum(Anggaran::sumBy($D['realP'], ['unit'], $id)),
                'rb' => array_sum(Anggaran::sumBy($D['planB'], ['unit'], $id)), 'ab' => array_sum(Anggaran::sumBy($D['realB'], ['unit'], $id)),
                'km' => array_sum(Anggaran::sumBy($D['kom'], ['unit'], $id))];
            if ($x['rp'] || $x['ap'] || $x['rb'] || $x['ab'] || $x['km']) $rows[] = $x;
        }
        if ($f = Export::format()) {
            return Export::table($f, "anggaran_unit_{$D['tahun']}", "Anggaran per Unit {$D['tahun']}", ['Kode', 'Unit', 'Rencana Pendapatan', 'Realisasi Pendapatan', 'Pagu Belanja', 'Realisasi Belanja', 'Komitmen', 'Sisa Pagu'],
                array_map(fn ($x) => [$x['kode'], $x['nama'], $x['rp'], $x['ap'], $x['rb'], $x['ab'], $x['km'], $x['rb'] - $x['ab'] - $x['km']], $rows), ['money' => [2, 3, 4, 5, 6, 7]]);
        }
        $chart = ['type' => 'bar', 'horizontal' => true, 'labels' => array_column($rows, 'kode'), 'datasets' => [
            ['label' => 'Pagu belanja', 'data' => array_column($rows, 'rb'), 'series' => 1], ['label' => 'Realisasi belanja', 'data' => array_column($rows, 'ab'), 'series' => 2]]];
        return view('anggaran.unit', $D + ['rows' => $rows, 'chart' => $chart, 'tab' => 'unit']);
    }

    public function bulanan(Request $r)
    {
        $D = $this->data($r);
        $m = fn ($rows) => array_map(fn ($i) => Anggaran::sumBy($rows, ['bln'])[$i] ?? 0, range(1, 12));
        $s = ['rp' => $m($D['planP']), 'ap' => $m($D['realP']), 'rb' => $m($D['planB']), 'ab' => $m($D['realB'])];
        $cum = function (array $a) { $t = 0; return array_map(function ($v) use (&$t) { return $t += $v; }, $a); };
        if ($f = Export::format()) {
            return Export::table($f, "anggaran_bulanan_{$D['tahun']}", "Anggaran Bulanan {$D['tahun']}", ['Bulan', 'Rencana Pendapatan', 'Realisasi Pendapatan', 'Rencana Belanja', 'Realisasi Belanja', 'Arus Kas Bersih'],
                array_map(fn ($i) => [bulan_nama($i + 1, true), $s['rp'][$i], $s['ap'][$i], $s['rb'][$i], $s['ab'][$i], $s['ap'][$i] - $s['ab'][$i]], range(0, 11)), ['money' => [1, 2, 3, 4, 5]]);
        }
        $labels = array_map(fn ($i) => bulan_nama($i), range(1, 12));
        $chartP = ['type' => 'line', 'labels' => $labels, 'datasets' => [
            ['label' => 'Rencana kumulatif', 'data' => $cum($s['rp']), 'series' => 1, 'dashed' => true, 'fill' => false],
            ['label' => 'Realisasi kumulatif', 'data' => $cum($s['ap']), 'series' => 3, 'fill' => false]]];
        $chartB = ['type' => 'line', 'labels' => $labels, 'datasets' => [
            ['label' => 'Pagu kumulatif', 'data' => $cum($s['rb']), 'series' => 1, 'dashed' => true, 'fill' => false],
            ['label' => 'Realisasi kumulatif', 'data' => $cum($s['ab']), 'series' => 2, 'fill' => false]]];
        $chartArus = ['type' => 'bar', 'labels' => $labels, 'datasets' => [
            ['label' => 'Pendapatan', 'data' => $s['ap'], 'series' => 1], ['label' => 'Belanja', 'data' => $s['ab'], 'series' => 2]]];
        return view('anggaran.bulanan', $D + compact('s', 'chartP', 'chartB', 'chartArus') + ['tab' => 'bulanan']);
    }

    public function sumber(Request $r)
    {
        $D = $this->data($r);
        $rows = [];
        foreach (SumberDana::orderBy('kode')->get() as $sd) {
            $id = $sd->id;
            $x = ['kode' => $sd->kode, 'nama' => $sd->nama,
                'rp' => array_sum(Anggaran::sumBy(array_filter($D['planP'], fn ($v) => $v['sd'] === $id), ['sd'])),
                'ap' => array_sum(Anggaran::sumBy(array_filter($D['realP'], fn ($v) => $v['sd'] === $id), ['sd'])),
                'rb' => array_sum(Anggaran::sumBy(array_filter($D['planB'], fn ($v) => $v['sd'] === $id), ['sd'])),
                'ab' => array_sum(Anggaran::sumBy(array_filter($D['realB'], fn ($v) => $v['sd'] === $id), ['sd']))];
            if ($x['rp'] || $x['ap'] || $x['rb'] || $x['ab']) $rows[] = $x;
        }
        if ($f = Export::format()) {
            return Export::table($f, "anggaran_sumber_{$D['tahun']}", "Anggaran per Sumber Dana {$D['tahun']}", ['Kode', 'Sumber Dana', 'Rencana Pendapatan', 'Realisasi Pendapatan', 'Rencana Belanja', 'Realisasi Belanja', 'Saldo'],
                array_map(fn ($x) => [$x['kode'], $x['nama'], $x['rp'], $x['ap'], $x['rb'], $x['ab'], $x['ap'] - $x['ab']], $rows), ['money' => [2, 3, 4, 5, 6]]);
        }
        $chart = ['type' => 'bar', 'labels' => array_column($rows, 'kode'), 'datasets' => [
            ['label' => 'Realisasi pendapatan', 'data' => array_column($rows, 'ap'), 'series' => 1], ['label' => 'Realisasi belanja', 'data' => array_column($rows, 'ab'), 'series' => 2]]];
        return view('anggaran.sumber', $D + ['rows' => $rows, 'chart' => $chart, 'tab' => 'sumber']);
    }
}
