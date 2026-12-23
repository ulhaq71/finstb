<x-app title="Catat Pembayaran">
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body">
      <div class="text-sm text-slate-500">Mahasiswa</div>
      <div class="font-semibold text-lg">{{ $t->mahasiswa->nama }}</div>
      <div class="text-sm text-slate-500 mb-4">{{ $t->mahasiswa->nim }} · {{ $t->mahasiswa->prodi->kode }}</div>
      <dl class="text-sm space-y-2">
        <div class="flex justify-between"><dt class="text-slate-500">Tagihan</dt><dd>{{ $t->jenisBiaya->nama }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Periode</dt><dd>{{ $t->periode }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd>{{ rupiah($t->jumlah) }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Sudah dibayar</dt><dd>{{ rupiah($t->terbayar) }}</dd></div>
        <div class="flex justify-between text-base font-semibold"><dt>Sisa</dt><dd>{{ rupiah($t->sisa) }}</dd></div>
      </dl>
      <x-meter :value="$t->persen" class="mt-4" />
    </div>
    <div class="card card-body lg:col-span-2">
      @if (!$t->terbuka)
        <div class="rounded-xl bg-amber-50 text-amber-900 p-4 text-sm">Tagihan berstatus {{ $t->status }} dan tidak dapat dibayar.</div>
      @else
        <form method="post" action="{{ route('pembayaran.store') }}" class="max-w-lg">@csrf <input type="hidden" name="tagihan_id" value="{{ $t->id }}">
          <div class="fg"><label class="label">Jumlah bayar (Rp)</label>
            <input name="jumlah" x-ref="j" value="{{ old('jumlah', $t->sisa) }}" data-rupiah inputmode="numeric" class="input text-lg font-semibold" required>
            <div class="flex gap-2 mt-2" x-data>
              <button type="button" class="btn btn-sm" @click="document.querySelector('[name=jumlah]').value='{{ number_format($t->sisa, 0, ',', '.') }}'">Lunasi ({{ rupiah($t->sisa) }})</button>
              @if ($next && $next->sisa < $t->sisa)<button type="button" class="btn btn-sm" @click="document.querySelector('[name=jumlah]').value='{{ number_format($next->sisa, 0, ',', '.') }}'">Cicilan ke-{{ $next->urutan }} ({{ rupiah($next->sisa) }})</button>@endif
            </div></div>
          <div class="grid grid-cols-2 gap-4">
            <div class="fg"><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="input" required></div>
            <div class="fg"><label class="label">Metode</label><select name="metode" class="input">@foreach (\App\Models\Pembayaran::METODE as $mm)<option @selected(old('metode') === $mm)>{{ $mm }}</option>@endforeach</select></div>
          </div>
          <div class="fg"><label class="label">Catatan (opsional)</label><input name="catatan" value="{{ old('catatan') }}" maxlength="255" class="input" placeholder="mis. no. referensi transfer"></div>
          <div class="flex gap-2"><button class="btn-primary">Simpan & buat kuitansi</button><a href="{{ route('pembayaran.create') }}" class="btn">Batal</a></div>
        </form>
      @endif
    </div>
  </div>
</x-app>
