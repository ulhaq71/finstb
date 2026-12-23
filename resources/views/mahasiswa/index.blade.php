<x-app title="Mahasiswa">
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input w-56" placeholder="NIM atau nama"></div>
      @unless (auth()->user()->prodiScope())
        <div><label class="label">Prodi</label><select name="prodi" class="input"><option value="">Semua</option>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(request('prodi') == $p->id)>{{ $p->kode }}</option>@endforeach</select></div>
      @endunless
      <div><label class="label">Angkatan</label><select name="angkatan" class="input"><option value="">Semua</option>@foreach ($angkatan as $a)<option @selected(request('angkatan') == $a)>{{ $a }}</option>@endforeach</select></div>
      <div><label class="label">Status</label><select name="status" class="input"><option value="">Semua</option>@foreach (\App\Models\Mahasiswa::STATUS as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
      <button class="btn">Terapkan</button>
      <div class="flex-1"></div>
      <x-export />
      @if (auth()->user()->hasRole('admin'))
        <a href="{{ route('mahasiswa.import') }}" class="btn"><x-icon name="upload" class="w-4 h-4" /> Impor</a>
        <a href="{{ route('mahasiswa.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah</a>
      @endif
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Mahasiswa</th><th>Prodi</th><th>Angkatan</th><th>Status</th><th>Kontak</th><th class="w-48">Pelunasan</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $m)
          @php($p = pct($m->total_bayar, $m->total_tagihan))
          <tr>
            <td><a href="{{ route('mahasiswa.show', $m) }}" class="font-semibold">{{ $m->nim }}</a><div class="text-xs text-slate-500">{{ $m->nama }}</div></td>
            <td>{{ $m->prodi->kode }}</td><td>{{ $m->angkatan }}</td><td><x-status :s="$m->status" /></td>
            <td class="text-xs text-slate-500">{{ $m->hp ?: '-' }}<br>{{ $m->email }}</td>
            <td>@if ($m->total_tagihan > 0)<div class="flex items-center gap-2"><x-meter :value="$p" /><span class="text-xs tabular-nums w-10 text-right">{{ round($p) }}%</span></div>
              <div class="text-xs text-slate-500 mt-1">Sisa {{ rupiah($m->total_tagihan - $m->total_bayar) }}</div>@else<span class="text-xs text-slate-400">Belum ada tagihan</span>@endif</td>
            <td class="text-right"><a class="btn btn-sm" href="{{ route('mahasiswa.show', $m) }}">Detail</a></td>
          </tr>
        @empty
          <tr><td colspan="7"><x-empty icon="users" text="Tidak ada mahasiswa yang cocok." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
