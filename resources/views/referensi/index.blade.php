<x-app title="Kode Rekening & Unit">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="flex gap-2">
    @foreach (['coa' => 'Kode akun (COA)', 'akun' => 'Akun anggaran (RKAT)', 'unit' => 'Unit kerja', 'sumber' => 'Sumber dana'] as $k => $l)
      <a href="{{ route('referensi.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'btn-primary' : 'btn' }}">{{ $l }}</a>
    @endforeach
  </div>

  @if ($tab === 'coa')
    @include('referensi._coa')
  @else
  @if ($admin)
    <form method="post" action="{{ route('referensi.store', $tab) }}" class="card card-body flex flex-wrap items-end gap-3">@csrf
      <div><label class="label">Kode</label><input name="kode" class="input w-32" required></div>
      <div class="flex-1 min-w-48"><label class="label">Nama</label><input name="nama" class="input" required></div>
      @if ($tab === 'akun')
        <div><label class="label">Jenis</label><select name="jenis" class="input"><option value="pendapatan">Pendapatan</option><option value="belanja">Belanja</option></select></div>
        <div><label class="label">Kelompok</label><input name="kelompok" class="input" placeholder="5.3 Operasional Umum" list="kelompok"></div>
        <datalist id="kelompok">@foreach ($akun->keys() as $g)<option value="{{ $g }}">@endforeach</datalist>
        <div><label class="label">Akun COA</label><select name="coa_id" class="input w-56"><option value="">—</option>@foreach ($coaPost as $c)<option value="{{ $c->id }}">{{ $c->label() }}</option>@endforeach</select></div>
      @endif
      <button class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah</button>
    </form>
  @endif

  @php($list = $tab === 'akun' ? $akun->flatten() : ($tab === 'unit' ? $unit : $sumber))
  <div class="card"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Kode</th><th>Nama</th>@if ($tab === 'akun')<th>Jenis</th><th>Kelompok</th><th>Akun COA (jurnal)</th>@endif @if ($tab === 'unit')<th>Prodi</th>@endif<th>Status</th>@if ($admin)<th></th>@endif</tr></thead>
    <tbody>@foreach ($list as $x)
      <tr x-data="{ e: false }">
        <td class="font-semibold font-mono">{{ $x->kode }}</td>
        <td><span x-show="!e">{{ $x->nama }}</span>
          @if ($admin)<form x-show="e" x-cloak method="post" action="{{ route('referensi.update', [$tab, $x->id]) }}" class="flex flex-wrap gap-2">@csrf @method('put')
            <input name="kode" value="{{ $x->kode }}" class="input w-28 py-1"><input name="nama" value="{{ $x->nama }}" class="input py-1 flex-1 min-w-48">
            @if ($tab === 'akun')<select name="jenis" class="input py-1 w-32"><option value="pendapatan" @selected($x->jenis === 'pendapatan')>Pendapatan</option><option value="belanja" @selected($x->jenis === 'belanja')>Belanja</option></select><input name="kelompok" value="{{ $x->kelompok }}" class="input py-1 w-48">
              <select name="coa_id" class="input py-1 w-64"><option value="">— akun COA —</option>@foreach ($coaPost as $c)<option value="{{ $c->id }}" @selected($x->coa_id === $c->id)>{{ $c->label() }}</option>@endforeach</select>@endif
            <label class="flex items-center gap-1 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" @checked($x->aktif) class="rounded text-brand-600"> Aktif</label>
            <button class="btn-primary btn-sm">Simpan</button></form>@endif</td>
        @if ($tab === 'akun')<td><span class="{{ $x->jenis === 'pendapatan' ? 'badge-info' : 'badge-warn' }}">{{ $x->jenis }}</span></td><td class="text-sm text-slate-500">{{ $x->kelompok }}</td>
          <td class="text-sm">@if ($x->coa)<span class="font-mono">{{ $x->coa->kode }}</span> {{ $x->coa->nama }}@else<span class="badge-warn">belum dipetakan</span>@endif</td>@endif
        @if ($tab === 'unit')<td>{{ $x->prodi->kode ?? '-' }}</td>@endif
        <td><x-status :s="$x->aktif ? 'aktif' : 'nonaktif'" /></td>
        @if ($admin)<td class="text-right"><button type="button" class="btn btn-sm" @click="e=!e" x-text="e ? 'Tutup' : 'Ubah'"></button></td>@endif
      </tr>
    @endforeach</tbody>
  </table></div></div>
  @endif
</x-app>
