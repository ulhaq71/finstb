<x-app :title="'Penerima ' . $b->nama">
  <div class="grid gap-6 lg:grid-cols-3">
    @if (auth()->user()->hasRole('admin'))
    <div class="card card-body">
      <h3 class="card-title mb-1">Tetapkan penerima</h3>
      <p class="card-sub mb-4">{{ $b->label() }}. Tempel satu atau banyak NIM (pisahkan dengan baris baru atau koma).</p>
      <form method="post" action="{{ route('beasiswa.beri') }}">@csrf <input type="hidden" name="beasiswa_id" value="{{ $b->id }}">
        <div class="fg"><label class="label">NIM</label><textarea name="nim" rows="5" class="input font-mono" required placeholder="2023001&#10;2023002"></textarea></div>
        <div class="fg"><label class="label">Berlaku untuk jenis biaya</label><select name="jenis_biaya_id" class="input"><option value="">Semua jenis biaya</option>@foreach ($biaya as $x)<option value="{{ $x->id }}">{{ $x->kode }} — {{ $x->nama }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Periode (opsional)</label><input name="periode" class="input" placeholder="Kosongkan = semua periode"></div>
        <button class="btn-primary">Tetapkan</button>
      </form>
    </div>
    @endif
    <div class="card {{ auth()->user()->hasRole('admin') ? 'lg:col-span-2' : 'lg:col-span-3' }}">
      <div class="card-head"><div class="card-title">{{ $rows->count() }} penerima</div><a href="{{ route('beasiswa.index') }}" class="btn btn-sm">← Kembali</a></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Mahasiswa</th><th>Prodi</th><th>Jenis biaya</th><th>Periode</th><th></th></tr></thead>
        <tbody>
          @forelse ($rows as $r)
            <tr><td><a href="{{ route('mahasiswa.show', $r->mahasiswa_id) }}" class="font-medium">{{ $r->mahasiswa->nim }}</a><div class="text-xs text-slate-500">{{ $r->mahasiswa->nama }}</div></td>
              <td>{{ $r->mahasiswa->prodi->kode }}</td><td>{{ $r->jenisBiaya->nama ?? 'Semua' }}</td><td>{{ $r->periode ?? 'Semua' }}</td>
              <td class="text-right">@if (auth()->user()->hasRole('admin'))<form method="post" action="{{ route('beasiswa.cabut', $r) }}" data-confirm="Cabut penerima ini?">@csrf @method('delete')<button class="btn-danger btn-sm">Cabut</button></form>@endif</td></tr>
          @empty
            <tr><td colspan="5"><x-empty text="Belum ada penerima." /></td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
  </div>
</x-app>
