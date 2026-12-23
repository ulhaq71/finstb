<x-app title="Pengguna">
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input"></div>
      <div><label class="label">Peran</label><select name="role" class="input"><option value="">Staf (semua kecuali mahasiswa)</option>@foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach</select></div>
      <button class="btn">Terapkan</button><div class="flex-1"></div>
      <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> Tambah pengguna</a>
    </form>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Pengguna</th><th>Peran</th><th>Prodi</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
      <tbody>@foreach ($rows as $u)
        <tr><td><b>{{ $u->username }}</b><div class="text-xs text-slate-500">{{ $u->nama }}</div></td><td>{{ $u->roleLabel() }}</td><td>{{ $u->prodi->kode ?? '-' }}</td>
          <td class="text-sm">{{ $u->last_login?->format('d/m/Y H:i') ?? 'belum pernah' }}</td><td><x-status :s="$u->aktif ? 'aktif' : 'nonaktif'" />@if ($u->must_change) <span class="badge-warn">wajib ganti sandi</span>@endif</td>
          <td class="text-right whitespace-nowrap">
            @if ($u->role !== 'mahasiswa')<a class="btn btn-sm" href="{{ route('users.edit', $u) }}">Ubah</a>@endif
            <form class="inline" method="post" action="{{ route('users.reset', $u) }}" data-confirm="Reset kata sandi {{ $u->username }}?">@csrf<button class="btn btn-sm">Reset sandi</button></form>
            @if ($u->id !== auth()->id())<form class="inline" method="post" action="{{ route('users.toggle', $u) }}">@csrf<button class="btn btn-sm">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif
          </td></tr>
      @endforeach</tbody>
    </table></div>
    {{ $rows->links() }}
  </div>
</x-app>
