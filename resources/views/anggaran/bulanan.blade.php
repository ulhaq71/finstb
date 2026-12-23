<x-app :title="'Anggaran Bulanan ' . $tahun">
  @include('anggaran._filter')
  <div class="grid gap-6 xl:grid-cols-2">
    <div class="card"><div class="card-head"><div><div class="card-title">Pendapatan kumulatif</div><div class="card-sub">Garis putus-putus = rencana</div></div></div><div class="px-5 pb-4"><x-chart :config="$chartP" aria-label="Pendapatan kumulatif" /></div></div>
    <div class="card"><div class="card-head"><div><div class="card-title">Belanja kumulatif</div><div class="card-sub">Garis putus-putus = pagu</div></div></div><div class="px-5 pb-4"><x-chart :config="$chartB" aria-label="Belanja kumulatif" /></div></div>
  </div>
  <div class="card"><div class="card-head"><div class="card-title">Arus kas realisasi per bulan</div></div><div class="px-5 pb-4"><x-chart :config="$chartArus" aria-label="Arus kas per bulan" /></div></div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Bulan</th><th class="num">Rencana pendapatan</th><th class="num">Realisasi pendapatan</th><th class="num">Rencana belanja</th><th class="num">Realisasi belanja</th><th class="num">Arus kas bersih</th></tr></thead>
    <tbody>@for ($i = 0; $i < 12; $i++)
      @php($net = $s['ap'][$i] - $s['ab'][$i])
      <tr><td>{{ bulan_nama($i + 1, true) }}</td><td class="num">{{ rupiah($s['rp'][$i]) }}</td><td class="num">{{ rupiah($s['ap'][$i]) }}</td><td class="num">{{ rupiah($s['rb'][$i]) }}</td><td class="num">{{ rupiah($s['ab'][$i]) }}</td>
        <td class="num {{ $net < 0 ? 'text-red-600' : '' }}">{{ ($net < 0 ? '− ' : '') . rupiah(abs($net)) }}</td></tr>
    @endfor</tbody>
    <tfoot><tr><td>Total</td><td class="num">{{ rupiah(array_sum($s['rp'])) }}</td><td class="num">{{ rupiah(array_sum($s['ap'])) }}</td><td class="num">{{ rupiah(array_sum($s['rb'])) }}</td><td class="num">{{ rupiah(array_sum($s['ab'])) }}</td><td class="num">{{ rupiah(array_sum($s['ap']) - array_sum($s['ab'])) }}</td></tr></tfoot>
  </table></div></div>
</x-app>
