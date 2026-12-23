<x-app :title="$p->exists ? 'Ubah Pengumuman' : 'Buat Pengumuman'">
  <div class="card card-body max-w-2xl">
    <form method="post" action="{{ $p->exists ? route('pengumuman.update', $p) : route('pengumuman.store') }}">@csrf @if ($p->exists) @method('put') @endif
      <div class="fg"><label class="label">Judul</label><input name="judul" value="{{ old('judul', $p->judul) }}" class="input" required maxlength="150"></div>
      <div class="fg"><label class="label">Isi</label><textarea name="isi" rows="3" class="input" required maxlength="1000">{{ old('isi', $p->isi) }}</textarea></div>
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="fg"><label class="label">Jenis</label><select name="tipe" class="input">@foreach (['info' => 'Info', 'penting' => 'Penting', 'sukses' => 'Kabar baik'] as $k => $v)<option value="{{ $k }}" @selected(old('tipe', $p->tipe) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Mulai</label><input type="date" name="mulai" value="{{ old('mulai', $p->mulai?->toDateString()) }}" class="input"></div>
        <div class="fg"><label class="label">Selesai</label><input type="date" name="selesai" value="{{ old('selesai', $p->selesai?->toDateString()) }}" class="input"></div>
      </div>
      <div class="fg"><label class="label">Untuk peran <span class="font-normal text-slate-400">(kosong = semua)</span></label>
        <div class="flex flex-wrap gap-4">@foreach ($roles as $k => $v)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $k }}" class="rounded text-brand-600" @checked(in_array($k, old('roles', $p->roles ?? []), true))> {{ $v }}</label>@endforeach</div></div>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('pengumuman.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
