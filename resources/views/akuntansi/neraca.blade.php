<x-app title="Neraca">
  @include('akuntansi._nav', ['aktif' => 'neraca'])
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    <div><label class="label">Per tanggal</label><input type="date" name="tanggal" value="{{ $tgl }}" class="input"></div>
    <div><label class="label">Pembanding (opsional)</label><input type="date" name="banding" value="{{ $banding }}" class="input"></div>
    <button class="btn">Terapkan</button>
    <div class="flex-1"></div>
    <x-export />
    <button type="button" class="btn btn-sm" data-print><x-icon name="printer" class="w-4 h-4" /></button>
  </form>
  @php($cols = $b ? ['v', 'b'] : ['v']) @php($tPasiva = $n['tKew'] + $n['tAb']) @php($ok = $n['tAset'] === $tPasiva)
  @php($fmt = fn ($v) => $v < 0 ? '(' . rupiah(-$v) . ')' : rupiah($v))
  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Total aset" :value="rupiah_singkat($n['tAset'])" :sub="'per ' . tgl($tgl)" icon="bank" tone="sky" />
    <x-stat label="Total kewajiban" :value="rupiah_singkat($n['tKew'])" :sub="pct($n['tKew'], max($n['tAset'], 1)) . '% dari aset'" icon="file" tone="amber" />
    <x-stat label="Aset bersih" :value="rupiah_singkat($n['tAb'])" :sub="'Surplus tahun berjalan ' . rupiah_singkat($n['surplusBerjalan'])" icon="wallet" />
  </div>
  <div class="card print:shadow-none">
    <div class="card-head text-center block">
      <div class="font-bold">{{ setting('campus_name') }}</div>
      <div class="card-title">LAPORAN POSISI KEUANGAN (NERACA)</div>
      <div class="card-sub">Per {{ tgl_panjang($tgl) }}{{ $banding ? ' · pembanding ' . tgl_panjang($banding) : '' }}</div>
    </div>
    <div class="grid lg:grid-cols-2 lg:divide-x divide-slate-200 dark:divide-slate-700">
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Aset</th><th class="num">{{ tgl($tgl) }}</th>@if ($b)<th class="num">{{ tgl($banding) }}</th>@endif</tr></thead>
        <tbody>@include('akuntansi._baris', ['groups' => $n['aset'], 'bbSampai' => $tgl])</tbody>
        <tfoot><tr class="font-bold bg-slate-50 dark:bg-slate-800/40"><td>TOTAL ASET</td><td class="num">{{ $fmt($n['tAset']) }}</td>@if ($b)<td class="num">{{ $fmt($b['tAset']) }}</td>@endif</tr></tfoot>
      </table></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Kewajiban &amp; aset bersih</th><th class="num">{{ tgl($tgl) }}</th>@if ($b)<th class="num">{{ tgl($banding) }}</th>@endif</tr></thead>
        <tbody>
          @include('akuntansi._baris', ['groups' => $n['kew'], 'bbSampai' => $tgl])
          <tr class="font-semibold"><td>Total kewajiban</td><td class="num border-t border-slate-300">{{ $fmt($n['tKew']) }}</td>@if ($b)<td class="num border-t border-slate-300">{{ $fmt($b['tKew']) }}</td>@endif</tr>
          <tr><td colspan="{{ count($cols) + 1 }}" class="font-semibold pt-4 text-slate-700 dark:text-slate-200">Aset bersih</td></tr>
          @include('akuntansi._baris', ['groups' => $n['ab'], 'bbSampai' => $tgl])
          <tr><td class="pl-8">Akumulasi surplus tahun buku sebelumnya</td><td class="num">{{ $fmt($n['surplusLalu']) }}</td>@if ($b)<td class="num">{{ $fmt($b['surplusLalu']) }}</td>@endif</tr>
          <tr><td class="pl-8"><a href="{{ route('akuntansi.labarugi', ['dari' => $n['awal'], 'sampai' => $tgl]) }}">Surplus/(defisit) tahun berjalan</a> <span class="text-xs text-slate-500">sejak {{ tgl($n['awal']) }}</span></td><td class="num {{ $n['surplusBerjalan'] < 0 ? 'text-red-600' : '' }}">{{ $fmt($n['surplusBerjalan']) }}</td>@if ($b)<td class="num">{{ $fmt($b['surplusBerjalan']) }}</td>@endif</tr>
          <tr class="font-semibold"><td>Total aset bersih</td><td class="num border-t border-slate-300">{{ $fmt($n['tAb']) }}</td>@if ($b)<td class="num border-t border-slate-300">{{ $fmt($b['tAb']) }}</td>@endif</tr>
        </tbody>
        <tfoot><tr class="font-bold bg-slate-50 dark:bg-slate-800/40"><td>TOTAL KEWAJIBAN &amp; ASET BERSIH</td><td class="num">{{ $fmt($tPasiva) }}</td>@if ($b)<td class="num">{{ $fmt($b['tKew'] + $b['tAb']) }}</td>@endif</tr></tfoot>
      </table></div>
    </div>
    <div class="px-5 py-3 text-sm border-t border-slate-100 dark:border-slate-800 {{ $ok ? 'text-brand-700 dark:text-brand-300' : 'text-red-600' }}">
      <x-icon :name="$ok ? 'check' : 'alert'" class="w-4 h-4 inline -mt-0.5" /> {{ $ok ? 'Balance: total aset sama dengan total kewajiban dan aset bersih.' : 'Tidak balance, selisih ' . rupiah(abs($n['tAset'] - $tPasiva)) . '. Periksa jurnal yang tidak seimbang.' }}
    </div>
  </div>
</x-app>
