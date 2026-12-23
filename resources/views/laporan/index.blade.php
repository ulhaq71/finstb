<x-app title="Laporan Keuangan">
  @include('laporan._tabs')
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    <div><label class="label">Periode</label><select name="periode" class="input"><option value="">Semua periode</option>@foreach ($periodeList as $p)<option @selected($per === $p)>{{ $p }}</option>@endforeach</select></div>
    <button class="btn">Terapkan</button>
  </form>
  @php($J = $prodi->sum('j')) @php($B = $prodi->sum('b'))
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total tagihan" :value="rupiah_singkat($J)" icon="file" tone="sky" />
    <x-stat label="Terbayar" :value="rupiah_singkat($B)" :sub="pct($B, $J) . '% dari tagihan'" icon="cash" />
    <x-stat label="Sisa" :value="rupiah_singkat($J - $B)" icon="alert" tone="amber" />
    <x-stat label="Potongan beasiswa" :value="rupiah_singkat($prodi->sum('pot'))" icon="gift" tone="violet" />
  </div>
  <div class="card">
    <div class="card-head"><div><div class="card-title">Terbayar vs sisa per prodi</div><div class="card-sub">{{ $per ?: 'Semua periode' }}</div></div></div>
    <div class="px-5 pb-4"><x-chart :config="$chart" aria-label="Grafik per prodi" /></div>
  </div>
  <div class="grid gap-6 xl:grid-cols-2">
    <div class="card">
      <div class="card-head"><div class="card-title">Rekap per prodi</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Prodi</th><th class="num">Mhs</th><th class="num">Tagihan</th><th class="num">Terbayar</th><th class="num">Sisa</th><th class="w-32">Rasio</th></tr></thead>
        <tbody>@forelse ($prodi as $p)
          <tr><td class="font-semibold" title="{{ $p->nama }}">{{ $p->kode }}</td><td class="num">{{ $p->mhs }}</td><td class="num">{{ rupiah($p->j) }}</td><td class="num">{{ rupiah($p->b) }}</td><td class="num">{{ rupiah($p->j - $p->b) }}</td>
            <td><div class="flex items-center gap-2"><x-meter :value="pct($p->b, $p->j)" /><span class="text-xs w-10 text-right">{{ round(pct($p->b, $p->j)) }}%</span></div></td></tr>
        @empty<tr><td colspan="6"><x-empty /></td></tr>@endforelse</tbody>
        <tfoot><tr><td>Total</td><td class="num">{{ $prodi->sum('mhs') }}</td><td class="num">{{ rupiah($J) }}</td><td class="num">{{ rupiah($B) }}</td><td class="num">{{ rupiah($J - $B) }}</td><td>{{ pct($B, $J) }}%</td></tr></tfoot>
      </table></div>
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">Rekap per jenis biaya</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Biaya</th><th class="num">Tagihan</th><th class="num">Nominal</th><th class="num">Terbayar</th><th class="w-32">Rasio</th></tr></thead>
        <tbody>@forelse ($biaya as $b)
          <tr><td>{{ $b->nama }}</td><td class="num">{{ $b->n }}</td><td class="num">{{ rupiah($b->j) }}</td><td class="num">{{ rupiah($b->b) }}</td>
            <td><div class="flex items-center gap-2"><x-meter :value="pct($b->b, $b->j)" /><span class="text-xs w-10 text-right">{{ round(pct($b->b, $b->j)) }}%</span></div></td></tr>
        @empty<tr><td colspan="5"><x-empty /></td></tr>@endforelse</tbody>
      </table></div>
    </div>
  </div>
</x-app>
