<x-app title="Jejak Audit">
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Aksi</label><select name="aksi" class="input"><option value="">Semua</option>@foreach ($aksi as $a)<option @selected(request('aksi') === $a)>{{ $a }}</option>@endforeach</select></div>
      <div><label class="label">Detail berisi</label><input name="q" value="{{ request('q') }}" class="input"></div>
      <div><label class="label">Dari</label><input type="date" name="dari" value="{{ request('dari') }}" class="input"></div>
      <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="input"></div>
      <button class="btn">Terapkan</button><div class="flex-1"></div><x-export />
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
      <tbody>@forelse ($rows as $a)
        <tr><td class="whitespace-nowrap">{{ $a->created_at?->format('d/m/Y H:i:s') }}</td><td>{{ $a->user->username ?? '-' }}</td><td><span class="badge-mute font-mono">{{ $a->aksi }}</span></td><td class="text-sm break-all">{{ $a->detail }}</td><td class="text-xs text-slate-500">{{ $a->ip }}</td></tr>
      @empty<tr><td colspan="5"><x-empty icon="shield" /></td></tr>@endforelse</tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
