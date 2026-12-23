<x-app title="Pencarian">
  <form method="get" class="card card-body flex gap-2"><input name="q" value="{{ $q }}" class="input" placeholder="Cari NIM, nama, no. HP, no. kuitansi, no. bukti pengeluaran…" autofocus><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> Cari</button></form>
  @if (mb_strlen($q) < 2)
    <x-empty icon="search" text="Ketik minimal 2 karakter." />
  @else
    <div class="grid gap-6 lg:grid-cols-3">
      <div class="card lg:col-span-2"><div class="card-head"><div class="card-title">Mahasiswa ({{ $mhs->count() }})</div></div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">@forelse ($mhs as $m)
          <li><a href="{{ route('mahasiswa.show', $m) }}" class="flex justify-between px-5 py-3 hover:bg-slate-50 dark:hover:bg-slate-800 no-underline"><span><b class="text-slate-900 dark:text-white">{{ $m->nim }}</b> <span class="text-slate-600 dark:text-slate-300">{{ $m->nama }}</span></span><span class="text-xs text-slate-500">{{ $m->prodi->kode }} · <x-status :s="$m->status" /></span></a></li>
        @empty<li><x-empty icon="users" text="Tidak ada." /></li>@endforelse</ul></div>
      <div class="space-y-6">
        <div class="card"><div class="card-head"><div class="card-title">Kuitansi ({{ $kw->count() }})</div></div>
          <ul class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">@forelse ($kw as $k)
            <li class="px-5 py-2"><a href="{{ route('pembayaran.kuitansi', $k) }}">{{ $k->no_kuitansi }}</a> · {{ $k->tagihan->mahasiswa->nama }} · {{ rupiah($k->jumlah) }}</li>
          @empty<li class="px-5 py-3 text-slate-500">Tidak ada.</li>@endforelse</ul></div>
        <div class="card"><div class="card-head"><div class="card-title">Pengeluaran ({{ $bk->count() }})</div></div>
          <ul class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">@forelse ($bk as $b)
            <li class="px-5 py-2"><a href="{{ route('pengeluaran.show', $b) }}">{{ $b->no_bukti }}</a> · {{ \Illuminate\Support\Str::limit($b->uraian, 40) }}</li>
          @empty<li class="px-5 py-3 text-slate-500">Tidak ada.</li>@endforelse</ul></div>
      </div>
    </div>
  @endif
</x-app>
