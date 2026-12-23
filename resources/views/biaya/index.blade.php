<x-app title="Jenis Biaya">
  <div class="card">
    <div class="card-head"><div><div class="card-title">Jenis biaya</div><div class="card-sub">Dipetakan ke akun pendapatan RKAT agar realisasi pendapatan tercatat otomatis.</div></div>
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('biaya.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah</a>@endif</div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Kode</th><th>Nama</th><th class="num">Nominal default</th><th>Akun pendapatan</th><th class="num">Tagihan</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $b)
          <tr><td class="font-semibold">{{ $b->kode }}</td><td>{{ $b->nama }}</td><td class="num">{{ rupiah($b->nominal_default) }}</td>
            <td>{!! $b->akun ? e($b->akun->label()) : '<span class="badge-warn">Belum dipetakan</span>' !!}</td>
            <td class="num">{{ $b->tagihan_count }}</td><td><x-status :s="$b->aktif ? 'aktif' : 'nonaktif'" /></td>
            <td class="text-right whitespace-nowrap">@if (auth()->user()->hasRole('admin'))
              <a class="btn btn-sm" href="{{ route('biaya.edit', $b) }}">Ubah</a>
              @if (!$b->tagihan_count)<form class="inline" method="post" action="{{ route('biaya.destroy', $b) }}" data-confirm="Hapus jenis biaya ini?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form>@endif
            @endif</td></tr>
        @empty
          <tr><td colspan="7"><x-empty text="Belum ada jenis biaya." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</x-app>
