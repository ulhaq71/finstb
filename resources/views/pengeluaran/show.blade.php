<x-app :title="'Pengeluaran ' . $p->no_bukti">
  @php($u = auth()->user()) @php($admin = $u->hasRole('admin'))
  <div class="flex flex-wrap gap-2 no-print"><a href="{{ route('pengeluaran.index') }}" class="btn">← Daftar pengeluaran</a><div class="flex-1"></div><button class="btn" data-print><x-icon name="printer" class="w-4 h-4" /> Cetak</button></div>

  {{-- Stepper status --}}
  @php($steps = ['diajukan' => 'Diajukan', 'diverifikasi' => 'Diverifikasi', 'disetujui' => 'Disetujui', 'dibayar' => 'Dibayar'])
  @php($idx = array_search($p->status, array_keys($steps), true))
  <div class="card card-body">
    @if (in_array($p->status, ['ditolak', 'batal'], true))
      <div class="flex items-center gap-3"><x-status :s="$p->status" /><span class="text-sm">{{ $p->status === 'ditolak' ? 'Ditolak: ' . $p->alasan_tolak : 'Pengajuan dibatalkan.' }}</span></div>
    @else
      <ol class="grid grid-cols-4 gap-2">
        @foreach ($steps as $k => $l)
          <li class="flex flex-col items-center text-center gap-1">
            <span class="grid place-items-center w-9 h-9 rounded-full text-sm font-bold {{ $loop->index <= $idx ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-400 dark:bg-slate-800' }}">@if ($loop->index <= $idx)<x-icon name="check" class="w-4 h-4" />@else{{ $loop->iteration }}@endif</span>
            <span class="text-sm font-medium">{{ $l }}</span>
            <span class="text-xs text-slate-500">
              @switch($k)
                @case('diajukan') {{ $p->pengaju->nama ?? '' }} · {{ tgl($p->created_at) }} @break
                @case('diverifikasi') {{ $p->verifikator->nama ?? '' }} {{ $p->verif_at ? '· ' . tgl($p->verif_at) : '' }} @break
                @case('disetujui') {{ $p->penyetuju->nama ?? ($p->jumlah > $batas ? 'oleh Ketua' : 'oleh Admin') }} {{ $p->setuju_at ? '· ' . tgl($p->setuju_at) : '' }} @break
                @case('dibayar') {{ $p->pembayar->nama ?? '' }} {{ $p->tanggal_bayar ? '· ' . tgl($p->tanggal_bayar) : '' }} @break
              @endswitch
            </span>
          </li>
        @endforeach
      </ol>
    @endif
  </div>

  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body lg:col-span-2">
      <div class="text-sm text-slate-500">{{ $p->no_bukti }} · {{ tgl_panjang($p->tanggal) }}</div>
      <div class="text-xl font-bold mt-1">{{ $p->uraian }}</div>
      <div class="text-3xl font-bold text-brand-700 dark:text-brand-300 mt-3">{{ rupiah($p->jumlah) }}</div>
      <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm mt-5">
        <div><dt class="text-slate-500">Unit kerja</dt><dd>{{ $p->unit->label() }}</dd></div>
        <div><dt class="text-slate-500">Akun</dt><dd>{{ $p->akun->label() }}</dd></div>
        <div><dt class="text-slate-500">Sumber dana</dt><dd>{{ $p->sumberDana->label() }}</dd></div>
        <div><dt class="text-slate-500">Penerima</dt><dd>{{ $p->penerima ?: '-' }}</dd></div>
        <div><dt class="text-slate-500">Lampiran</dt><dd>@if ($p->lampiran)<a href="{{ route('pengeluaran.lampiran', $p) }}"><x-icon name="download" class="w-4 h-4 inline" /> {{ $p->lampiran_nama }}</a>@else - @endif</dd></div>
      </dl>
    </div>
    <div class="card card-body">
      <h3 class="card-title mb-3">Pagu RKAT {{ $p->tanggal->format('Y') }}</h3>
      @if ($pagu === null)
        <p class="text-sm text-amber-700">Belum ada pagu pada RKAT yang disahkan untuk unit dan akun ini.</p>
      @else
        <dl class="text-sm space-y-2">
          <div class="flex justify-between"><dt class="text-slate-500">Pagu</dt><dd>{{ rupiah($pagu) }}</dd></div>
          <div class="flex justify-between"><dt class="text-slate-500">Terpakai (termasuk ini)</dt><dd>{{ rupiah($terpakai) }}</dd></div>
          <div class="flex justify-between font-semibold"><dt>Sisa</dt><dd class="{{ $pagu - $terpakai < 0 ? 'text-red-600' : '' }}">{{ rupiah($pagu - $terpakai) }}</dd></div>
        </dl>
        <x-meter :value="$terpakai" :max="$pagu" class="mt-3" :tone="$terpakai > $pagu ? 'bg-red-500' : ($terpakai / max(1, $pagu) > .8 ? 'bg-amber-500' : 'bg-sky-500')" />
      @endif
    </div>
  </div>

  <div class="card card-body no-print space-y-4">
    <h3 class="card-title">Tindakan</h3>
    <div class="flex flex-wrap gap-3 items-end">
      @if ($admin && $p->status === 'diajukan')
        <form method="post" action="{{ route('pengeluaran.transisi', [$p, 'verifikasi']) }}">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4" /> Verifikasi</button></form>
      @endif
      @if ($p->status === 'diverifikasi' && $bisaSetujui)
        <form method="post" action="{{ route('pengeluaran.transisi', [$p, 'setujui']) }}" data-confirm="Setujui pengeluaran {{ rupiah($p->jumlah) }}?">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4" /> Setujui</button></form>
      @elseif ($p->status === 'diverifikasi')
        <span class="text-sm text-slate-500">Menunggu persetujuan {{ $p->jumlah > $batas ? 'Ketua' : 'Admin Keuangan' }}.</span>
      @endif
      @if ($admin && $p->status === 'disetujui')
        <form method="post" action="{{ route('pengeluaran.transisi', [$p, 'bayar']) }}" class="flex gap-2 items-end">@csrf
          <div><label class="label">Tanggal dibayar</label><input type="date" name="tanggal_bayar" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="input"></div>
          @php($kasDef = setting('coa_kas_keluar'))
          <div><label class="label">Dibayar dari (kas/bank)</label><select name="kas_coa_id" class="input">@foreach (\App\Services\Akuntansi::pilihan(['aset']) as $c)<option value="{{ $c->id }}" @selected($c->kode === $kasDef)>{{ $c->label() }}</option>@endforeach</select></div>
          <button class="btn-primary"><x-icon name="cash" class="w-4 h-4" /> Catat dibayar</button></form>
      @endif
      @if (($p->status === 'diajukan' && $admin) || ($p->status === 'diverifikasi' && $bisaSetujui))
        <form method="post" action="{{ route('pengeluaran.transisi', [$p, 'tolak']) }}" class="flex gap-2 items-end">@csrf
          <div><label class="label">Alasan penolakan</label><input name="alasan" minlength="5" class="input w-64" required></div><button class="btn-danger">Tolak</button></form>
      @endif
      @if (in_array($p->status, ['diajukan', 'diverifikasi'], true) && ($admin || $p->pengaju_id === $u->id))
        <form method="post" action="{{ route('pengeluaran.transisi', [$p, 'batal']) }}" data-confirm="Batalkan pengajuan ini?">@csrf<button class="btn-danger">Batalkan pengajuan</button></form>
      @endif
    </div>
    @if (($admin || $p->pengaju_id === $u->id) && !in_array($p->status, ['dibayar', 'ditolak', 'batal'], true))
      <form method="post" enctype="multipart/form-data" action="{{ route('pengeluaran.transisi', [$p, 'lampiran']) }}" class="flex gap-2 items-center border-t border-slate-100 dark:border-slate-800 pt-4">@csrf
        <span class="text-sm">{{ $p->lampiran ? 'Ganti' : 'Unggah' }} lampiran:</span><input type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png" required class="text-sm"><button class="btn btn-sm">Unggah</button></form>
    @endif
  </div>
</x-app>
