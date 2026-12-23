<x-app :title="$m->nama">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="card card-body flex flex-wrap items-center gap-5">
    <div class="grid place-items-center w-16 h-16 rounded-2xl bg-brand-100 text-brand-800 dark:bg-brand-900 dark:text-brand-200 text-2xl font-bold">{{ mb_substr($m->nama, 0, 1) }}</div>
    <div class="flex-1 min-w-0">
      <div class="text-xl font-bold">{{ $m->nama }}</div>
      <div class="text-sm text-slate-500 flex flex-wrap gap-x-4 gap-y-1 mt-1"><span>NIM {{ $m->nim }}</span><span>{{ $m->prodi->nama }}</span><span>Angkatan {{ $m->angkatan }}</span><x-status :s="$m->status" /></div>
      <div class="text-sm text-slate-500 mt-1">{{ $m->hp ?: 'HP belum diisi' }} · {{ $m->email ?: 'email belum diisi' }} · Akun portal: {{ $m->user ? ($m->user->aktif ? 'aktif' : 'nonaktif') : 'belum ada' }}</div>
    </div>
    @if ($admin)
      <div class="flex flex-wrap gap-2">
        <a href="{{ route('mahasiswa.edit', $m) }}" class="btn"><x-icon name="pencil" class="w-4 h-4" /> Ubah</a>
        <form method="post" action="{{ route('mahasiswa.akun', $m) }}" data-confirm="{{ $m->user ? 'Reset kata sandi akun portal?' : 'Buat akun portal untuk mahasiswa ini?' }}">@csrf
          <button class="btn"><x-icon name="user" class="w-4 h-4" /> {{ $m->user ? 'Reset akun portal' : 'Buat akun portal' }}</button></form>
      </div>
    @endif
  </div>

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total tagihan" :value="rupiah($sum['tagihan'])" icon="file" tone="sky" />
    <x-stat label="Terbayar" :value="rupiah($sum['bayar'])" icon="cash" tone="brand"><div class="mt-2 flex items-center gap-2"><x-meter :value="$sum['bayar']" :max="$sum['tagihan']" class="w-28" /><span class="text-xs">{{ pct($sum['bayar'], $sum['tagihan']) }}%</span></div></x-stat>
    <x-stat label="Sisa tagihan" :value="rupiah($sum['sisa'])" :sub="$telat ? rupiah($telat) . ' sudah lewat jatuh tempo' : 'Tidak ada tunggakan'" icon="alert" :tone="$telat ? 'red' : 'slate'" />
    <x-stat label="Beasiswa / potongan" :value="rupiah($sum['potongan'])" :sub="$m->potongan->count() . ' program aktif'" icon="gift" tone="violet" />
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Tagihan</div></div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Biaya / periode</th><th>Jatuh tempo</th><th class="num">Tagihan</th><th class="num">Terbayar</th><th class="w-40">Progres</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($tagihan as $t)
          <tr><td>{{ $t->jenisBiaya->nama }}<div class="text-xs text-slate-500">{{ $t->periode }}</div></td><td>{{ tgl($t->jatuh_tempo) }}</td>
            <td class="num">{{ rupiah($t->jumlah) }}@if ($t->potongan)<div class="text-xs text-slate-500">potongan {{ rupiah($t->potongan) }}</div>@endif</td>
            <td class="num">{{ rupiah($t->terbayar) }}</td><td><x-meter :value="$t->persen" /></td><td><x-status :s="$t->status" /></td>
            <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('tagihan.show', $t) }}">Detail</a>
              @if ($admin && $t->terbuka)<a class="btn-primary btn-sm" href="{{ route('pembayaran.create', ['tagihan' => $t->id]) }}">Bayar</a>@endif</td></tr>
        @empty
          <tr><td colspan="7"><x-empty text="Belum ada tagihan." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
      <div class="card-head"><div class="card-title">Riwayat pembayaran</div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Kuitansi</th><th>Tanggal</th><th>Untuk</th><th>Metode</th><th class="num">Jumlah</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($bayar as $y)
            <tr><td><a href="{{ route('pembayaran.kuitansi', $y) }}" class="font-medium">{{ $y->no_kuitansi }}</a></td><td>{{ tgl($y->tanggal) }}</td>
              <td>{{ $y->tagihan->jenisBiaya->nama }}</td><td>{{ $y->metode }}</td><td class="num">{{ rupiah($y->jumlah) }}</td><td><x-status :s="$y->status" /></td></tr>
          @empty
            <tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">Beasiswa yang diterima</div></div>
      <ul class="px-5 pb-5 space-y-2 text-sm">
        @forelse ($m->potongan as $p)
          <li class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3"><b>{{ $p->beasiswa->label() }}</b><div class="text-xs text-slate-500">{{ $p->jenisBiaya->nama ?? 'Semua biaya' }} · {{ $p->periode ?? 'semua periode' }}</div></li>
        @empty
          <li class="text-slate-500">Tidak ada.</li>
        @endforelse
      </ul>
    </div>
  </div>
</x-app>
