<x-app :title="$b->exists ? 'Ubah Jenis Biaya' : 'Tambah Jenis Biaya'">
  <div class="card card-body max-w-xl">
    <form method="post" action="{{ $b->exists ? route('biaya.update', $b) : route('biaya.store') }}">@csrf @if ($b->exists) @method('put') @endif
      <div class="grid grid-cols-3 gap-4">
        <div class="fg"><label class="label">Kode</label><input name="kode" value="{{ old('kode', $b->kode) }}" class="input" required maxlength="20" placeholder="UKT"></div>
        <div class="fg col-span-2"><label class="label">Nama</label><input name="nama" value="{{ old('nama', $b->nama) }}" class="input" required maxlength="120"></div>
      </div>
      <div class="fg"><label class="label">Nominal default (Rp)</label><input name="nominal_default" value="{{ old('nominal_default', $b->nominal_default) }}" data-rupiah inputmode="numeric" class="input"></div>
      <div class="fg"><label class="label">Akun pendapatan RKAT</label>
        <select name="akun_id" class="input"><option value="">— belum dipetakan —</option>
          @foreach ($akun as $a)<option value="{{ $a->id }}" @selected(old('akun_id', $b->akun_id) == $a->id)>{{ $a->label() }}</option>@endforeach</select></div>
      <label class="flex items-center gap-2 text-sm mb-5"><input type="checkbox" name="aktif" value="1" class="rounded text-brand-600" @checked(old('aktif', $b->aktif))> Aktif</label>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('biaya.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
