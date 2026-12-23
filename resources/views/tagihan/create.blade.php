<x-app title="Buat Tagihan Massal">
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body lg:col-span-2" x-data="{ nominal: '' }">
      <form method="post" action="{{ route('tagihan.store') }}" data-confirm="Buat tagihan untuk semua mahasiswa aktif yang sesuai?">@csrf
        <div class="fg"><label class="label">Jenis biaya</label>
          <select name="biaya_id" class="input" required @change="let o=$event.target.selectedOptions[0]; if(o.dataset.nom>0){ $refs.jml.value=new Intl.NumberFormat('id-ID').format(o.dataset.nom) }">
            <option value="">— pilih —</option>
            @foreach ($biaya as $b)<option value="{{ $b->id }}" data-nom="{{ $b->nominal_default }}" @selected(old('biaya_id') == $b->id)>{{ $b->kode }} — {{ $b->nama }} ({{ rupiah($b->nominal_default) }})</option>@endforeach
          </select></div>
        <div class="grid sm:grid-cols-3 gap-4">
          <div class="fg"><label class="label">Periode</label><input name="periode" value="{{ old('periode', now()->year . '/' . (now()->year + 1) . ' Ganjil') }}" class="input" required maxlength="30"></div>
          <div class="fg"><label class="label">Nominal (Rp)</label><input x-ref="jml" name="jumlah" value="{{ old('jumlah') }}" data-rupiah inputmode="numeric" class="input" required></div>
          <div class="fg"><label class="label">Jatuh tempo</label><input type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo') }}" class="input" required></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-6">
          <div class="fg"><label class="label">Program studi <span class="text-slate-400 font-normal">(kosongkan = semua)</span></label>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-2 max-h-56 overflow-y-auto">
              @foreach ($prodi as $p)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="prodi_id[]" value="{{ $p->id }}" class="rounded text-brand-600"> {{ $p->kode }} — {{ $p->nama }} <span class="ml-auto text-xs text-slate-500">{{ $p->mahasiswa_count }} aktif</span></label>@endforeach
            </div></div>
          <div class="fg"><label class="label">Angkatan <span class="text-slate-400 font-normal">(kosongkan = semua)</span></label>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 grid grid-cols-3 gap-2 max-h-56 overflow-y-auto">
              @foreach ($angkatan as $a)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="angkatan[]" value="{{ $a }}" class="rounded text-brand-600"> {{ $a }}</label>@endforeach
            </div></div>
        </div>
        <div class="flex gap-2"><button class="btn-primary">Buat tagihan</button><a href="{{ route('tagihan.index') }}" class="btn">Batal</a></div>
      </form>
    </div>
    <div class="card card-body text-sm space-y-3">
      <h3 class="card-title">Cara kerja</h3>
      <p class="flex gap-2"><x-icon name="check" class="w-5 h-5 text-brand-600" /> Tagihan dibuat untuk mahasiswa berstatus <b>aktif</b> sesuai filter.</p>
      <p class="flex gap-2"><x-icon name="check" class="w-5 h-5 text-brand-600" /> Tagihan dengan mahasiswa + biaya + periode yang sama otomatis dilewati, jadi aman dijalankan ulang.</p>
      <p class="flex gap-2"><x-icon name="gift" class="w-5 h-5 text-brand-600" /> Penerima beasiswa langsung mendapat potongan sesuai programnya.</p>
      <p class="flex gap-2"><x-icon name="calendar" class="w-5 h-5 text-brand-600" /> Cicilan bisa dibuat per tagihan dari halaman detail.</p>
    </div>
  </div>
</x-app>
