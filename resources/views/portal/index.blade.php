<x-app title="Tagihan Saya">
  <div class="card card-body bg-gradient-to-br from-brand-600 to-brand-800 text-white border-0">
    <div class="text-sm text-white/80">Selamat datang,</div>
    <div class="text-2xl font-bold text-white">{{ $m->nama }}</div>
    <div class="text-sm text-white/80">{{ $m->nim }} · {{ $m->prodi->nama }} · Angkatan {{ $m->angkatan }}</div>
    <div class="grid sm:grid-cols-3 gap-4 mt-6">
      <div class="rounded-xl bg-white/10 p-4"><div class="text-xs text-white/70">Sisa yang harus dibayar</div><div class="text-2xl font-bold">{{ rupiah($sum['sisa']) }}</div></div>
      <div class="rounded-xl bg-white/10 p-4"><div class="text-xs text-white/70">Sudah dibayar</div><div class="text-2xl font-bold">{{ rupiah($sum['bayar']) }}</div>
        <div class="h-1.5 mt-2 rounded-full bg-white/20"><div class="h-full rounded-full bg-white" style="width: {{ min(100, pct($sum['bayar'], $sum['tagihan'])) }}%"></div></div></div>
      <div class="rounded-xl bg-white/10 p-4"><div class="text-xs text-white/70">Jatuh tempo terdekat</div>
        <div class="text-2xl font-bold">{{ $next ? tgl($next->jatuh_tempo) : '—' }}</div><div class="text-xs text-white/70">{{ $next ? $next->jenisBiaya->nama . ' · ' . rupiah($next->sisa) : 'Semua tagihan lunas 🎉' }}</div></div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Rincian tagihan</div></div>
    <div class="divide-y divide-slate-100 dark:divide-slate-800">
      @forelse ($tagihan as $t)
        <div class="px-5 py-4" x-data="{ o: false }">
          <div class="flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-0"><div class="font-semibold">{{ $t->jenisBiaya->nama }}</div><div class="text-xs text-slate-500">{{ $t->periode }} · jatuh tempo {{ tgl($t->jatuh_tempo) }}@if ($t->potongan) · potongan {{ rupiah($t->potongan) }} ({{ $t->ket_potongan }})@endif</div></div>
            <div class="text-right"><div class="font-semibold tabular-nums">{{ rupiah($t->sisa) }}</div><div class="text-xs text-slate-500">dari {{ rupiah($t->jumlah) }}</div></div>
            <x-status :s="$t->status" />
            @if (!empty($cicilan[$t->id]))<button class="btn btn-sm" @click="o=!o">Cicilan</button>@endif
          </div>
          <x-meter :value="$t->persen" class="mt-3" />
          @if (!empty($cicilan[$t->id]))
            <div x-show="o" x-cloak class="mt-3 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden"><table class="tbl">
              <thead><tr><th>Cicilan</th><th>Jatuh tempo</th><th class="num">Jumlah</th><th class="num">Sisa</th><th>Status</th></tr></thead>
              <tbody>@foreach ($cicilan[$t->id] as $c)<tr><td>ke-{{ $c->urutan }}</td><td>{{ tgl($c->jatuh_tempo) }}</td><td class="num">{{ rupiah($c->jumlah) }}</td><td class="num">{{ rupiah($c->sisa) }}</td><td><x-status :s="$c->telat ? 'telat' : $c->status" /></td></tr>@endforeach</tbody>
            </table></div>
          @endif
        </div>
      @empty
        <x-empty icon="check" text="Belum ada tagihan." />
      @endforelse
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Riwayat pembayaran</div></div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Kuitansi</th><th>Tanggal</th><th>Untuk</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
      <tbody>@forelse ($bayar as $y)
        <tr><td class="font-semibold">{{ $y->no_kuitansi }}</td><td>{{ tgl($y->tanggal) }}</td><td>{{ $y->tagihan->jenisBiaya->nama }}</td><td class="num">{{ rupiah($y->jumlah) }}</td><td><x-status :s="$y->status" /></td>
          <td class="text-right"><a class="btn btn-sm" href="{{ route('pembayaran.kuitansi', $y) }}"><x-icon name="printer" class="w-4 h-4" /> Kuitansi</a></td></tr>
      @empty<tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr>@endforelse</tbody>
    </table></div>
  </div>
</x-app>
