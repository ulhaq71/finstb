<x-app title="Neraca Saldo">
  @include('akuntansi._nav', ['aktif' => 'neracasaldo'])
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    @include('akuntansi._periode')
    <button class="btn">Terapkan</button>
    <div class="flex-1"></div>
    <x-export />
    <button type="button" class="btn btn-sm" data-print><x-icon name="printer" class="w-4 h-4" /></button>
  </form>
  @php($ok = $tot['sd'] === $tot['sk'])
  <div class="rounded-2xl px-5 py-3 text-sm {{ $ok ? 'bg-brand-50 text-brand-900 dark:bg-brand-950/40 dark:text-brand-200' : 'bg-red-50 text-red-900 dark:bg-red-950/40 dark:text-red-200' }}">
    <x-icon :name="$ok ? 'check' : 'alert'" class="w-4 h-4 inline -mt-0.5" />
    {{ $ok ? 'Neraca saldo seimbang: total saldo debit sama dengan total saldo kredit.' : 'Neraca saldo tidak seimbang, selisih ' . rupiah(abs($tot['sd'] - $tot['sk'])) . '.' }}
  </div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Kode</th><th>Akun</th><th class="num">Saldo awal</th><th class="num">Mutasi debit</th><th class="num">Mutasi kredit</th><th class="num">Saldo debit</th><th class="num">Saldo kredit</th></tr></thead>
    <tbody>@forelse ($rows as $x)
      <tr><td class="font-mono">{{ $x['coa']->kode }}</td>
        <td><a href="{{ route('akuntansi.bukubesar', ['akun' => $x['coa']->id, 'dari' => $dari, 'sampai' => $sampai]) }}">{{ $x['coa']->nama }}</a></td>
        <td class="num text-slate-500">{{ $x['awal'] ? ($x['awal'] < 0 ? '(' . rupiah(-$x['awal']) . ') K' : rupiah($x['awal']) . ' D') : '' }}</td>
        <td class="num">{{ $x['d'] ? rupiah($x['d']) : '' }}</td><td class="num">{{ $x['k'] ? rupiah($x['k']) : '' }}</td>
        <td class="num font-medium">{{ $x['sd'] ? rupiah($x['sd']) : '' }}</td><td class="num font-medium">{{ $x['sk'] ? rupiah($x['sk']) : '' }}</td></tr>
    @empty<tr><td colspan="7"><x-empty /></td></tr>@endforelse</tbody>
    <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">Total</td><td class="num">{{ rupiah($tot['d']) }}</td><td class="num">{{ rupiah($tot['k']) }}</td><td class="num">{{ rupiah($tot['sd']) }}</td><td class="num">{{ rupiah($tot['sk']) }}</td></tr></tfoot>
  </table></div></div>
</x-app>
