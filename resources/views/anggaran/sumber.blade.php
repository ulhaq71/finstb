<x-app :title="'Anggaran per Sumber Dana ' . $tahun">
  @include('anggaran._filter')
  <div class="card"><div class="card-head"><div class="card-title">Realisasi per sumber dana</div></div><div class="px-5 pb-4"><x-chart :config="$chart" aria-label="Realisasi per sumber dana" /></div></div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Sumber dana</th><th class="num">Rencana pendapatan</th><th class="num">Realisasi pendapatan</th><th class="num">Rencana belanja</th><th class="num">Realisasi belanja</th><th class="num">Saldo realisasi</th></tr></thead>
    <tbody>@forelse ($rows as $x)
      @php($net = $x['ap'] - $x['ab'])
      <tr><td><b>{{ $x['kode'] }}</b> {{ $x['nama'] }}</td><td class="num">{{ rupiah($x['rp']) }}</td><td class="num">{{ rupiah($x['ap']) }}</td><td class="num">{{ rupiah($x['rb']) }}</td><td class="num">{{ rupiah($x['ab']) }}</td>
        <td class="num {{ $net < 0 ? 'text-red-600' : '' }}">{{ ($net < 0 ? '− ' : '') . rupiah(abs($net)) }}</td></tr>
    @empty<tr><td colspan="6"><x-empty /></td></tr>@endforelse</tbody>
  </table></div></div>
</x-app>
