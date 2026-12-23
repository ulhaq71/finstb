<x-app :title="'Laporan Anggaran ' . $tahun">
  @include('anggaran._filter')
  @php($tp = collect($rows['pendapatan'] ?? [])) @php($tb = collect($rows['belanja'] ?? []))
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Realisasi pendapatan" :value="rupiah_singkat($tp->sum('realisasi'))" :sub="pct($tp->sum('realisasi'), $tp->sum('rencana')) . '% dari rencana ' . rupiah_singkat($tp->sum('rencana'))" icon="trend-up" tone="sky" />
    <x-stat label="Realisasi belanja" :value="rupiah_singkat($tb->sum('realisasi'))" :sub="pct($tb->sum('realisasi'), $tb->sum('rencana')) . '% dari pagu ' . rupiah_singkat($tb->sum('rencana'))" icon="cart" tone="amber" />
    <x-stat label="Komitmen belanja" :value="rupiah_singkat($tb->sum('komitmen'))" sub="diajukan/disetujui, belum dibayar" icon="clock" tone="violet" />
    <x-stat label="Sisa pagu belanja" :value="rupiah_singkat($tb->sum('rencana') - $tb->sum('realisasi') - $tb->sum('komitmen'))" icon="wallet" />
  </div>
  @foreach (['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja'] as $j => $label)
    <div class="card">
      <div class="card-head"><div class="card-title">{{ $label }} per akun</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Akun</th><th class="num">{{ $j === 'belanja' ? 'Pagu' : 'Rencana' }}</th><th class="num">Realisasi</th>@if ($j === 'belanja')<th class="num">Komitmen</th>@endif<th class="num">Sisa</th><th class="w-40">Capaian</th></tr></thead>
        <tbody>@forelse ($rows[$j] ?? [] as $x)
          @php($sisa = $x['rencana'] - $x['realisasi'] - $x['komitmen']) @php($p = pct($x['realisasi'] + $x['komitmen'], $x['rencana']))
          <tr><td><b>{{ $x['kode'] }}</b> {{ $x['nama'] }}<div class="text-xs text-slate-500">{{ $x['kelompok'] }}</div></td>
            <td class="num">{{ rupiah($x['rencana']) }}</td><td class="num">{{ rupiah($x['realisasi']) }}</td>@if ($j === 'belanja')<td class="num">{{ rupiah($x['komitmen']) }}</td>@endif
            <td class="num {{ $sisa < 0 ? 'text-red-600 font-semibold' : '' }}">{{ ($sisa < 0 ? '− ' : '') . rupiah(abs($sisa)) }}</td>
            <td><div class="flex items-center gap-2"><x-meter :value="min($p, 100)" :tone="$j === 'belanja' ? ($p > 100 ? 'bg-red-500' : ($p > 85 ? 'bg-amber-500' : 'bg-sky-500')) : 'bg-sky-500'" /><span class="text-xs w-12 text-right">{{ $p }}%</span></div></td></tr>
        @empty<tr><td colspan="6"><x-empty /></td></tr>@endforelse</tbody>
      </table></div>
    </div>
  @endforeach
</x-app>
