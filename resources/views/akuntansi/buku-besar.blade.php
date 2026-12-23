<x-app title="Buku Besar">
  @include('akuntansi._nav', ['aktif' => 'bukubesar'])
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    <div class="min-w-72 flex-1"><label class="label">Akun</label><select name="akun" class="input" onchange="this.form.submit()">
      @foreach ($akunList->groupBy('kategori') as $kat => $list)<optgroup label="{{ \App\Services\Akuntansi::KATEGORI[$kat] ?? $kat }}">@foreach ($list as $c)<option value="{{ $c->id }}" @selected($coa?->id === $c->id)>{{ $c->label() }}</option>@endforeach</optgroup>@endforeach
    </select></div>
    @include('akuntansi._periode')
    <button class="btn">Terapkan</button>
    <x-export />
    <button type="button" class="btn btn-sm" data-print><x-icon name="printer" class="w-4 h-4" /></button>
  </form>
  @if ($coa)
    @php($akhir = $rows->last()->saldo ?? $awal)
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <x-stat label="Saldo awal" :value="rupiah_singkat($awal)" :sub="'per ' . tgl($dari)" icon="clock" tone="slate" />
      <x-stat label="Mutasi debit" :value="rupiah_singkat($rows->sum('debit'))" :sub="$rows->where('debit', '>', 0)->count() . ' transaksi'" icon="arrow-up" tone="sky" />
      <x-stat label="Mutasi kredit" :value="rupiah_singkat($rows->sum('kredit'))" :sub="$rows->where('kredit', '>', 0)->count() . ' transaksi'" icon="arrow-down" tone="amber" />
      <x-stat label="Saldo akhir" :value="rupiah_singkat($akhir)" :sub="'per ' . tgl($sampai) . ' · normal ' . ($coa->normal === 'D' ? 'debit' : 'kredit')" icon="wallet" />
    </div>
    @if ($chart && count($chart['labels']) > 1)
      <div class="card"><div class="card-head"><div><div class="card-title">Saldo {{ $coa->nama }}</div><div class="card-sub">Saldo akhir tiap bulan</div></div></div>
        <div class="px-5 pb-4"><x-chart :config="$chart" height="h-56" aria-label="Grafik saldo akun" /></div></div>
    @endif
    <div class="card"><div class="card-head"><div class="card-title">{{ $coa->label() }}</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th class="w-28">Tanggal</th><th>No. jurnal</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th><th class="num">Saldo</th></tr></thead>
        <tbody>
          <tr class="bg-slate-50 dark:bg-slate-800/40"><td>{{ tgl($dari) }}</td><td></td><td class="font-medium">Saldo awal</td><td></td><td></td><td class="num font-medium">{{ rupiah($awal) }}</td></tr>
          @forelse ($rows as $x)
            <tr><td class="whitespace-nowrap">{{ tgl($x->tanggal) }}</td><td class="whitespace-nowrap"><a href="{{ route('akuntansi.jurnal.show', $x->id) }}" class="font-mono text-sm">{{ $x->no_jurnal }}</a></td>
              <td class="text-sm">{{ $x->ket ?: $x->keterangan }}@if ($x->ref)<span class="text-xs text-slate-500"> · {{ $x->ref }}</span>@endif</td>
              <td class="num">{{ $x->debit ? rupiah($x->debit) : '' }}</td><td class="num">{{ $x->kredit ? rupiah($x->kredit) : '' }}</td>
              <td class="num {{ $x->saldo < 0 ? 'text-red-600' : '' }}">{{ rupiah($x->saldo) }}</td></tr>
          @empty
            <tr><td colspan="6"><x-empty text="Tidak ada transaksi pada periode ini." /></td></tr>
          @endforelse
        </tbody>
        <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">Jumlah</td><td class="num">{{ rupiah($rows->sum('debit')) }}</td><td class="num">{{ rupiah($rows->sum('kredit')) }}</td><td class="num">{{ rupiah($akhir) }}</td></tr></tfoot>
      </table></div></div>
  @endif
</x-app>
