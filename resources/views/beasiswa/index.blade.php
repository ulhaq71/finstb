<x-app title="Beasiswa & Diskon">
  <div class="card">
    <div class="card-head"><div><div class="card-title">Program beasiswa & diskon</div><div class="card-sub">Penerima otomatis mendapat potongan saat tagihan massal dibuat.</div></div>
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('beasiswa.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah</a>@endif</div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Kode</th><th>Nama</th><th>Potongan</th><th class="num">Penerima</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $b)
          <tr><td class="font-semibold">{{ $b->kode }}</td><td>{{ $b->nama }}</td><td>{{ $b->tipe === 'persen' ? $b->nilai . '%' : rupiah($b->nilai) }}</td>
            <td class="num">{{ $b->penerima_count }}</td><td><x-status :s="$b->aktif ? 'aktif' : 'nonaktif'" /></td>
            <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('beasiswa.penerima', $b) }}">Penerima</a>
              @if (auth()->user()->hasRole('admin'))<a class="btn btn-sm" href="{{ route('beasiswa.edit', $b) }}">Ubah</a>
                @if (!$b->penerima_count)<form class="inline" method="post" action="{{ route('beasiswa.destroy', $b) }}" data-confirm="Hapus beasiswa ini?">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus</button></form>@endif
              @endif</td></tr>
        @empty
          <tr><td colspan="6"><x-empty icon="gift" text="Belum ada beasiswa." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</x-app>
