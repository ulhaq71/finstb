<x-app title="Pengeluaran">
  @php($u = auth()->user())
  <div class="grid gap-3 grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
    @foreach (['diajukan' => 'Diajukan', 'diverifikasi' => 'Diverifikasi', 'disetujui' => 'Disetujui', 'dibayar' => 'Dibayar', 'ditolak' => 'Ditolak', 'batal' => 'Batal'] as $k => $l)
      <a href="{{ request()->fullUrlWithQuery(['status' => request('status') === $k ? null : $k, 'page' => null]) }}" class="card card-body !p-4 no-underline {{ request('status') === $k ? 'ring-2 ring-brand-500' : '' }}">
        <div class="flex items-center justify-between"><span class="text-sm text-slate-500">{{ $l }}</span><x-status :s="$k" /></div>
        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ $count[$k]->n ?? 0 }}</div>
        <div class="text-xs text-slate-500">{{ rupiah_singkat($count[$k]->j ?? 0) }}</div>
      </a>
    @endforeach
  </div>
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Tahun</label><input type="number" name="tahun" value="{{ $tahun }}" class="input w-28"></div>
      @if ($us === null)<div><label class="label">Unit</label><select name="unit" class="input"><option value="">Semua</option>@foreach ($units as $x)<option value="{{ $x->id }}" @selected(request('unit') == $x->id)>{{ $x->kode }}</option>@endforeach</select></div>@endif
      <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input" placeholder="No. bukti / uraian / penerima"></div>
      <input type="hidden" name="status" value="{{ request('status') }}">
      <button class="btn">Terapkan</button><div class="flex-1"></div><x-export />
      @if ($u->hasRole('admin', 'prodi'))<a href="{{ route('pengeluaran.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Ajukan pengeluaran</a>@endif
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>No. bukti</th><th>Tanggal</th><th>Unit / akun</th><th>Uraian</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
      <tbody>@forelse ($rows as $p)
        <tr><td class="font-semibold whitespace-nowrap">{{ $p->no_bukti }}</td><td>{{ tgl($p->tanggal) }}</td>
          <td>{{ $p->unit->kode }}<div class="text-xs text-slate-500">{{ $p->akun->kode }} {{ \Illuminate\Support\Str::limit($p->akun->nama, 30) }}</div></td>
          <td class="max-w-xs">{{ \Illuminate\Support\Str::limit($p->uraian, 60) }}<div class="text-xs text-slate-500">oleh {{ $p->pengaju->nama ?? '-' }}</div></td>
          <td class="num">{{ rupiah($p->jumlah) }}</td><td><x-status :s="$p->status" /></td>
          <td class="text-right"><a class="btn btn-sm" href="{{ route('pengeluaran.show', $p) }}">Detail</a></td></tr>
      @empty<tr><td colspan="7"><x-empty icon="cart" text="Tidak ada pengeluaran." /></td></tr>@endforelse</tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
