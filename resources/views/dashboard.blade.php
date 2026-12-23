<x-app title="Dashboard">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h2 class="text-2xl font-bold">Halo, {{ auth()->user()->nama }} 👋</h2>
      <p class="text-sm text-slate-500">Ringkasan keuangan {{ auth()->user()->prodiScope() ? 'prodi Anda' : setting('campus_name') }} per {{ tgl_panjang(now()) }}.</p>
    </div>
    @if (auth()->user()->hasRole('admin'))
      <div class="flex gap-2">
        <a href="{{ route('pembayaran.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Catat Pembayaran</a>
        <a href="{{ route('tagihan.create') }}" class="btn"><x-icon name="file" class="w-4 h-4" /> Tagihan Massal</a>
      </div>
    @endif
  </div>

  {{-- Kartu statistik --}}
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total tagihan" :value="rupiah_singkat($s['tagihan'])" :sub="number_format($s['mhs'], 0, ',', '.') . ' mahasiswa aktif'" icon="file" tone="sky" :href="route('tagihan.index')" />
    <x-stat label="Sudah terbayar" :value="rupiah_singkat($s['terbayar'])" icon="cash" tone="brand">
      <div class="mt-2 flex items-center gap-2"><x-meter :value="$s['rasio']" class="w-28" /><span class="text-xs font-semibold">{{ $s['rasio'] }}%</span></div>
    </x-stat>
    <x-stat label="Tunggakan (lewat jatuh tempo)" :value="rupiah_singkat($s['tunggakan'])" :sub="$s['n_tunggak'] . ' mahasiswa · ' . $s['segera'] . ' segera jatuh tempo'" icon="alert" tone="red" :href="route('laporan.tunggakan')" />
    @php($delta = $s['bulan_lalu'] > 0 ? round(($s['bulan_ini'] - $s['bulan_lalu']) / $s['bulan_lalu'] * 100) : null)
    <x-stat label="Penerimaan bulan ini" :value="rupiah_singkat($s['bulan_ini'])" icon="trend-up" tone="violet"
      :sub="'Hari ini ' . rupiah($s['hari_ini']) . ($delta !== null ? ' · ' . ($delta >= 0 ? '▲ ' : '▼ ') . abs($delta) . '% vs bulan lalu' : '')" />
  </div>

  <div class="grid gap-6 xl:grid-cols-3">
    <div class="card xl:col-span-2">
      <div class="card-head"><div><div class="card-title">Tren penerimaan pembayaran</div><div class="card-sub">12 bulan terakhir</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chartPenerimaan" aria-label="Grafik penerimaan 12 bulan" /></div>
    </div>

    <div class="card">
      <div class="card-head"><div><div class="card-title">Status tagihan</div><div class="card-sub">Jumlah tagihan per status</div></div></div>
      <div class="px-5 pb-5">
        @php($stat = ['lunas' => ['Lunas', 'var(--status-good)'], 'sebagian' => ['Sebagian', 'var(--status-warning)'], 'belum' => ['Belum bayar', 'var(--status-critical)']])
        @php($totStat = max(1, array_sum($status)))
        <div class="flex h-4 w-full overflow-hidden rounded-full gap-0.5 bg-slate-100 dark:bg-slate-800 mt-2">
          @foreach ($stat as $k => [$l, $c])
            @if (($status[$k] ?? 0) > 0)<div title="{{ $l }}: {{ $status[$k] }}" style="width: {{ $status[$k] / $totStat * 100 }}%; background: {{ $c }}"></div>@endif
          @endforeach
        </div>
        <ul class="mt-5 space-y-3">
          @foreach ($stat as $k => [$l, $c])
            <li class="flex items-center gap-3 text-sm">
              <span class="w-3 h-3 rounded" style="background: {{ $c }}"></span>
              <span class="flex-1">{{ $l }}</span>
              <span class="font-semibold tabular-nums">{{ number_format($status[$k] ?? 0, 0, ',', '.') }}</span>
              <span class="w-12 text-right text-slate-500 tabular-nums">{{ round(($status[$k] ?? 0) / $totStat * 100) }}%</span>
            </li>
          @endforeach
        </ul>
        @if ($s['potongan'] > 0)
          <div class="mt-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 p-3 text-sm flex items-center gap-2"><x-icon name="gift" class="w-4 h-4 text-brand-600" /> Beasiswa & potongan diberikan: <b class="ml-auto whitespace-nowrap">{{ rupiah_singkat($s['potongan']) }}</b></div>
        @endif
      </div>
    </div>
  </div>

  <div class="grid gap-6 xl:grid-cols-3">
    <div class="card">
      <div class="card-head"><div><div class="card-title">Tingkat penagihan per prodi</div><div class="card-sub">Terbayar dibanding total tagihan · target {{ setting('target_penagihan') }}%</div></div></div>
      <div class="px-5 pb-5 space-y-4">
        @forelse ($perProdi as $p)
          @php($r = pct($p->b, $p->j))
          <div>
            <div class="flex justify-between text-sm mb-1"><span class="font-medium" title="{{ $p->nama }}">{{ $p->kode }}</span><span class="tabular-nums"><b>{{ $r }}%</b> <span class="text-slate-500">· {{ rupiah_singkat($p->b) }} / {{ rupiah_singkat($p->j) }}</span></span></div>
            <x-meter :value="$r" />
          </div>
        @empty
          <x-empty text="Belum ada tagihan." />
        @endforelse
      </div>
    </div>
    <div class="card">
      <div class="card-head"><div><div class="card-title">Umur tunggakan</div><div class="card-sub">Sisa tagihan menurut lama keterlambatan</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chartAging" height="h-60" aria-label="Grafik umur tunggakan" /></div>
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">Pembayaran terbaru</div><a href="{{ route('pembayaran.index') }}" class="text-sm">Semua →</a></div>
      <ul class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse ($terbaru as $t)
          <li class="px-5 py-3 flex items-center gap-3">
            <div class="grid place-items-center w-9 h-9 rounded-full bg-brand-50 text-brand-700 dark:bg-brand-900/40 dark:text-brand-300"><x-icon name="cash" class="w-4 h-4" /></div>
            <div class="min-w-0 flex-1"><a href="{{ route('pembayaran.kuitansi', $t->id) }}" class="text-sm font-medium truncate block">{{ $t->nama }}</a>
              <div class="text-xs text-slate-500">{{ $t->nim }} · {{ tgl($t->tanggal) }} · {{ $t->metode }}</div></div>
            <div class="text-sm font-semibold tabular-nums">{{ rupiah($t->jumlah) }}</div>
          </li>
        @empty
          <li><x-empty text="Belum ada pembayaran." /></li>
        @endforelse
      </ul>
    </div>
  </div>

  @if ($ang)
    <div class="card">
      <div class="card-head">
        <div><div class="card-title">Anggaran {{ now()->year }} (RKAT)</div>
          <div class="card-sub">@if ($ang['dok']) Acuan: RKAT versi {{ $ang['dok']->versi }} disahkan {{ tgl($ang['dok']->disahkan_at) }} @else Belum ada RKAT tahun ini yang disahkan @endif</div></div>
        <a href="{{ route('anggaran.index') }}" class="btn btn-sm">Laporan anggaran →</a>
      </div>
      <div class="grid gap-4 px-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Pendapatan', $ang['realisasi_pendapatan'], $ang['rencana_pendapatan']], ['Belanja', $ang['realisasi_belanja'], $ang['rencana_belanja']]] as [$l, $real, $ren])
          <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-4">
            <div class="text-sm text-slate-500">Realisasi {{ strtolower($l) }}</div>
            <div class="text-xl font-bold mt-1">{{ rupiah_singkat($real) }}</div>
            <div class="text-xs text-slate-500 mb-2">dari rencana {{ rupiah_singkat($ren) }} ({{ pct($real, $ren) }}%)</div>
            <x-meter :value="$real" :max="$ren" tone="bg-sky-500" />
          </div>
        @endforeach
        <a href="{{ route('pengeluaran.index') }}" class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-4 no-underline hover:ring-1 ring-brand-300">
          <div class="text-sm text-slate-500">Pengeluaran dalam proses</div><div class="text-xl font-bold mt-1 text-slate-900 dark:text-white">{{ $ang['belanja_proses'] }}</div><div class="text-xs text-slate-500">diajukan / diverifikasi / disetujui</div></a>
        <a href="{{ route('rka.index') }}" class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-4 no-underline hover:ring-1 ring-brand-300">
          <div class="text-sm text-slate-500">RKAT menunggu pengesahan</div><div class="text-xl font-bold mt-1 text-slate-900 dark:text-white">{{ $ang['rka_tunggu'] }}</div><div class="text-xs text-slate-500">dokumen berstatus diajukan</div></a>
      </div>
      <div class="px-5 py-4"><x-chart :config="$chartAnggaran" aria-label="Grafik rencana vs realisasi belanja" /></div>
    </div>
  @endif
</x-app>
