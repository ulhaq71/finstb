<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\Jurnal;
use App\Services\Akuntansi;
use App\Services\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Jurnal umum, buku besar, neraca saldo, neraca, dan laba rugi (laporan aktivitas). */
class AkuntansiController extends Controller
{
    private function rentang(Request $r): array
    {
        $ok = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v);
        $sampai = $ok($r->sampai) ? $r->sampai : now()->toDateString();
        $dari = $ok($r->dari) ? $r->dari : Akuntansi::awalTahunBuku($sampai)->toDateString();
        if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
        return [$dari, $sampai];
    }

    // ------------------------------------------------------------ jurnal umum

    public function jurnal(Request $r)
    {
        [$dari, $sampai] = $this->rentang($r);
        $sumber = array_key_exists((string) $r->sumber, Akuntansi::SUMBER) ? $r->sumber : null;
        $q = Jurnal::with('detail.coa')->whereBetween('tanggal', [$dari, $sampai])
            ->when($sumber, fn ($x) => $x->where('sumber', $sumber))
            ->when($r->status === 'void', fn ($x) => $x->where('status', 'void'), fn ($x) => $x->where('status', 'posted'))
            ->when($r->filled('akun'), fn ($x) => $x->whereHas('detail', fn ($d) => $d->where('coa_id', (int) $r->akun)))
            ->when($r->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('keterangan', 'like', like_escape($r->q))->orWhere('no_jurnal', 'like', like_escape($r->q))->orWhere('ref', 'like', like_escape($r->q))))
            ->orderByDesc('tanggal')->orderByDesc('id');

        if ($f = Export::format()) {
            $rows = [];
            foreach ((clone $q)->reorder()->orderBy('tanggal')->orderBy('id')->limit(5000)->get() as $j) {
                foreach ($j->detail as $d) $rows[] = [tgl($j->tanggal), $j->no_jurnal, $d->coa->kode, $d->coa->nama, $d->keterangan ?: $j->keterangan, $j->ref, $d->debit, $d->kredit];
            }
            $td = array_sum(array_column($rows, 6)); $tk = array_sum(array_column($rows, 7));
            return Export::table($f, 'jurnal_umum_' . $dari . '_' . $sampai, 'Jurnal Umum', ['Tanggal', 'No. Jurnal', 'Kode', 'Akun', 'Keterangan', 'Ref', 'Debit', 'Kredit'], $rows,
                ['money' => [6, 7], 'subtitle' => 'Periode ' . tgl($dari) . ' s/d ' . tgl($sampai), 'footer' => ['TOTAL', '', '', '', '', '', $td, $tk], 'landscape' => true]);
        }
        $tot = DB::table('jurnal_detail')->whereIn('jurnal_id', (clone $q)->reorder()->select('jurnal.id'))
            ->select(DB::raw('COALESCE(SUM(debit),0) d'), DB::raw('COALESCE(SUM(kredit),0) k'))->first();
        $rows = $q->paginate(20)->withQueryString();
        $belum = $this->belumTerjurnal();
        return view('akuntansi.jurnal', ['rows' => $rows, 'tot' => $tot, 'dari' => $dari, 'sampai' => $sampai, 'sumber' => $sumber,
            'akunList' => Akuntansi::pilihan(), 'belum' => $belum]);
    }

    /** Jumlah transaksi yang belum punya jurnal (biasanya karena akun belum dipetakan). */
    private function belumTerjurnal(): int
    {
        $n = 0;
        foreach (['pembayaran' => ['pembayaran', 'valid'], 'pengeluaran' => ['pengeluaran', 'dibayar'], 'penerimaan' => ['penerimaan_lain', 'valid']] as $s => [$tbl, $st]) {
            $n += DB::table($tbl)->where('status', $st)->whereNotIn('id', DB::table('jurnal')->where('sumber', $s)->whereNotNull('sumber_id')->select('sumber_id'))->count();
        }
        return $n;
    }

    public function jurnalCreate()
    {
        return view('akuntansi.jurnal-form', ['akun' => Akuntansi::pilihan()]);
    }

    public function jurnalStore(Request $r)
    {
        $baris = collect($r->input('baris', []))->map(fn ($b) => [
            'coa_id' => (int) ($b['coa_id'] ?? 0), 'debit' => parse_rupiah($b['debit'] ?? 0), 'kredit' => parse_rupiah($b['kredit'] ?? 0), 'keterangan' => trim((string) ($b['keterangan'] ?? '')),
        ])->filter(fn ($b) => $b['coa_id'] || $b['debit'] || $b['kredit'])->values()->all();
        $d = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d', 'keterangan' => 'required|max:255', 'ref' => 'nullable|max:40',
            'sumber' => 'required|in:manual,saldo_awal,penyesuaian', 'baris' => 'required|array|max:60',
        ]);
        $j = Akuntansi::buat($d, $baris);
        audit('jurnal_buat', $j->no_jurnal);
        return redirect()->route('akuntansi.jurnal.show', $j)->with('ok', "Jurnal {$j->no_jurnal} tersimpan.");
    }

    public function jurnalShow(Jurnal $jurnal)
    {
        $jurnal->load('detail.coa', 'pembuat');
        return view('akuntansi.jurnal-show', ['j' => $jurnal]);
    }

    public function jurnalVoid(Request $r, Jurnal $jurnal)
    {
        if ($jurnal->otomatis()) return back()->with('err', 'Jurnal otomatis dibatalkan dari transaksinya (void pembayaran/penerimaan atau batalkan pengeluaran).');
        if ($jurnal->status !== 'posted') return back()->with('err', 'Jurnal sudah dibatalkan.');
        $d = $r->validate(['alasan' => 'required|string|min:5|max:255']);
        $jurnal->update(['status' => 'void', 'void_alasan' => $d['alasan']]);
        audit('jurnal_void', $jurnal->no_jurnal . ' ' . $d['alasan']);
        return back()->with('ok', 'Jurnal dibatalkan.');
    }

    public function sinkron()
    {
        $h = Akuntansi::sinkron();
        audit('jurnal_sinkron', json_encode($h));
        $msg = $h['dibuat'] . ' jurnal otomatis dibuat.';
        if ($h['gagal']) return back()->with('warn', $msg . ' ' . $h['gagal'] . ' transaksi belum bisa dijurnal karena akunnya belum dipetakan (cek Pengaturan → Akuntansi dan Kode Rekening → kolom Akun COA).');
        return back()->with('ok', $msg . ' Semua transaksi sudah terjurnal.');
    }

    // ------------------------------------------------------------ buku besar & neraca saldo

    public function bukuBesar(Request $r)
    {
        [$dari, $sampai] = $this->rentang($r);
        $akunList = Akuntansi::pilihan();
        $coa = $r->filled('akun') ? Coa::find((int) $r->akun) : null;
        $coa ??= Akuntansi::coaKode(setting('coa_transfer')) ?? $akunList->first();
        $rows = collect(); $awal = 0; $chart = null;
        if ($coa) {
            $dn = Akuntansi::debitNormal($coa->kategori);
            $m = Akuntansi::mutasi(null, Carbon::parse($dari)->subDay()->toDateString())[$coa->id] ?? ['d' => 0, 'k' => 0];
            $awal = Akuntansi::saldo($coa, $m);
            $rows = DB::table('jurnal_detail as d')->join('jurnal as j', 'j.id', '=', 'd.jurnal_id')
                ->where('d.coa_id', $coa->id)->where('j.status', 'posted')->whereBetween('j.tanggal', [$dari, $sampai])
                ->orderBy('j.tanggal')->orderBy('j.id')->orderBy('d.id')
                ->select('j.id', 'j.tanggal', 'j.no_jurnal', 'j.ref', 'j.keterangan', 'd.keterangan as ket', 'd.debit', 'd.kredit')->limit(5000)->get();
            $s = $awal;
            foreach ($rows as $x) { $s += $dn ? $x->debit - $x->kredit : $x->kredit - $x->debit; $x->saldo = $s; }
            if ($f = Export::format()) {
                $out = [[tgl($dari), '', 'Saldo awal', '', '', '', $awal]];
                foreach ($rows as $x) $out[] = [tgl($x->tanggal), $x->no_jurnal, $x->ket ?: $x->keterangan, $x->ref, (int) $x->debit, (int) $x->kredit, $x->saldo];
                return Export::table($f, 'buku_besar_' . $coa->kode, 'Buku Besar ' . $coa->label(), ['Tanggal', 'No. Jurnal', 'Keterangan', 'Ref', 'Debit', 'Kredit', 'Saldo'], $out,
                    ['money' => [4, 5, 6], 'subtitle' => 'Periode ' . tgl($dari) . ' s/d ' . tgl($sampai), 'footer' => ['TOTAL', '', '', '', (int) $rows->sum('debit'), (int) $rows->sum('kredit'), $rows->last()->saldo ?? $awal]]);
            }
            // saldo akhir tiap bulan untuk grafik
            $per = []; $s = $awal;
            foreach ($rows as $x) $per[substr($x->tanggal, 0, 7)] = $x->saldo;
            $labels = []; $data = []; $c = Carbon::parse($dari)->startOfMonth();
            while ($c->lte(Carbon::parse($sampai)) && count($labels) < 36) {
                $k = $c->format('Y-m'); $s = $per[$k] ?? $s;
                $labels[] = bulan_nama($c->month, true) . ' ' . $c->format('y'); $data[] = $s; $c->addMonth();
            }
            $chart = ['type' => 'line', 'labels' => $labels, 'datasets' => [['label' => 'Saldo akhir bulan', 'data' => $data, 'series' => 1, 'fill' => false]]];
        }
        return view('akuntansi.buku-besar', compact('akunList', 'coa', 'rows', 'awal', 'dari', 'sampai', 'chart'));
    }

    public function neracaSaldo(Request $r)
    {
        [$dari, $sampai] = $this->rentang($r);
        $awal = Akuntansi::mutasi(null, Carbon::parse($dari)->subDay()->toDateString());
        $mut = Akuntansi::mutasi($dari, $sampai);
        $nol = ['d' => 0, 'k' => 0];
        $rows = [];
        foreach (Coa::where('postable', true)->orderBy('kode')->get() as $c) {
            $a = $awal[$c->id] ?? $nol; $m = $mut[$c->id] ?? $nol;
            $net = ($a['d'] + $m['d']) - ($a['k'] + $m['k']);
            if (!$a['d'] && !$a['k'] && !$m['d'] && !$m['k']) continue;
            $rows[] = ['coa' => $c, 'awal' => $a['d'] - $a['k'], 'd' => $m['d'], 'k' => $m['k'], 'sd' => max($net, 0), 'sk' => max(-$net, 0)];
        }
        $tot = ['d' => array_sum(array_column($rows, 'd')), 'k' => array_sum(array_column($rows, 'k')), 'sd' => array_sum(array_column($rows, 'sd')), 'sk' => array_sum(array_column($rows, 'sk'))];
        if ($f = Export::format()) {
            $out = array_map(fn ($x) => [$x['coa']->kode, $x['coa']->nama, $x['awal'], $x['d'], $x['k'], $x['sd'], $x['sk']], $rows);
            return Export::table($f, 'neraca_saldo_' . $sampai, 'Neraca Saldo', ['Kode', 'Akun', 'Saldo awal (D-K)', 'Mutasi debit', 'Mutasi kredit', 'Saldo debit', 'Saldo kredit'], $out,
                ['money' => [2, 3, 4, 5, 6], 'subtitle' => 'Periode ' . tgl($dari) . ' s/d ' . tgl($sampai), 'footer' => ['TOTAL', '', '', $tot['d'], $tot['k'], $tot['sd'], $tot['sk']]]);
        }
        return view('akuntansi.neraca-saldo', compact('rows', 'tot', 'dari', 'sampai'));
    }

    // ------------------------------------------------------------ neraca & laba rugi

    public function neraca(Request $r)
    {
        $tgl = (is_string($r->tanggal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $r->tanggal) && strtotime($r->tanggal)) ? $r->tanggal : now()->toDateString();
        $banding = (is_string($r->banding) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $r->banding) && strtotime($r->banding)) ? $r->banding : null;
        $n = Akuntansi::neraca($tgl);
        $b = $banding ? Akuntansi::neraca($banding) : null;
        $nilaiB = [];
        if ($b) foreach (['aset', 'kew', 'ab'] as $sec) foreach ($b[$sec] as $g) foreach ($g['akun'] as $a) $nilaiB[$a['coa']->id] = $a['v'];

        if ($f = Export::format()) {
            $out = [];
            $sec = function (string $judul, array $groups) use (&$out, $nilaiB, $b) {
                $out[] = [$judul, '', ''];
                foreach ($groups as $g) {
                    if ($g['induk']) $out[] = ['  ' . $g['induk']->kode . ' ' . $g['induk']->nama, '', ''];
                    foreach ($g['akun'] as $a) $out[] = ['    ' . $a['coa']->kode . ' ' . $a['coa']->nama, $a['v'], $b ? ($nilaiB[$a['coa']->id] ?? 0) : ''];
                }
            };
            $sec('ASET', $n['aset']);
            $out[] = ['TOTAL ASET', $n['tAset'], $b['tAset'] ?? ''];
            $sec('KEWAJIBAN', $n['kew']);
            $out[] = ['Total kewajiban', $n['tKew'], $b['tKew'] ?? ''];
            $sec('ASET BERSIH', $n['ab']);
            $out[] = ['    Akumulasi surplus tahun buku sebelumnya', $n['surplusLalu'], $b['surplusLalu'] ?? ''];
            $out[] = ['    Surplus/defisit tahun berjalan', $n['surplusBerjalan'], $b['surplusBerjalan'] ?? ''];
            $out[] = ['Total aset bersih', $n['tAb'], $b['tAb'] ?? ''];
            $out[] = ['TOTAL KEWAJIBAN & ASET BERSIH', $n['tKew'] + $n['tAb'], $b ? $b['tKew'] + $b['tAb'] : ''];
            return Export::table($f, 'neraca_' . $tgl, 'Laporan Posisi Keuangan (Neraca)', ['Perkiraan', 'Per ' . tgl($tgl), $banding ? 'Per ' . tgl($banding) : ''], $out, ['money' => [1, 2], 'subtitle' => 'Per ' . tgl_panjang($tgl)]);
        }
        return view('akuntansi.neraca', compact('n', 'b', 'nilaiB', 'tgl', 'banding'));
    }

    public function labaRugi(Request $r)
    {
        [$dari, $sampai] = $this->rentang($r);
        $mode = $r->mode === 'bulanan' ? 'bulanan' : 'ringkas';
        $coa = Coa::whereIn('kategori', ['pendapatan', 'beban', 'pendapatan_lain', 'beban_lain'])->orderBy('kode')->get();
        $bulan = [];
        if ($mode === 'bulanan') {
            $c = Carbon::parse($dari)->startOfMonth();
            while ($c->lte(Carbon::parse($sampai)) && count($bulan) < 24) {
                $bulan[] = [$c->copy()->max(Carbon::parse($dari))->toDateString(), $c->copy()->endOfMonth()->min(Carbon::parse($sampai))->toDateString(), bulan_nama($c->month, true) . ' ' . $c->format('y')];
                $c->addMonth();
            }
            $mut = array_map(fn ($b) => Akuntansi::mutasi($b[0], $b[1]), $bulan);
            $val = function (Coa $c) use ($mut) {
                $v = []; foreach ($mut as $i => $m) $v[$i] = Akuntansi::saldo($c, $m[$c->id] ?? ['d' => 0, 'k' => 0]);
                $v['total'] = array_sum($v); return $v;
            };
        } else {
            $m = Akuntansi::mutasi($dari, $sampai);
            $val = fn (Coa $c) => ['total' => Akuntansi::saldo($c, $m[$c->id] ?? ['d' => 0, 'k' => 0]), 'anggaran' => (int) $c->anggaran];
        }
        $sec = [];
        foreach (Akuntansi::KATEGORI as $k => $label) {
            if (!in_array($k, ['pendapatan', 'beban', 'pendapatan_lain', 'beban_lain'], true)) continue;
            $g = Akuntansi::kelompok($coa->where('kategori', $k), $val, $mode === 'bulanan' || true);
            $t = []; foreach ($g as $x) foreach ($x['total'] as $i => $v) $t[$i] = ($t[$i] ?? 0) + $v;
            $sec[$k] = ['label' => $label, 'groups' => $g, 'total' => $t];
        }
        $get = fn ($k, $i) => $sec[$k]['total'][$i] ?? 0;
        $cols = $mode === 'bulanan' ? array_merge(array_keys($bulan), ['total']) : ['total'];
        $surplus = []; foreach ($cols as $i) $surplus[$i] = $get('pendapatan', $i) + $get('pendapatan_lain', $i) - $get('beban', $i) - $get('beban_lain', $i);

        if ($f = Export::format()) {
            $head = $mode === 'bulanan' ? array_merge(['Perkiraan'], array_column($bulan, 2), ['Total']) : ['Perkiraan', 'Realisasi', 'Anggaran/tahun', '% realisasi'];
            $out = [];
            $line = fn ($label, $v) => $mode === 'bulanan' ? array_merge([$label], array_map(fn ($i) => $v[$i] ?? 0, $cols)) : [$label, $v['total'] ?? 0, $v['anggaran'] ?? '', isset($v['anggaran']) && $v['anggaran'] ? pct($v['total'], $v['anggaran']) . '%' : ''];
            foreach ($sec as $s) {
                if (!$s['groups']) continue;
                $out[] = array_pad([mb_strtoupper($s['label'])], count($head), '');
                foreach ($s['groups'] as $g) {
                    if ($g['induk']) $out[] = array_pad(['  ' . $g['induk']->kode . ' ' . $g['induk']->nama], count($head), '');
                    foreach ($g['akun'] as $a) $out[] = $line('    ' . $a['coa']->kode . ' ' . $a['coa']->nama, $a['v']);
                }
                $out[] = $line('Jumlah ' . $s['label'], $s['total']);
            }
            $out[] = $line('SURPLUS / (DEFISIT)', $surplus);
            $money = $mode === 'bulanan' ? range(1, count($head) - 1) : [1, 2];
            return Export::table($f, 'laba_rugi_' . $dari . '_' . $sampai, 'Laporan Aktivitas (Laba Rugi)', $head, $out, ['money' => $money, 'subtitle' => 'Periode ' . tgl($dari) . ' s/d ' . tgl($sampai), 'landscape' => $mode === 'bulanan']);
        }

        $chart = null;
        if ($mode === 'bulanan' && $bulan) {
            $chart = ['type' => 'bar', 'labels' => array_column($bulan, 2), 'datasets' => [
                ['label' => 'Pendapatan', 'data' => array_map(fn ($i) => $get('pendapatan', $i) + $get('pendapatan_lain', $i), array_keys($bulan)), 'series' => 1],
                ['label' => 'Beban', 'data' => array_map(fn ($i) => $get('beban', $i) + $get('beban_lain', $i), array_keys($bulan)), 'series' => 2],
            ]];
        }
        return view('akuntansi.laba-rugi', compact('sec', 'surplus', 'dari', 'sampai', 'mode', 'bulan', 'cols', 'chart'));
    }
}
