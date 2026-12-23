<x-app title="Laba Rugi">
  @include('akuntansi._nav', ['aktif' => 'labarugi'])
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    @include('akuntansi._periode')
    <div><label class="label">Tampilan</label><select name="mode" class="input"><option value="ringkas">Ringkas + anggaran</option><option value="bulanan" @selected($mode === 'bulanan')>Per bulan</option></select></div>
    <button class="btn">Terapkan</button>
    <div class="flex-1"></div>
    <x-export />
    <button type="button" class="btn btn-sm" data-print><x-icon name="printer" class="w-4 h-4" /></button>
  </form>
  @php($tp = ($sec['pendapatan']['total']['total'] ?? 0) + ($sec['pendapatan_lain']['total']['total'] ?? 0))
  @php($tb = ($sec['beban']['total']['total'] ?? 0) + ($sec['beban_lain']['total']['total'] ?? 0))
  @php($fmt = fn ($v) => $v < 0 ? '(' . rupiah(-$v) . ')' : rupiah($v))
  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Total pendapatan" :value="rupiah_singkat($tp)" :sub="tgl($dari) . ' s/d ' . tgl($sampai)" icon="trend-up" tone="sky" />
    <x-stat label="Total beban" :value="rupiah_singkat($tb)" :sub="pct($tb, max($tp, 1)) . '% dari pendapatan'" icon="cart" tone="amber" />
    <x-stat :label="$surplus['total'] >= 0 ? 'Surplus' : 'Defisit'" :value="rupiah_singkat(abs($surplus['total']))" sub="pendapatan dikurangi beban" icon="wallet" :tone="$surplus['total'] >= 0 ? 'brand' : 'red'" />
  </div>
  @if ($chart)
    <div class="card"><div class="card-head"><div><div class="card-title">Pendapatan dan beban per bulan</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chart" height="h-64" aria-label="Pendapatan dan beban per bulan" /></div></div>
  @endif
  @php($cols = $mode === 'bulanan' ? $cols : ['total', 'anggaran', 'pct'])
  <div class="card">
    <div class="card-head text-center block">
      <div class="font-bold">{{ setting('campus_name') }}</div>
      <div class="card-title">LAPORAN AKTIVITAS (LABA RUGI)</div>
      <div class="card-sub">Periode {{ tgl_panjang($dari) }} s/d {{ tgl_panjang($sampai) }}</div>
    </div>
    <div class="overflow-x-auto"><table class="tbl {{ $mode === 'bulanan' ? 'text-xs' : '' }}">
      <thead><tr><th class="min-w-64">Perkiraan</th>
        @if ($mode === 'bulanan')@foreach ($bulan as $b)<th class="num">{{ $b[2] }}</th>@endforeach<th class="num">Total</th>
        @else<th class="num">Realisasi</th><th class="num">Anggaran/tahun</th><th class="num">%</th>@endif</tr></thead>
      <tbody>
        @foreach ($sec as $k => $s)
          @continue(!$s['groups'] && in_array($k, ['pendapatan_lain', 'beban_lain'], true))
          <tr><td colspan="{{ count($cols) + 1 }}" class="font-bold pt-4 uppercase text-xs tracking-wide text-slate-500">{{ $s['label'] }}</td></tr>
          @include('akuntansi._baris', ['groups' => $s['groups'], 'bbDari' => $dari, 'bbSampai' => $sampai])
          <tr class="font-semibold"><td>Jumlah {{ $s['label'] }}</td>@foreach ($cols as $c)<td class="num border-t border-slate-300">{{ $c === 'pct' ? (($s['total']['anggaran'] ?? 0) ? pct($s['total']['total'], $s['total']['anggaran']) . '%' : '') : ($c === 'anggaran' && !($s['total'][$c] ?? 0) ? '' : $fmt($s['total'][$c] ?? 0)) }}</td>@endforeach</tr>
        @endforeach
      </tbody>
      <tfoot><tr class="font-bold bg-slate-50 dark:bg-slate-800/40"><td>SURPLUS / (DEFISIT)</td>
        @foreach ($cols as $c)<td class="num {{ ($surplus[$c] ?? 0) < 0 ? 'text-red-600' : '' }}">{{ in_array($c, ['anggaran', 'pct'], true) ? '' : $fmt($surplus[$c] ?? 0) }}</td>@endforeach</tr></tfoot>
    </table></div>
  </div>
</x-app>
