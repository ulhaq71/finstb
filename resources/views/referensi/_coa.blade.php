<div class="grid gap-4 xl:grid-cols-3">
  <div class="card card-body xl:col-span-2 text-sm text-slate-600 dark:text-slate-300">
    <p><b>Bagan akun</b> dipakai oleh Jurnal Umum, Buku Besar, Neraca, dan Laba Rugi. Akun <b>induk</b> (tidak bisa diposting) menjadi judul kelompok di laporan.
      Kategori ditentukan dari digit pertama kode: 1 aset, 2 kewajiban, 3 aset bersih, 4 pendapatan, 5 beban, 6–9 pendapatan/beban di luar usaha (menurut saldo normal).</p>
  </div>
  @if ($admin)
    <form method="post" action="{{ route('referensi.coa.impor') }}" enctype="multipart/form-data" class="card card-body">@csrf
      <div class="card-title mb-1">Impor dari Excel</div>
      <p class="hint mb-2">Kolom: No Coa · Nama Perkiraan · Normal (D/K) · Pos (Y/N) · Anggaran. Sheet bernama “COAkun” otomatis dipilih. Kode yang sudah ada diperbarui.</p>
      <div class="flex gap-2"><input type="file" name="berkas" accept=".xls,.xlsx,.csv" class="input text-sm" required><button class="btn-primary">Impor</button></div>
    </form>
  @endif
</div>

@if ($admin)
  <form method="post" action="{{ route('referensi.store', 'coa') }}" class="card card-body flex flex-wrap items-end gap-3">@csrf
    <div><label class="label">Kode</label><input name="kode" class="input w-28" required placeholder="5068"></div>
    <div class="flex-1 min-w-48"><label class="label">Nama perkiraan</label><input name="nama" class="input" required></div>
    <div><label class="label">Saldo normal</label><select name="normal" class="input"><option value="D">Debit</option><option value="K">Kredit</option></select></div>
    <div><label class="label">Anggaran/tahun</label><input name="anggaran" class="input w-40" data-rupiah placeholder="0"></div>
    <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="postable" value="1" checked class="rounded text-brand-600"> Bisa diposting</label>
    <button class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah</button>
  </form>
@endif

<div class="card"><div class="overflow-x-auto"><table class="tbl">
  <thead><tr><th>Kode</th><th>Nama perkiraan</th><th>Normal</th><th>Kategori</th><th class="num">Anggaran/tahun</th><th>Status</th>@if ($admin)<th></th>@endif</tr></thead>
  <tbody>@foreach ($coa as $x)
    <tr x-data="{ e: false }" class="{{ $x->postable ? '' : 'bg-slate-50 dark:bg-slate-800/40' }}">
      <td class="font-mono {{ $x->postable ? 'pl-8' : 'font-bold' }}">{{ $x->kode }}</td>
      <td><span x-show="!e" class="{{ $x->postable ? '' : 'font-semibold' }}">{{ $x->nama }}</span>
        @if ($admin)<form x-show="e" x-cloak method="post" action="{{ route('referensi.update', ['coa', $x->id]) }}" class="flex flex-wrap gap-2 items-center">@csrf @method('put')
          <input name="kode" value="{{ $x->kode }}" class="input w-24 py-1"><input name="nama" value="{{ $x->nama }}" class="input py-1 flex-1 min-w-48">
          <select name="normal" class="input py-1 w-24"><option value="D" @selected($x->normal === 'D')>Debit</option><option value="K" @selected($x->normal === 'K')>Kredit</option></select>
          <input name="anggaran" value="{{ $x->anggaran ? number_format($x->anggaran, 0, ',', '.') : '' }}" data-rupiah class="input py-1 w-36" placeholder="Anggaran">
          <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="postable" value="1" @checked($x->postable) class="rounded text-brand-600"> Posting</label>
          <label class="flex items-center gap-1 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" @checked($x->aktif) class="rounded text-brand-600"> Aktif</label>
          <button class="btn-primary btn-sm">Simpan</button></form>@endif</td>
      <td>{{ $x->normal === 'D' ? 'Debit' : 'Kredit' }}</td>
      <td class="text-sm text-slate-500">{{ \App\Services\Akuntansi::KATEGORI[$x->kategori] ?? $x->kategori }}{{ $x->postable ? '' : ' · induk' }}</td>
      <td class="num">{{ $x->anggaran ? rupiah($x->anggaran) : '' }}</td>
      <td><x-status :s="$x->aktif ? 'aktif' : 'nonaktif'" /></td>
      @if ($admin)<td class="text-right"><button type="button" class="btn btn-sm" @click="e=!e" x-text="e ? 'Tutup' : 'Ubah'"></button></td>@endif
    </tr>
  @endforeach</tbody>
</table></div></div>
