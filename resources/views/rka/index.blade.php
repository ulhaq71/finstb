<x-app title="RKAT">
  @php($u = auth()->user())
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
      <div class="card-head"><div><div class="card-title">Dokumen RKAT</div><div class="card-sub">Draft → diajukan (Admin) → disahkan (Ketua). Revisi membuat versi baru.</div></div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Tahun</th><th>Versi</th><th>Status</th><th class="num">Pendapatan</th><th class="num">Belanja</th><th class="num">Surplus/defisit</th><th></th></tr></thead>
        <tbody>@forelse ($docs as $d)
          @php($p = $tot[$d->id]['pendapatan'] ?? 0) @php($b = $tot[$d->id]['belanja'] ?? 0)
          <tr><td class="font-semibold">{{ $d->tahun }}</td><td>v{{ $d->versi }}</td><td><x-status :s="$d->status" /></td>
            <td class="num">{{ rupiah($p) }}</td><td class="num">{{ rupiah($b) }}</td>
            <td class="num {{ $p - $b < 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-400' }}">{{ ($p - $b < 0 ? '− ' : '') . rupiah(abs($p - $b)) }}</td>
            <td class="text-right whitespace-nowrap"><a class="btn btn-sm" href="{{ route('rka.show', $d) }}">Buka</a>
              @if ($u->hasRole('admin') && $d->status === 'disahkan')<form class="inline" method="post" action="{{ route('rka.revisi', $d) }}" data-confirm="Buat versi revisi dari RKAT {{ $d->tahun }} v{{ $d->versi }}?">@csrf<button class="btn btn-sm">Revisi</button></form>@endif</td></tr>
          @if ($d->catatan)<tr><td></td><td colspan="6" class="!pt-0 text-xs text-slate-500">{{ $d->catatan }}</td></tr>@endif
        @empty<tr><td colspan="7"><x-empty icon="book" text="Belum ada RKAT." /></td></tr>@endforelse</tbody>
      </table></div>
    </div>
    @if ($u->hasRole('admin'))
      <div class="card card-body">
        <h3 class="card-title mb-1">Buat RKAT baru</h3>
        <p class="card-sub mb-4">Satu tahun anggaran = satu tahun kalender.</p>
        <form method="post" action="{{ route('rka.store') }}">@csrf
          <div class="fg"><label class="label">Tahun anggaran</label><input type="number" name="tahun" value="{{ now()->year + (now()->month >= 10 ? 1 : 0) }}" class="input" required></div>
          <label class="flex items-start gap-2 text-sm mb-5"><input type="checkbox" name="salin" value="1" class="rounded text-brand-600 mt-0.5" checked> Salin item dari RKAT tahun sebelumnya yang sudah disahkan (bila ada)</label>
          <button class="btn-primary">Buat draft</button>
        </form>
      </div>
    @endif
  </div>
</x-app>
