<x-app title="Ajukan Pengeluaran">
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body lg:col-span-2">
      <form method="post" enctype="multipart/form-data" action="{{ route('pengeluaran.store') }}">@csrf
        <div class="grid sm:grid-cols-3 gap-4">
          <div class="fg"><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required></div>
          <div class="fg"><label class="label">Unit kerja</label><select name="unit_id" class="input" required>@foreach ($units as $x)<option value="{{ $x->id }}" @selected(old('unit_id') == $x->id)>{{ $x->label() }}</option>@endforeach</select></div>
          <div class="fg"><label class="label">Sumber dana</label><select name="sumber_dana_id" class="input" required>@foreach ($sumber as $s)<option value="{{ $s->id }}" @selected(old('sumber_dana_id') == $s->id)>{{ $s->label() }}</option>@endforeach</select></div>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
          <div class="fg sm:col-span-2"><label class="label">Akun belanja</label><select name="akun_id" class="input" required>
            @foreach ($akun as $g => $list)<optgroup label="{{ $g }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected(old('akun_id') == $a->id)>{{ $a->label() }}</option>@endforeach</optgroup>@endforeach</select></div>
          <div class="fg"><label class="label">Jumlah (Rp)</label><input name="jumlah" value="{{ old('jumlah') }}" data-rupiah inputmode="numeric" class="input" required></div>
        </div>
        <div class="fg"><label class="label">Uraian kegiatan / kebutuhan</label><input name="uraian" value="{{ old('uraian') }}" maxlength="255" class="input" required></div>
        <div class="grid sm:grid-cols-2 gap-4">
          <div class="fg"><label class="label">Penerima / vendor (opsional)</label><input name="penerima" value="{{ old('penerima') }}" maxlength="150" class="input"></div>
          <div class="fg"><label class="label">Lampiran bukti (PDF/JPG/PNG, maks. 3 MB)</label><input type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png" class="text-sm mt-1"></div>
        </div>
        <div class="flex gap-2"><button class="btn-primary">Ajukan</button><a href="{{ route('pengeluaran.index') }}" class="btn">Batal</a></div>
      </form>
    </div>
    <div class="card card-body text-sm space-y-4">
      <h3 class="card-title">Alur persetujuan</h3>
      <ol class="space-y-3">
        @foreach (['Diajukan' => 'oleh Admin atau Prodi', 'Diverifikasi' => 'oleh Admin Keuangan', 'Disetujui' => 's.d. ' . rupiah($batas) . ' oleh Admin; di atasnya oleh Ketua', 'Dibayar' => 'dicatat Admin, masuk realisasi belanja'] as $k => $v)
          <li class="flex gap-3"><span class="grid place-items-center w-6 h-6 rounded-full bg-brand-100 text-brand-700 dark:bg-brand-900 dark:text-brand-300 text-xs font-bold shrink-0">{{ $loop->iteration }}</span><div><b>{{ $k }}</b><div class="text-slate-500">{{ $v }}</div></div></li>
        @endforeach
      </ol>
      <p class="text-slate-500">Pengajuan dicek terhadap sisa pagu RKAT yang disahkan untuk unit dan akun yang dipilih.</p>
    </div>
  </div>
</x-app>
