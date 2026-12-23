<x-app title="Pengumuman">
  <div class="card">
    <div class="card-head"><div><div class="card-title">Pengumuman</div><div class="card-sub">Tampil sebagai banner di atas halaman, untuk peran & periode tertentu.</div></div>
      <a href="{{ route('pengumuman.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Buat pengumuman</a></div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Judul</th><th>Jenis</th><th>Untuk</th><th>Periode tampil</th><th></th></tr></thead>
      <tbody>@forelse ($rows as $p)
        <tr><td><b>{{ $p->judul }}</b><div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($p->isi, 80) }}</div></td>
          <td><span class="{{ ['penting' => 'badge-bad', 'sukses' => 'badge-ok'][$p->tipe] ?? 'badge-info' }}">{{ $p->tipe }}</span></td>
          <td class="text-sm">{{ $p->roles ? implode(', ', $p->roles) : 'semua' }}</td><td class="text-sm">{{ $p->mulai ? tgl($p->mulai) : '—' }} s.d. {{ $p->selesai ? tgl($p->selesai) : '—' }}</td>
          <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('pengumuman.edit', $p) }}">Ubah</a>
            <form class="inline" method="post" action="{{ route('pengumuman.destroy', $p) }}" data-confirm="Hapus pengumuman?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form></td></tr>
      @empty<tr><td colspan="5"><x-empty icon="megaphone" text="Belum ada pengumuman." /></td></tr>@endforelse</tbody>
    </table></div>
  </div>
</x-app>
