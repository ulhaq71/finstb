<x-app title="Pembayaran">
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total pembayaran valid" :value="rupiah($sum)" :sub="'Sesuai filter'" icon="cash" />
    @foreach ($perMetode->sortByDesc('j')->take(3) as $pm)
      <x-stat :label="$pm->metode" :value="rupiah_singkat($pm->j)" :sub="$pm->n . ' transaksi · ' . pct($pm->j, $sum) . '%'" icon="wallet" tone="slate" />
    @endforeach
  </div>
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input w-56" placeholder="NIM / nama / no. kuitansi"></div>
      <div><label class="label">Dari</label><input type="date" name="dari" value="{{ request('dari') }}" class="input"></div>
      <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="input"></div>
      <div><label class="label">Metode</label><select name="metode" class="input"><option value="">Semua</option>@foreach (\App\Models\Pembayaran::METODE as $mm)<option @selected(request('metode') === $mm)>{{ $mm }}</option>@endforeach</select></div>
      <div><label class="label">Status</label><select name="status" class="input"><option value="valid" @selected($st === 'valid')>Valid</option><option value="void" @selected($st === 'void')>Void</option><option value="all" @selected($st === 'all')>Semua</option></select></div>
      <button class="btn">Terapkan</button>
      <div class="flex-1"></div>
      <x-export />
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('pembayaran.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Catat pembayaran</a>@endif
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>No. kuitansi</th><th>Tanggal</th><th>Mahasiswa</th><th>Untuk</th><th>Metode</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $y)
          <tr><td class="font-semibold">{{ $y->no_kuitansi }}</td><td>{{ tgl($y->tanggal) }}</td>
            <td>{{ $y->tagihan->mahasiswa->nim }}<div class="text-xs text-slate-500">{{ $y->tagihan->mahasiswa->nama }}</div></td>
            <td>{{ $y->tagihan->jenisBiaya->nama }}<div class="text-xs text-slate-500">{{ $y->tagihan->periode }}</div></td>
            <td>{{ $y->metode }}</td><td class="num">{{ rupiah($y->jumlah) }}</td><td><x-status :s="$y->status" /></td>
            <td class="text-right"><a class="btn btn-sm" href="{{ route('pembayaran.kuitansi', $y) }}">Kuitansi</a></td></tr>
        @empty
          <tr><td colspan="8"><x-empty icon="wallet" text="Tidak ada pembayaran." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
