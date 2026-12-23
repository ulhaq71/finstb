<x-app title="Halaman Kustom">
  <div class="card">
    <div class="card-head"><div><div class="card-title">Halaman kustom</div><div class="card-sub">Buat halaman informasi sendiri (SOP, rekening pembayaran, FAQ, kalender) lalu tautkan ke menu.</div></div>
      <a href="{{ route('halaman.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Buat halaman</a></div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Judul</th><th>Alamat</th><th>Peran</th><th>Status</th><th></th></tr></thead>
      <tbody>@forelse ($rows as $p)
        <tr><td class="font-semibold">{{ $p->judul }}</td><td class="font-mono text-xs">/halaman/{{ $p->slug }}</td><td class="text-sm">{{ $p->roles ? implode(', ', $p->roles) : 'semua' }}</td><td><x-status :s="$p->aktif ? 'aktif' : 'nonaktif'" /></td>
          <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('halaman.show', $p->slug) }}">Lihat</a><a class="btn btn-sm" href="{{ route('halaman.edit', $p) }}">Ubah</a>
            <form class="inline" method="post" action="{{ route('halaman.destroy', $p) }}" data-confirm="Hapus halaman ini beserta tautan menunya?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form></td></tr>
      @empty<tr><td colspan="5"><x-empty icon="document" text="Belum ada halaman kustom." /></td></tr>@endforelse</tbody>
    </table></div>
  </div>
</x-app>
