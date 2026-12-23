<x-app title="Tagihan & Cicilan">
  @php($admin = auth()->user()->hasRole('admin'))
  <div class="grid gap-4 sm:grid-cols-3">
    <x-stat label="Total tagihan (sesuai filter)" :value="rupiah($tot->j)" :sub="number_format($tot->n, 0, ',', '.') . ' tagihan, tidak termasuk batal'" icon="file" tone="sky" />
    <x-stat label="Terbayar" :value="rupiah($tot->b)" icon="cash"><div class="mt-2 flex items-center gap-2"><x-meter :value="$tot->b" :max="$tot->j" class="w-28" /><span class="text-xs">{{ pct($tot->b, $tot->j) }}%</span></div></x-stat>
    <x-stat label="Sisa" :value="rupiah($tot->j - $tot->b)" icon="alert" tone="amber" />
  </div>
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input w-48" placeholder="NIM / nama"></div>
      @unless (auth()->user()->prodiScope())
        <div><label class="label">Prodi</label><select name="prodi" class="input"><option value="">Semua</option>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(request('prodi') == $p->id)>{{ $p->kode }}</option>@endforeach</select></div>
      @endunless
      <div><label class="label">Biaya</label><select name="biaya" class="input"><option value="">Semua</option>@foreach ($biaya as $b)<option value="{{ $b->id }}" @selected(request('biaya') == $b->id)>{{ $b->kode }}</option>@endforeach</select></div>
      <div><label class="label">Periode</label><select name="periode" class="input"><option value="">Semua</option>@foreach ($periode as $p)<option @selected(request('periode') === $p)>{{ $p }}</option>@endforeach</select></div>
      <div><label class="label">Status</label><select name="status" class="input"><option value="">Semua</option>@foreach (['belum', 'sebagian', 'lunas', 'batal'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
      <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="tunggak" value="1" class="rounded text-brand-600" @checked(request('tunggak') === '1')> Lewat jatuh tempo</label>
      <button class="btn">Terapkan</button>
      <div class="flex-1"></div>
      <x-export />
      @if ($admin)<a href="{{ route('tagihan.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tagihan massal</a>@endif
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Mahasiswa</th><th>Biaya / periode</th><th>Jatuh tempo</th><th class="num">Tagihan</th><th class="num">Terbayar</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $t)
          @php($late = $t->terbuka && $t->jatuh_tempo->isPast() && !$t->jatuh_tempo->isToday())
          <tr>
            <td><a href="{{ route('mahasiswa.show', $t->mahasiswa_id) }}" class="font-semibold">{{ $t->mahasiswa->nim }}</a><div class="text-xs text-slate-500">{{ $t->mahasiswa->nama }} · {{ $t->mahasiswa->prodi->kode }}</div></td>
            <td>{{ $t->jenisBiaya->nama }}<div class="text-xs text-slate-500">{{ $t->periode }}</div></td>
            <td class="{{ $late ? 'text-red-600 font-medium' : '' }}">{{ tgl($t->jatuh_tempo) }}@if ($late)<div class="text-xs">terlambat {{ (int) $t->jatuh_tempo->diffInDays(now()) }} hari</div>@endif</td>
            <td class="num">{{ rupiah($t->jumlah) }}@if ($t->potongan)<div class="text-xs text-slate-500">potongan {{ rupiah($t->potongan) }}</div>@endif</td>
            <td class="num">{{ rupiah($t->terbayar) }}<x-meter :value="$t->persen" class="mt-1 !h-1" /></td>
            <td><x-status :s="$t->status" /></td>
            <td class="text-right whitespace-nowrap">
              <a class="btn btn-sm" href="{{ route('tagihan.show', $t) }}">Detail</a>
              @if ($admin && $t->terbuka)<a class="btn-primary btn-sm" href="{{ route('pembayaran.create', ['tagihan' => $t->id]) }}">Bayar</a>@endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7"><x-empty icon="file" text="Tidak ada tagihan." /></td></tr>
        @endforelse
      </tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
