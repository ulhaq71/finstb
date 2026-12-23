<x-app title="Analisis Tunggakan">
  @include('laporan._tabs')
  @unless (auth()->user()->prodiScope())
    <form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
      <div><label class="label">Prodi</label><select name="prodi" class="input"><option value="">Semua</option>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(request('prodi') == $p->id)>{{ $p->kode }}</option>@endforeach</select></div>
      <button class="btn">Terapkan</button>
    </form>
  @endunless
  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Total tunggakan" :value="rupiah($rows->sum('sisa'))" :sub="'per ' . tgl_panjang(now())" icon="alert" tone="red" />
    <x-stat label="Mahasiswa menunggak" :value="number_format($rows->count(), 0, ',', '.')" :sub="$rows->sum('n') . ' tagihan'" icon="users" tone="amber" />
    <x-stat label="Rata-rata keterlambatan" :value="($rows->count() ? round($rows->avg('hari')) : 0) . ' hari'" icon="clock" tone="slate" />
  </div>
  <div class="grid gap-6 xl:grid-cols-2">
    <div class="card"><div class="card-head"><div><div class="card-title">Umur tunggakan</div><div class="card-sub">Sisa tagihan menurut lama keterlambatan (dihitung dari jatuh tempo)</div></div></div>
      <div class="px-5 pb-4"><x-chart :config="$chartAging" aria-label="Umur tunggakan" /></div></div>
    <div class="card"><div class="card-head"><div class="card-title">Tunggakan per prodi</div></div>
      <div class="px-5 pb-4"><x-chart :config="$chartProdi" aria-label="Tunggakan per prodi" /></div></div>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title">Daftar mahasiswa menunggak</div>
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('wa.index', ['mode' => 'lewat']) }}" class="btn btn-sm"><x-icon name="chat" class="w-4 h-4" /> Kirim pengingat</a>@endif</div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Mahasiswa</th><th>Prodi</th><th class="num">Tagihan</th><th>Jatuh tempo tertua</th><th>Terlambat</th><th class="num">Sisa</th></tr></thead>
      <tbody>@forelse ($rows as $r)
        <tr><td><a href="{{ route('mahasiswa.show', $r->id) }}" class="font-semibold">{{ $r->nim }}</a><div class="text-xs text-slate-500">{{ $r->nama }}</div></td><td>{{ $r->pk }}</td>
          <td class="num">{{ $r->n }}</td><td>{{ tgl($r->tertua) }}</td>
          <td><span class="{{ $r->hari > 90 ? 'badge-bad' : ($r->hari > 30 ? 'badge-warn' : 'badge-mute') }}">{{ $r->hari }} hari</span></td><td class="num font-semibold">{{ rupiah($r->sisa) }}</td></tr>
      @empty<tr><td colspan="6"><x-empty icon="check" text="Tidak ada tunggakan. 🎉" /></td></tr>@endforelse</tbody>
    </table></div>
  </div>
</x-app>
