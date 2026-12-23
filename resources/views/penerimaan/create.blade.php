<x-app title="Catat Penerimaan Lain">
  <div class="card card-body max-w-3xl">
    <form method="post" action="{{ route('penerimaan.store') }}">@csrf
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="fg"><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="input" required></div>
        <div class="fg"><label class="label">Unit kerja</label><select name="unit_id" class="input">@foreach ($units as $x)<option value="{{ $x->id }}" @selected(old('unit_id') == $x->id)>{{ $x->label() }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Sumber dana</label><select name="sumber_dana_id" class="input">@foreach ($sumber as $s)<option value="{{ $s->id }}" @selected(old('sumber_dana_id') == $s->id)>{{ $s->label() }}</option>@endforeach</select></div>
      </div>
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="fg sm:col-span-2"><label class="label">Akun pendapatan</label><select name="akun_id" class="input">@foreach ($akun as $g => $list)<optgroup label="{{ $g }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected(old('akun_id') == $a->id)>{{ $a->label() }}</option>@endforeach</optgroup>@endforeach</select></div>
        @php($kasDef = setting('coa_kas_masuk'))
        <div class="fg"><label class="label">Diterima di (kas/bank)</label><select name="kas_coa_id" class="input">@foreach ($kas as $c)<option value="{{ $c->id }}" @selected((string) old('kas_coa_id') === (string) $c->id || (!old('kas_coa_id') && $c->kode === $kasDef))>{{ $c->label() }}</option>@endforeach</select></div>
        <div class="fg"><label class="label">Jumlah (Rp)</label><input name="jumlah" value="{{ old('jumlah') }}" data-rupiah inputmode="numeric" class="input" required></div>
      </div>
      <div class="fg"><label class="label">Uraian</label><input name="uraian" value="{{ old('uraian') }}" maxlength="255" class="input" required placeholder="mis. Bantuan operasional yayasan semester ganjil"></div>
      <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('penerimaan.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
