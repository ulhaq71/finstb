<x-app :title="$p->exists ? 'Ubah Halaman' : 'Buat Halaman'">
  <form method="post" action="{{ $p->exists ? route('halaman.update', $p) : route('halaman.store') }}" class="grid gap-6 xl:grid-cols-3" x-data="{ md: @js(old('konten', $p->konten ?? '')) }">@csrf @if ($p->exists) @method('put') @endif
    <div class="card card-body xl:col-span-2">
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="fg sm:col-span-2"><label class="label">Judul</label><input name="judul" value="{{ old('judul', $p->judul) }}" class="input" required></div>
        <div class="fg"><label class="label">Alamat (slug)</label><input name="slug" value="{{ old('slug', $p->slug) }}" class="input" placeholder="otomatis dari judul"></div>
      </div>
      <div class="fg"><label class="label">Isi (Markdown)</label>
        <textarea name="konten" x-model="md" rows="20" class="input font-mono text-sm"></textarea>
        <p class="hint">Format: <code># Judul</code>, <code>**tebal**</code>, <code>- daftar</code>, <code>[tautan](https://…)</code>, tabel <code>| a | b |</code>. HTML tidak diizinkan demi keamanan.</p></div>
    </div>
    <div class="space-y-6">
      <div class="card card-body">
        <label class="label">Tampil untuk peran <span class="font-normal text-slate-400">(kosong = semua)</span></label>
        <div class="space-y-2 mb-4">@foreach ($roles as $k => $v)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $k }}" class="rounded text-brand-600" @checked(in_array($k, old('roles', $p->roles ?? []), true))> {{ $v }}</label>@endforeach</div>
        <label class="flex items-center gap-2 text-sm mb-4"><input type="checkbox" name="aktif" value="1" class="rounded text-brand-600" @checked(old('aktif', $p->aktif))> Aktif</label>
        @unless ($p->exists)
          <div x-data="{ t: true }" class="border-t border-slate-100 dark:border-slate-800 pt-4 mb-4">
            <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" name="tambah_menu" value="1" x-model="t" class="rounded text-brand-600"> Langsung tambahkan ke menu</label>
            <select name="grup" x-show="t" class="input">@foreach (\App\Models\Menu::whereNull('parent_id')->orderBy('urutan')->get() as $g)<option value="{{ $g->id }}">{{ $g->label }}</option>@endforeach</select>
          </div>
        @endunless
        <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('halaman.index') }}" class="btn">Batal</a></div>
      </div>
      <div class="card card-body text-sm text-slate-500">
        <b class="text-slate-700 dark:text-slate-200">Contoh isi:</b>
<pre class="mt-2 whitespace-pre-wrap font-mono text-xs bg-slate-50 dark:bg-slate-800 p-3 rounded-lg">## Rekening Pembayaran
Transfer ke **Bank Contoh**
no. rek **123-456-7890**
a.n. Yayasan Kampus.

- Simpan bukti transfer
- Kirim ke WA keuangan</pre>
      </div>
    </div>
  </form>
</x-app>
