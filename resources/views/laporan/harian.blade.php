<x-app title="Penerimaan Harian">
  @include('laporan._tabs')
  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    <div><label class="label">Dari</label><input type="date" name="dari" value="{{ $d1 }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ $d2 }}" class="input"></div>
    <button class="btn">Terapkan</button>
    <div class="flex gap-1 ml-2">
      <a class="btn btn-sm" href="?dari={{ now()->toDateString() }}&sampai={{ now()->toDateString() }}">Hari ini</a>
      <a class="btn btn-sm" href="?dari={{ now()->subDays(6)->toDateString() }}&sampai={{ now()->toDateString() }}">7 hari</a>
      <a class="btn btn-sm" href="?dari={{ now()->startOfMonth()->toDateString() }}&sampai={{ now()->toDateString() }}">Bulan ini</a>
      <a class="btn btn-sm" href="?dari={{ now()->startOfYear()->toDateString() }}&sampai={{ now()->toDateString() }}">Tahun ini</a>
    </div>
  </form>
  <div class="grid gap-6 xl:grid-cols-3">
    <div class="card xl:col-span-2"><div class="card-head"><div><div class="card-title">Penerimaan {{ tgl($d1) }} – {{ tgl($d2) }}</div><div class="card-sub">Total {{ rupiah($rows->sum('total')) }} dari {{ $rows->sum('n') }} transaksi</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chart" aria-label="Penerimaan harian" /></div></div>
    <div class="card"><div class="card-head"><div class="card-title">Per metode</div></div>
      <div class="px-5 pb-5 space-y-4">@forelse ($metode as $k => $v)
        <div><div class="flex justify-between text-sm mb-1"><span>{{ $k }}</span><span class="tabular-nums font-semibold">{{ rupiah($v) }}</span></div><x-meter :value="$v" :max="$metode->max()" tone="bg-sky-500" /></div>
      @empty<x-empty />@endforelse</div></div>
  </div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Tanggal</th><th>Metode</th><th class="num">Transaksi</th><th class="num">Total</th></tr></thead>
    <tbody>@forelse ($rows as $r)<tr><td>{{ tgl($r->tanggal) }}</td><td>{{ $r->metode }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ rupiah($r->total) }}</td></tr>
    @empty<tr><td colspan="4"><x-empty /></td></tr>@endforelse</tbody>
    <tfoot><tr><td colspan="2">Total</td><td class="num">{{ $rows->sum('n') }}</td><td class="num">{{ rupiah($rows->sum('total')) }}</td></tr></tfoot>
  </table></div></div>
</x-app>
