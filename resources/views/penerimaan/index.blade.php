<x-app title="Penerimaan Lain">
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat :label="'Total penerimaan ' . $tahun" :value="rupiah_singkat($total)" icon="inbox" />
    @foreach ($sumber->filter(fn ($s) => isset($perSumber[$s->id]))->sortByDesc(fn ($s) => $perSumber[$s->id])->take(3) as $s)
      <x-stat :label="$s->nama" :value="rupiah_singkat($perSumber[$s->id])" :sub="pct($perSumber[$s->id], $total) . '% dari total'" icon="bank" tone="slate" />
    @endforeach
  </div>
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Tahun</label><input type="number" name="tahun" value="{{ $tahun }}" class="input w-28"></div>
      <div><label class="label">Sumber dana</label><select name="sumber" class="input"><option value="">Semua</option>@foreach ($sumber as $s)<option value="{{ $s->id }}" @selected(request('sumber') == $s->id)>{{ $s->kode }}</option>@endforeach</select></div>
      <button class="btn">Terapkan</button><div class="flex-1"></div><x-export />
      @if (auth()->user()->hasRole('admin'))<a href="{{ route('penerimaan.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Catat penerimaan</a>@endif
    </form>
    <p class="px-5 py-3 text-sm text-slate-500 bg-slate-50 dark:bg-slate-800/40">Pembayaran mahasiswa otomatis masuk realisasi pendapatan dari menu Pembayaran. Di sini dicatat penerimaan lain seperti bantuan yayasan, hibah, CSR, kerja sama, dan sewa.</p>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>No. bukti</th><th>Tanggal</th><th>Unit / akun</th><th>Sumber</th><th>Uraian</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
      <tbody>@forelse ($rows as $p)
        <tr><td class="font-semibold whitespace-nowrap">{{ $p->no_bukti }}</td><td>{{ tgl($p->tanggal) }}</td><td>{{ $p->unit->kode }}<div class="text-xs text-slate-500">{{ $p->akun->label() }}</div></td>
          <td>{{ $p->sumberDana->kode }}</td><td>{{ $p->uraian }}@if ($p->void_alasan)<div class="text-xs text-red-600">void: {{ $p->void_alasan }}</div>@endif</td><td class="num">{{ rupiah($p->jumlah) }}</td><td><x-status :s="$p->status" /></td>
          <td class="text-right">@if (auth()->user()->hasRole('admin') && $p->status === 'valid')
            <form method="post" action="{{ route('penerimaan.void', $p) }}" x-data="{ o: false }" class="inline-flex gap-1">@csrf
              <input x-show="o" x-cloak name="alasan" minlength="5" required class="input py-1 w-40" placeholder="Alasan void">
              <button type="button" x-show="!o" @click="o=true" class="btn-danger btn-sm">Void</button><button x-show="o" x-cloak class="btn-danger btn-sm">OK</button></form>@endif</td></tr>
      @empty<tr><td colspan="8"><x-empty icon="inbox" /></td></tr>@endforelse</tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
