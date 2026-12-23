<x-app title="Detail Tagihan">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="flex flex-wrap gap-2 no-print">
    <a class="btn" href="{{ route('tagihan.index') }}">← Daftar tagihan</a>
    <div class="flex-1"></div>
    @if ($admin && $t->terbuka)<a class="btn-primary" href="{{ route('pembayaran.create', ['tagihan' => $t->id]) }}"><x-icon name="cash" class="w-4 h-4" /> Catat pembayaran</a>@endif
    @if ($admin && $t->status === 'belum')
      <form method="post" action="{{ route('tagihan.batal', $t) }}" data-confirm="Batalkan tagihan ini?">@csrf<button class="btn-danger">Batalkan tagihan</button></form>
    @endif
  </div>

  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body lg:col-span-2">
      <div class="flex items-start justify-between gap-3">
        <div><div class="text-sm text-slate-500">{{ $t->jenisBiaya->nama }} · {{ $t->periode }}</div>
          <a href="{{ route('mahasiswa.show', $t->mahasiswa) }}" class="text-xl font-bold">{{ $t->mahasiswa->nama }}</a>
          <div class="text-sm text-slate-500">{{ $t->mahasiswa->nim }} · {{ $t->mahasiswa->prodi->nama }}</div></div>
        <x-status :s="$t->status" />
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6">
        @if ($t->potongan)<div><div class="text-xs text-slate-500">Nominal awal</div><div class="font-semibold">{{ rupiah($t->jumlah_awal) }}</div></div>
          <div><div class="text-xs text-slate-500">Potongan</div><div class="font-semibold text-brand-700">− {{ rupiah($t->potongan) }}</div><div class="text-xs text-slate-500">{{ $t->ket_potongan }}</div></div>@endif
        <div><div class="text-xs text-slate-500">Tagihan bersih</div><div class="font-semibold">{{ rupiah($t->jumlah) }}</div></div>
        <div><div class="text-xs text-slate-500">Terbayar</div><div class="font-semibold">{{ rupiah($t->terbayar) }}</div></div>
        <div><div class="text-xs text-slate-500">Sisa</div><div class="font-semibold text-lg">{{ rupiah($t->sisa) }}</div></div>
        <div><div class="text-xs text-slate-500">Jatuh tempo</div><div class="font-semibold">{{ tgl($t->jatuh_tempo) }}</div></div>
      </div>
      <div class="mt-5 flex items-center gap-3"><x-meter :value="$t->persen" class="!h-3" /><span class="text-sm font-semibold">{{ $t->persen }}%</span></div>
    </div>

    <div class="card card-body">
      <h3 class="card-title mb-3">Beasiswa / potongan</h3>
      @if ($admin && !$cic && $t->terbuka)
        <form method="post" action="{{ route('tagihan.potongan', $t) }}" data-confirm="Terapkan potongan pada tagihan ini?" x-data="{ b: '0' }">@csrf
          <div class="fg"><label class="label">Pilih beasiswa</label><select name="beasiswa_id" x-model="b" class="input"><option value="0">— potongan manual —</option>
            @foreach ($beasiswa as $b)<option value="{{ $b->id }}">{{ $b->label() }}</option>@endforeach</select></div>
          <div x-show="b === '0'">
            <div class="fg"><label class="label">Nominal (Rp)</label><input name="nominal" data-rupiah inputmode="numeric" class="input"></div>
            <div class="fg"><label class="label">Keterangan</label><input name="ket" maxlength="60" class="input" placeholder="mis. keringanan kampus"></div>
          </div>
          <button class="btn-primary">Terapkan potongan</button>
        </form>
      @elseif ($cic)
        <p class="text-sm text-slate-500">Hapus jadwal cicilan terlebih dahulu untuk mengubah potongan.</p>
      @else
        <p class="text-sm text-slate-500">Potongan tidak dapat diberikan pada tagihan berstatus {{ $t->status }}.</p>
      @endif
      @if ($admin && $t->potongan > 0 && !$cic && $t->status !== 'batal')
        <form method="post" action="{{ route('tagihan.potongan.cabut', $t) }}" data-confirm="Cabut semua potongan dan kembalikan nominal awal?" class="mt-3">@csrf @method('delete')
          <button class="btn-danger btn-sm">Cabut semua potongan</button></form>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><div class="card-title">Jadwal cicilan</div><div class="card-sub">Pembayaran otomatis dialokasikan ke cicilan terlama lebih dulu.</div></div>
      @if ($admin && $cic)<form method="post" action="{{ route('tagihan.cicilan.hapus', $t) }}" data-confirm="Hapus seluruh jadwal cicilan? Pembayaran yang sudah masuk tidak terpengaruh.">@csrf @method('delete')<button class="btn-danger btn-sm">Hapus jadwal</button></form>@endif</div>
    @if ($cic)
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Cicilan</th><th>Jatuh tempo</th><th class="num">Jumlah</th><th class="num">Terbayar</th><th class="num">Sisa</th><th>Status</th></tr></thead>
        <tbody>@foreach ($cic as $c)
          <tr><td>ke-{{ $c->urutan }}</td><td>{{ tgl($c->jatuh_tempo) }} @if ($c->telat)<x-status s="telat" />@endif</td><td class="num">{{ rupiah($c->jumlah) }}</td>
            <td class="num">{{ rupiah($c->bayar) }}</td><td class="num">{{ rupiah($c->sisa) }}</td><td><x-status :s="$c->status" /></td></tr>
        @endforeach</tbody>
      </table></div>
    @elseif ($admin && $t->terbuka && $t->jumlah > 0)
      <form method="post" action="{{ route('tagihan.cicilan', $t) }}" class="px-5 pb-5 flex flex-wrap items-end gap-4">@csrf
        <div><label class="label">Jumlah cicilan (2–12)</label><input type="number" name="n" min="2" max="12" value="4" class="input w-32" required></div>
        <div><label class="label">Cicilan pertama</label><input type="date" name="pertama" value="{{ $t->jatuh_tempo->toDateString() }}" class="input" required></div>
        <div><label class="label">Jarak (bulan)</label><input type="number" name="interval" min="1" max="6" value="1" class="input w-28" required></div>
        <button class="btn-primary">Buat jadwal cicilan</button>
      </form>
    @else
      <div class="px-5 pb-5 text-sm text-slate-500">Belum ada jadwal cicilan.</div>
    @endif
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Riwayat pembayaran</div></div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>No. kuitansi</th><th>Tanggal</th><th>Metode</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($bayar as $y)
          <tr><td class="font-semibold">{{ $y->no_kuitansi }}</td><td>{{ tgl($y->tanggal) }}</td><td>{{ $y->metode }}</td><td class="num">{{ rupiah($y->jumlah) }}</td><td><x-status :s="$y->status" /></td>
            <td class="text-right"><a class="btn btn-sm" href="{{ route('pembayaran.kuitansi', $y) }}">Kuitansi</a></td></tr>
        @empty
          <tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</x-app>
