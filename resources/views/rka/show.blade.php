<x-app :title="'RKAT ' . $d->tahun . ' v' . $d->versi">
  @php($u = auth()->user())
  <div class="flex flex-wrap items-center gap-2 no-print">
    <a href="{{ route('rka.index') }}" class="btn">← Daftar RKAT</a>
    <x-status :s="$d->status" />
    <div class="flex-1"></div>
    <a class="btn" href="{{ route('rka.export', $d) }}"><x-icon name="download" class="w-4 h-4" /> Excel</a>
    <a class="btn" href="{{ route('rka.export', [$d, 'export' => 'pdf']) }}"><x-icon name="download" class="w-4 h-4" /> PDF</a>
    @if ($bisaTambah)<a class="btn-primary" href="{{ route('rka.item.form', $d) }}"><x-icon name="plus" class="w-4 h-4" /> Tambah item</a>@endif
    @if ($u->hasRole('admin') && $d->status === 'draft')
      <form method="post" action="{{ route('rka.ajukan', $d) }}" data-confirm="Ajukan RKAT ini ke Ketua?">@csrf<button class="btn">Ajukan ke Ketua</button></form>
      <form method="post" action="{{ route('rka.destroy', $d) }}" data-confirm="Hapus draft ini beserta semua itemnya?">@csrf @method('delete')<button class="btn-danger">Hapus draft</button></form>
    @endif
    @if ($u->hasRole('ketua') && $d->status === 'diajukan')
      <form method="post" action="{{ route('rka.sahkan', $d) }}" data-confirm="Sahkan RKAT ini sebagai acuan pagu?">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4" /> Sahkan</button></form>
    @endif
  </div>

  @if ($d->catatan)<div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:border-amber-900 dark:text-amber-200 px-5 py-3 text-sm">{{ $d->catatan }}</div>@endif

  @if ($u->hasRole('ketua') && $d->status === 'diajukan')
    <form method="post" action="{{ route('rka.kembalikan', $d) }}" class="card card-body flex flex-wrap gap-2 items-end no-print">@csrf
      <div class="flex-1"><label class="label">Kembalikan ke draft dengan catatan</label><input name="catatan" class="input" minlength="5" maxlength="200" required placeholder="Alasan / perbaikan yang diminta"></div>
      <button class="btn-danger">Kembalikan</button>
    </form>
  @endif

  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Rencana pendapatan" :value="rupiah_singkat($tot['pendapatan'])" icon="trend-up" tone="sky" />
    <x-stat label="Rencana belanja" :value="rupiah_singkat($tot['belanja'])" icon="cart" tone="amber" />
    @php($sd = $tot['pendapatan'] - $tot['belanja'])
    <x-stat :label="$sd >= 0 ? 'Surplus' : 'Defisit'" :value="rupiah_singkat(abs($sd))" icon="bank" :tone="$sd >= 0 ? 'brand' : 'red'" :sub="'Dibuat ' . ($d->pembuat->nama ?? '-') . ($d->disahkan_at ? ' · disahkan ' . tgl($d->disahkan_at) : '')" />
  </div>

  <div class="grid gap-6 xl:grid-cols-3">
    <div class="card xl:col-span-2"><div class="card-head"><div><div class="card-title">Rencana bulanan</div><div class="card-sub">Pendapatan dan belanja per bulan</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chart" aria-label="Rencana bulanan" /></div></div>
    <div class="card"><div class="card-head"><div class="card-title">Belanja per kelompok</div></div>
      <div class="px-5 pb-5 space-y-3">@forelse ($perKelompok as $k => $v)
        <div><div class="flex justify-between text-sm mb-1"><span class="truncate pr-2">{{ $k }}</span><span class="tabular-nums font-semibold">{{ rupiah_singkat($v) }}</span></div><x-meter :value="$v" :max="$perKelompok->max()" tone="bg-sky-500" /></div>
      @empty<x-empty />@endforelse</div></div>
  </div>

  @if ($u->hasRole('admin') && $d->status === 'draft')
    <form method="post" enctype="multipart/form-data" action="{{ route('rka.import', $d) }}" class="card card-body flex flex-wrap gap-3 items-center no-print">@csrf
      <x-icon name="upload" class="w-5 h-5 text-brand-600" />
      <div class="text-sm flex-1 min-w-64"><b>Impor dari Excel/CSV.</b> Kolom: Kode Unit, Kode Akun, Kode Sumber Dana, Jan–Des, Total (diabaikan), Keterangan. Baris yang sudah ada diperbarui.
        <a href="{{ route('rka.export', [$d, 'template' => 1]) }}">Unduh template</a> · <a href="{{ route('referensi.index') }}">lihat kode rekening</a></div>
      <input type="file" name="berkas" accept=".xlsx,.csv" required class="text-sm"><button class="btn">Impor</button>
    </form>
  @endif

  @foreach (['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja'] as $j => $label)
    <div class="card">
      <div class="card-head"><div class="card-title">{{ $label }}</div><div class="text-sm font-semibold">{{ rupiah($tot[$j]) }}</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Akun</th><th>Unit</th><th>Sumber</th>@for ($i = 1; $i <= 12; $i++)<th class="num">{{ bulan_nama($i) }}</th>@endfor<th class="num">Total</th><th></th></tr></thead>
        <tbody>@forelse ($grp[$j] ?? [] as $it)
          <tr><td class="whitespace-nowrap"><b>{{ $it->akun->kode }}</b><div class="text-xs text-slate-500 max-w-56 truncate" title="{{ $it->akun->nama }}">{{ $it->akun->nama }}</div>@if ($it->keterangan)<div class="text-xs text-slate-400 max-w-56 truncate">{{ $it->keterangan }}</div>@endif</td>
            <td>{{ $it->unit->kode }}</td><td>{{ $it->sumberDana->kode }}</td>
            @for ($i = 1; $i <= 12; $i++)<td class="num text-xs">{{ $it->{'m' . $i} ? number_format($it->{'m' . $i} / 1000, 0, ',', '.') : '–' }}</td>@endfor
            <td class="num font-semibold">{{ rupiah($it->total) }}</td>
            <td class="text-right whitespace-nowrap">@if ($d->status === 'draft' && ($u->hasRole('admin') || $it->unit_id === $us))
              <a class="btn btn-sm" href="{{ route('rka.item.form', [$d, 'id' => $it->id]) }}">Ubah</a>
              <form class="inline" method="post" action="{{ route('rka.item.delete', $it) }}" data-confirm="Hapus item ini?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form>@endif</td></tr>
        @empty<tr><td colspan="17"><x-empty text="Belum ada item." /></td></tr>@endforelse</tbody>
      </table></div>
      <div class="px-5 pb-3 text-xs text-slate-500">Nominal bulanan dalam ribuan rupiah.</div>
    </div>
  @endforeach
</x-app>
