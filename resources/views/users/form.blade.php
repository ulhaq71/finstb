<x-app :title="$u->exists ? 'Ubah Pengguna' : 'Tambah Pengguna'">
  <div class="card card-body max-w-xl" x-data="{ role: '{{ old('role', $u->role) }}' }">
    <form method="post" action="{{ $u->exists ? route('users.update', $u) : route('users.store') }}">@csrf @if ($u->exists) @method('put') @endif
      <div class="fg"><label class="label">Nama pengguna (untuk login)</label><input name="username" value="{{ old('username', $u->username) }}" class="input" required></div>
      <div class="fg"><label class="label">Nama lengkap</label><input name="nama" value="{{ old('nama', $u->nama) }}" class="input" required></div>
      <div class="fg"><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $u->email) }}" class="input"></div>
      <div class="fg"><label class="label">Peran</label><select name="role" x-model="role" class="input">
        <option value="admin">Admin Keuangan — akses penuh</option><option value="ketua">Ketua — pantau & setujui</option><option value="prodi">Prodi — lihat data prodinya, usul RKAT</option></select></div>
      <div class="fg" x-show="role === 'prodi'"><label class="label">Prodi</label><select name="prodi_id" class="input"><option value="">— pilih —</option>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(old('prodi_id', $u->prodi_id) == $p->id)>{{ $p->kode }} — {{ $p->nama }}</option>@endforeach</select></div>
      @unless ($u->exists)<p class="hint mb-4">Kata sandi sementara dibuat otomatis dan ditampilkan sekali setelah disimpan.</p>@endunless
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('users.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
