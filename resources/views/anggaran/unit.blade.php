<x-app :title="'Anggaran per Unit ' . $tahun">
  @include('anggaran._filter')
  <div class="card"><div class="card-head"><div class="card-title">Pagu vs realisasi belanja per unit</div></div>
    <div class="px-5 pb-4"><x-chart :config="$chart" height="h-96" aria-label="Pagu vs realisasi per unit" /></div></div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Unit</th><th class="num">Rencana pendapatan</th><th class="num">Realisasi pendapatan</th><th class="num">Pagu belanja</th><th class="num">Realisasi belanja</th><th class="num">Komitmen</th><th class="num">Sisa pagu</th></tr></thead>
    <tbody>@forelse ($rows as $x)
      @php($s = $x['rb'] - $x['ab'] - $x['km'])
      <tr><td><b>{{ $x['kode'] }}</b><div class="text-xs text-slate-500">{{ $x['nama'] }}</div></td><td class="num">{{ rupiah($x['rp']) }}</td><td class="num">{{ rupiah($x['ap']) }}</td>
        <td class="num">{{ rupiah($x['rb']) }}</td><td class="num">{{ rupiah($x['ab']) }}</td><td class="num">{{ rupiah($x['km']) }}</td><td class="num {{ $s < 0 ? 'text-red-600' : '' }}">{{ ($s < 0 ? '− ' : '') . rupiah(abs($s)) }}</td></tr>
    @empty<tr><td colspan="7"><x-empty /></td></tr>@endforelse</tbody>
  </table></div></div>
</x-app>
