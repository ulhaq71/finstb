<x-app :title="$b->exists ? 'Ubah Beasiswa' : 'Tambah Beasiswa'">
  <div class="card card-body max-w-xl" x-data="{ tipe: '{{ old('tipe', $b->tipe) }}' }">
    <form method="post" action="{{ $b->exists ? route('beasiswa.update', $b) : route('beasiswa.store') }}">@csrf @if ($b->exists) @method('put') @endif
      <div class="grid grid-cols-3 gap-4">
        <div class="fg"><label class="label">Kode</label><input name="kode" value="{{ old('kode', $b->kode) }}" class="input" required maxlength="20"></div>
        <div class="fg col-span-2"><label class="label">Nama</label><input name="nama" value="{{ old('nama', $b->nama) }}" class="input" required maxlength="120" placeholder="Beasiswa Prestasi"></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div class="fg"><label class="label">Tipe potongan</label><select name="tipe" x-model="tipe" class="input"><option value="persen">Persen (%)</option><option value="nominal">Nominal (Rp)</option></select></div>
        <div class="fg"><label class="label" x-text="tipe === 'persen' ? 'Nilai (%)' : 'Nilai (Rp)'"></label><input name="nilai" value="{{ old('nilai', $b->nilai) }}" class="input" inputmode="numeric" required></div>
      </div>
      <label class="flex items-center gap-2 text-sm mb-5"><input type="checkbox" name="aktif" value="1" class="rounded text-brand-600" @checked(old('aktif', $b->aktif))> Aktif</label>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('beasiswa.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
