<x-app :title="'Jurnal ' . $j->no_jurnal">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="flex flex-wrap gap-2 no-print">
    <a href="{{ route('akuntansi.jurnal') }}" class="btn"><x-icon name="arrow-up" class="w-4 h-4 -rotate-90" /> Jurnal umum</a>
    @if ($link = $j->linkSumber())<a href="{{ $link }}" class="btn"><x-icon name="link" class="w-4 h-4" /> Lihat transaksi sumber</a>@endif
    <div class="flex-1"></div>
    <button type="button" class="btn" data-print><x-icon name="printer" class="w-4 h-4" /> Cetak</button>
  </div>
  <div class="card card-body">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <div class="text-sm text-slate-500">{{ tgl_panjang($j->tanggal) }} · {{ \App\Services\Akuntansi::SUMBER[$j->sumber] ?? $j->sumber }}</div>
        <div class="text-xl font-bold mt-1">{{ $j->keterangan }}</div>
        <div class="text-sm text-slate-500 mt-1">No. {{ $j->no_jurnal }}{{ $j->ref ? ' · Ref ' . $j->ref : '' }} · dibuat {{ $j->pembuat->nama ?? 'sistem' }}</div>
      </div>
      <x-status :s="$j->status" />
    </div>
    @if ($j->status === 'void')<div class="mt-4 rounded-xl bg-red-50 text-red-900 dark:bg-red-950/40 dark:text-red-200 p-3 text-sm"><b>Dibatalkan</b> — {{ $j->void_alasan }}</div>@endif
  </div>
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Kode</th><th>Akun</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
    <tbody>@foreach ($j->detail as $d)
      <tr><td class="font-mono">{{ $d->coa->kode }}</td><td class="{{ $d->kredit ? 'pl-8' : '' }}"><a href="{{ route('akuntansi.bukubesar', ['akun' => $d->coa_id, 'dari' => \App\Services\Akuntansi::awalTahunBuku($j->tanggal)->toDateString(), 'sampai' => $j->tanggal->toDateString()]) }}">{{ $d->coa->nama }}</a></td>
        <td class="text-sm text-slate-500">{{ $d->keterangan }}</td><td class="num">{{ $d->debit ? rupiah($d->debit) : '' }}</td><td class="num">{{ $d->kredit ? rupiah($d->kredit) : '' }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr class="font-semibold"><td colspan="3" class="text-right">Total</td><td class="num">{{ rupiah($j->detail->sum('debit')) }}</td><td class="num">{{ rupiah($j->detail->sum('kredit')) }}</td></tr></tfoot>
  </table></div></div>
  @if ($admin && $j->status === 'posted')
    @if ($j->otomatis())
      <p class="text-sm text-slate-500">Jurnal ini dibuat otomatis dari transaksi. Untuk membatalkannya, batalkan (void) transaksi sumbernya.</p>
    @else
      <form method="post" action="{{ route('akuntansi.jurnal.void', $j) }}" class="card card-body flex flex-wrap items-end gap-3 no-print" data-confirm="Batalkan jurnal ini?">@csrf
        <div class="flex-1 min-w-64"><label class="label">Alasan pembatalan</label><input name="alasan" class="input" required minlength="5"></div>
        <button class="btn-danger">Batalkan jurnal</button>
      </form>
    @endif
  @endif
</x-app>
