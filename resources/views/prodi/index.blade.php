<x-app title="Program Studi">
  <div class="card">
    <div class="card-head"><div><div class="card-title">Daftar program studi</div><div class="card-sub">Setiap prodi otomatis memiliki unit kerja anggaran.</div></div>
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('prodi.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah prodi</a>@endif</div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Kode</th><th>Nama</th><th>Jenjang</th><th class="num">Mahasiswa aktif</th><th class="num">Total mahasiswa</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $p)
          <tr><td class="font-semibold">{{ $p->kode }}</td><td>{{ $p->nama }}</td><td>{{ $p->jenjang }}</td>
            <td class="num">{{ $p->aktif_count }}</td><td class="num">{{ $p->mahasiswa_count }}</td>
            <td class="text-right whitespace-nowrap">
              <a class="btn btn-sm" href="{{ route('mahasiswa.index', ['prodi' => $p->id]) }}">Mahasiswa</a>
              @if (auth()->user()->hasRole('admin'))
                <a class="btn btn-sm" href="{{ route('prodi.edit', $p) }}">Ubah</a>
                @if (!$p->mahasiswa_count)
                  <form class="inline" method="post" action="{{ route('prodi.destroy', $p) }}" data-confirm="Hapus prodi {{ $p->kode }}?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form>
                @endif
              @endif
            </td></tr>
        @empty
          <tr><td colspan="6"><x-empty text="Belum ada program studi." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</x-app>
