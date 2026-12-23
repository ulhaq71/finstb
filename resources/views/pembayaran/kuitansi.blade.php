<x-app title="Kuitansi">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="flex flex-wrap gap-2 no-print">
    <a class="btn" href="{{ auth()->user()->role === 'mahasiswa' ? route('portal.index') : url()->previous() }}">← Kembali</a>
    <div class="flex-1"></div>
    @if ($admin && $k->status === 'valid')<a class="btn" target="_blank" rel="noopener noreferrer" href="{{ route('wa.kuitansi', $k) }}"><x-icon name="chat" class="w-4 h-4" /> Kirim via WhatsApp</a>@endif
    <a class="btn" href="{{ route('pembayaran.cetak', [$k, 'pdf' => 1]) }}"><x-icon name="download" class="w-4 h-4" /> PDF</a>
    <a class="btn-primary" href="{{ route('pembayaran.cetak', $k) }}" target="_blank" rel="noopener"><x-icon name="printer" class="w-4 h-4" /> Cetak kuitansi</a>
  </div>

  <div class="card max-w-3xl mx-auto overflow-hidden relative print:shadow-none print:border-0">
    @if ($k->status === 'void')<div class="absolute inset-0 grid place-items-center pointer-events-none"><span class="text-7xl font-black text-red-500/20 -rotate-12">VOID</span></div>@endif
    <div class="flex items-center justify-between gap-4 p-6 bg-gradient-to-r from-brand-600 to-brand-800 text-white print:bg-none print:text-black print:border-b">
      <div class="flex items-center gap-3"><x-brand box="w-12 h-12 rounded-xl" icon="w-7 h-7" tone="soft" />
        <div><div class="text-lg font-bold">{{ setting('campus_name') }}</div><div class="text-sm opacity-80">{{ setting('alamat') ?: 'Kuitansi Pembayaran' }}</div></div></div>
      <div class="text-right"><div class="text-xs opacity-80">No. Kuitansi</div><div class="font-mono font-bold">{{ $k->no_kuitansi }}</div><div class="text-sm opacity-80">{{ tgl_panjang($k->tanggal) }}</div></div>
    </div>
    <div class="p-6 space-y-5">
      @if ($k->status === 'void')<div class="rounded-xl bg-red-50 text-red-900 p-3 text-sm"><b>DIBATALKAN (VOID)</b> — {{ $k->void_alasan }}</div>@endif
      <table class="w-full text-sm">
        <tr><td class="py-1.5 w-48 text-slate-500">Telah terima dari</td><td class="font-semibold">{{ $k->tagihan->mahasiswa->nama }} ({{ $k->tagihan->mahasiswa->nim }})</td></tr>
        <tr><td class="py-1.5 text-slate-500">Program studi</td><td>{{ $k->tagihan->mahasiswa->prodi->nama }}</td></tr>
        <tr><td class="py-1.5 text-slate-500">Untuk pembayaran</td><td>{{ $k->tagihan->jenisBiaya->nama }} — {{ $k->tagihan->periode }}</td></tr>
        <tr><td class="py-1.5 text-slate-500">Metode</td><td>{{ $k->metode }}{{ $k->catatan ? ' (' . $k->catatan . ')' : '' }}</td></tr>
        <tr><td class="py-1.5 text-slate-500">Terbilang</td><td class="italic capitalize">{{ terbilang((int) $k->jumlah) }} rupiah</td></tr>
        <tr><td class="py-1.5 text-slate-500">Sisa tagihan</td><td>{{ rupiah($k->tagihan->sisa) }}</td></tr>
      </table>
      <div class="rounded-2xl bg-brand-50 dark:bg-brand-900/30 px-6 py-4 text-3xl font-bold text-brand-800 dark:text-brand-200 inline-block">{{ rupiah($k->jumlah) }}</div>
      <div class="grid grid-cols-2 gap-6 pt-6 text-sm text-center">
        <div>Penyetor<div class="h-16"></div>( {{ $k->tagihan->mahasiswa->nama }} )</div>
        <div>Petugas Keuangan<div class="h-16"></div>( {{ $k->petugas->nama ?? '-' }} )</div>
      </div>
    </div>
  </div>

  @if ($admin && $k->status === 'valid')
    <div class="card card-body max-w-3xl mx-auto no-print">
      <h3 class="card-title mb-1">Void pembayaran</h3>
      <p class="card-sub mb-3">Pembayaran tidak dihapus, hanya dibatalkan dengan alasan. Saldo tagihan dikembalikan.</p>
      <form method="post" action="{{ route('pembayaran.void', $k) }}" data-confirm="Void pembayaran ini? Saldo tagihan akan dikembalikan." class="flex gap-2">@csrf
        <input name="alasan" class="input" required minlength="5" maxlength="255" placeholder="Alasan void (min. 5 karakter)"><button class="btn-danger">Void</button></form>
    </div>
  @endif
</x-app>
