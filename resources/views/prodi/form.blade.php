<x-app :title="$p->exists ? 'Ubah Prodi' : 'Tambah Prodi'">
  <div class="card card-body max-w-xl">
    <form method="post" action="{{ $p->exists ? route('prodi.update', $p) : route('prodi.store') }}">@csrf @if ($p->exists) @method('put') @endif
      <div class="grid grid-cols-3 gap-4">
        <div class="fg"><label class="label">Kode</label><input name="kode" value="{{ old('kode', $p->kode) }}" class="input" required maxlength="20"></div>
        <div class="fg col-span-2"><label class="label">Jenjang</label><select name="jenjang" class="input">@foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $j)<option @selected(old('jenjang', $p->jenjang) === $j)>{{ $j }}</option>@endforeach</select></div>
      </div>
      <div class="fg"><label class="label">Nama program studi</label><input name="nama" value="{{ old('nama', $p->nama) }}" class="input" required maxlength="120"></div>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('prodi.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
