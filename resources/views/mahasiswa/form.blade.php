<x-app :title="$m->exists ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa'">
  <div class="card card-body max-w-2xl">
    <form method="post" action="{{ $m->exists ? route('mahasiswa.update', $m) : route('mahasiswa.store') }}">@csrf @if ($m->exists) @method('put') @endif
      <div class="grid sm:grid-cols-2 gap-x-4">
        <div class="fg"><label class="label">NIM</label><input name="nim" value="{{ old('nim', $m->nim) }}" class="input" required maxlength="30"></div>
        <div class="fg"><label class="label">Nama lengkap</label><input name="nama" value="{{ old('nama', $m->nama) }}" class="input" required maxlength="150"></div>
        <div class="fg"><label class="label">Program studi</label><select name="prodi_id" class="input" required>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(old('prodi_id', $m->prodi_id) == $p->id)>{{ $p->kode }} — {{ $p->nama }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Angkatan</label><input type="number" name="angkatan" value="{{ old('angkatan', $m->angkatan) }}" class="input" required></div>
        <div class="fg"><label class="label">Status</label><select name="status" class="input">@foreach (\App\Models\Mahasiswa::STATUS as $s)<option @selected(old('status', $m->status) === $s)>{{ $s }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">No. HP / WhatsApp</label><input name="hp" value="{{ old('hp', $m->hp) }}" class="input" placeholder="08xxxxxxxxxx"></div>
        <div class="fg sm:col-span-2"><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $m->email) }}" class="input"></div>
      </div>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ $m->exists ? route('mahasiswa.show', $m) : route('mahasiswa.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
