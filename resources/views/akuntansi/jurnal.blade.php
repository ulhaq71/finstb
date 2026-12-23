<x-app title="Jurnal Umum">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="flex flex-wrap items-center gap-2">
    @include('akuntansi._nav', ['aktif' => 'jurnal'])
    <div class="flex-1"></div>
    @if ($admin)
      <form method="post" action="{{ route('akuntansi.sinkron') }}">@csrf<button class="btn btn-sm" title="Buat jurnal untuk transaksi yang belum terjurnal"><x-icon name="clock" class="w-4 h-4" /> Sinkronkan jurnal otomatis</button></form>
      <a href="{{ route('akuntansi.jurnal.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4" /> Buat jurnal</a>
    @endif
  </div>

  @if ($belum)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:border-amber-900 dark:text-amber-200 px-5 py-3 text-sm">
      <b>{{ number_format($belum, 0, ',', '.') }} transaksi</b> (pembayaran, pengeluaran dibayar, atau penerimaan lain) belum masuk jurnal.
      @if ($admin) Klik <b>Sinkronkan jurnal otomatis</b>. Jika masih tersisa, petakan akun COA di <a href="{{ route('referensi.index', ['tab' => 'akun']) }}">Akun anggaran</a> dan akun kas di <a href="{{ route('pengaturan.index') }}#akuntansi">Pengaturan</a>.@endif
    </div>
  @endif

  <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
    @include('akuntansi._periode')
    <div><label class="label">Jenis</label><select name="sumber" class="input"><option value="">Semua</option>@foreach (\App\Services\Akuntansi::SUMBER as $k => $l)<option value="{{ $k }}" @selected($sumber === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Akun</label><select name="akun" class="input w-56"><option value="">Semua akun</option>@foreach ($akunList as $c)<option value="{{ $c->id }}" @selected((int) request('akun') === $c->id)>{{ $c->label() }}</option>@endforeach</select></div>
    <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input w-44" placeholder="Keterangan / no."></div>
    <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="status" value="void" @checked(request('status') === 'void') class="rounded"> Batal (void)</label>
    <button class="btn">Terapkan</button>
    <div class="flex-1"></div>
    <x-export />
  </form>

  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Jumlah jurnal" :value="number_format($rows->total(), 0, ',', '.')" :sub="tgl($dari) . ' s/d ' . tgl($sampai)" icon="book" />
    <x-stat label="Total debit" :value="rupiah($tot->d)" icon="arrow-up" tone="sky" />
    <x-stat label="Total kredit" :value="rupiah($tot->k)" :sub="(int) $tot->d === (int) $tot->k ? 'Seimbang ✓' : 'Selisih ' . rupiah(abs($tot->d - $tot->k))" icon="arrow-down" tone="{{ (int) $tot->d === (int) $tot->k ? 'brand' : 'red' }}" />
  </div>

  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th class="w-28">Tanggal</th><th>No. jurnal / keterangan</th><th>Akun</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
    <tbody>
      @forelse ($rows as $j)
        @foreach ($j->detail as $i => $d)
          <tr class="{{ $i === 0 ? 'border-t-2 border-slate-200 dark:border-slate-700' : '' }} {{ $j->status === 'void' ? 'opacity-50 line-through' : '' }}">
            @if ($i === 0)
              <td rowspan="{{ $j->detail->count() }}" class="align-top whitespace-nowrap">{{ tgl($j->tanggal) }}</td>
              <td rowspan="{{ $j->detail->count() }}" class="align-top max-w-xs">
                <a href="{{ route('akuntansi.jurnal.show', $j) }}" class="font-mono font-semibold">{{ $j->no_jurnal }}</a>
                <span class="badge-{{ $j->otomatis() ? 'info' : 'mute' }} ml-1">{{ \App\Services\Akuntansi::SUMBER[$j->sumber] ?? $j->sumber }}</span>
                <div class="text-sm text-slate-600 dark:text-slate-300">{{ $j->keterangan }}</div>
                @if ($j->ref)<div class="text-xs text-slate-500">Ref: {{ $j->ref }}</div>@endif
              </td>
            @endif
            <td class="{{ $d->kredit ? 'pl-8' : '' }}"><span class="font-mono text-xs text-slate-500">{{ $d->coa->kode }}</span> {{ $d->coa->nama }}
              @if ($d->keterangan)<div class="text-xs text-slate-500">{{ $d->keterangan }}</div>@endif</td>
            <td class="num">{{ $d->debit ? rupiah($d->debit) : '' }}</td>
            <td class="num">{{ $d->kredit ? rupiah($d->kredit) : '' }}</td>
          </tr>
        @endforeach
      @empty
        <tr><td colspan="5"><x-empty icon="book" text="Belum ada jurnal pada periode ini." /></td></tr>
      @endforelse
    </tbody>
  </table></div>
  <div class="px-5 py-3">{{ $rows->links() }}</div></div>
</x-app>
