<x-app title="Catat Pembayaran">
  <div class="card card-body max-w-2xl">
    <h3 class="card-title mb-1">1. Cari mahasiswa</h3>
    <p class="card-sub mb-4">Ketik NIM atau sebagian nama.</p>
    <form method="get" class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="NIM atau nama" required autofocus><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> Cari</button></form>
  </div>

  @if (request()->filled('q') && !$m)
    <div class="card max-w-2xl">
      @if ($mhs->isEmpty())<x-empty icon="users" text="Mahasiswa tidak ditemukan." />
      @else
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
          @foreach ($mhs as $x)
            <li><a href="{{ route('pembayaran.create', ['mahasiswa' => $x->id]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50 dark:hover:bg-slate-800 no-underline">
              <span><b class="text-slate-900 dark:text-white">{{ $x->nim }}</b> <span class="text-slate-600 dark:text-slate-300">{{ $x->nama }}</span></span><span class="text-xs text-slate-500">{{ $x->prodi->kode }} · {{ $x->angkatan }}</span></a></li>
          @endforeach
        </ul>
      @endif
    </div>
  @endif

  @if ($m)
    <div class="card max-w-4xl">
      <div class="card-head"><div><div class="card-title">2. Pilih tagihan — {{ $m->nim }} {{ $m->nama }}</div><div class="card-sub">{{ $m->prodi->nama }}</div></div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Biaya</th><th>Periode</th><th>Jatuh tempo</th><th class="num">Sisa</th><th></th></tr></thead>
        <tbody>
          @forelse ($open as $o)
            <tr><td>{{ $o->jenisBiaya->nama }}</td><td>{{ $o->periode }}</td><td>{{ tgl($o->jatuh_tempo) }}</td><td class="num font-semibold">{{ rupiah($o->sisa) }}</td>
              <td class="text-right"><a class="btn-primary btn-sm" href="{{ route('pembayaran.create', ['tagihan' => $o->id]) }}">Bayar</a></td></tr>
          @empty
            <tr><td colspan="5"><x-empty icon="check" text="Tidak ada tagihan yang belum lunas." /></td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
  @endif
</x-app>
