<x-app :title="($it->exists ? 'Ubah' : 'Tambah') . ' Item RKAT ' . $d->tahun">
  <div class="card card-body max-w-4xl" x-data="{ mode: '{{ $it->exists ? 'bulan' : 'total' }}' }">
    <form method="post" action="{{ route('rka.item.save', $d) }}">@csrf <input type="hidden" name="id" value="{{ $it->id }}">
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="fg"><label class="label">Unit kerja</label><select name="unit_id" class="input" required>@foreach ($units as $x)<option value="{{ $x->id }}" @selected(old('unit_id', $it->unit_id) == $x->id)>{{ $x->label() }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Akun (kode rekening)</label><select name="akun_id" class="input" required>
          @foreach ($akun as $g => $list)<optgroup label="{{ $g }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected(old('akun_id', $it->akun_id) == $a->id)>{{ $a->label() }}</option>@endforeach</optgroup>@endforeach</select></div>
        <div class="fg"><label class="label">Sumber dana</label><select name="sumber_dana_id" class="input" required>@foreach ($sumber as $s)<option value="{{ $s->id }}" @selected(old('sumber_dana_id', $it->sumber_dana_id) == $s->id)>{{ $s->label() }}</option>@endforeach</select></div>
      </div>
      <div class="flex gap-2 mb-4">
        <button type="button" class="btn btn-sm" :class="mode === 'total' && '!bg-brand-600 !text-white'" @click="mode='total'">Isi total tahunan (dibagi rata)</button>
        <button type="button" class="btn btn-sm" :class="mode === 'bulan' && '!bg-brand-600 !text-white'" @click="mode='bulan'">Isi per bulan</button>
      </div>
      <div x-show="mode === 'total'" class="fg max-w-sm"><label class="label">Total tahunan (Rp)</label><input name="total" data-rupiah inputmode="numeric" class="input"><p class="hint">Dibagi rata ke 12 bulan; sisa pembulatan masuk Desember. Kosongkan semua kolom bulanan.</p></div>
      <div x-show="mode === 'bulan'" x-cloak class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3 mb-4">
        @for ($i = 1; $i <= 12; $i++)<div><label class="label">{{ bulan_nama($i, true) }}</label><input name="m{{ $i }}" value="{{ old('m' . $i, $it->{'m' . $i}) }}" data-rupiah inputmode="numeric" class="input"></div>@endfor
      </div>
      <div class="fg"><label class="label">Keterangan</label><input name="keterangan" value="{{ old('keterangan', $it->keterangan) }}" maxlength="255" class="input" placeholder="Rincian kegiatan / dasar perhitungan"></div>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('rka.show', $d) }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
