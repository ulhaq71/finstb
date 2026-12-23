<x-app title="Kelola Menu">
  <div class="grid gap-6 xl:grid-cols-3">
    <div class="xl:col-span-2 space-y-4">
      <div class="rounded-2xl border border-sky-200 bg-sky-50 text-sky-900 dark:bg-sky-950/40 dark:border-sky-900 dark:text-sky-200 px-5 py-3 text-sm flex gap-3">
        <x-icon name="menu" class="w-5 h-5" />
        <div>Atur sidebar sesuai kebutuhan kampus: ganti nama & ikon, ubah urutan dengan panah, pindahkan ke grup lain, sembunyikan, atau tambahkan menu baru yang mengarah ke halaman Finstb, <a href="{{ route('halaman.index') }}">halaman kustom</a>, atau situs lain (mis. SIAKAD, e-learning). Perubahan langsung terlihat.</div>
      </div>
      @foreach ($groups as $g)
        <div class="card {{ $g->aktif ? '' : 'opacity-60' }}" x-data="{ edit: false }">
          <div class="card-head !pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $g->label }}</span>
              @if (!$g->aktif)<span class="badge-mute">disembunyikan</span>@endif
              @if ($g->roles)<span class="text-xs text-slate-400">· {{ implode(', ', array_map(fn ($r) => $roles[$r], $g->roles)) }}</span>@endif
            </div>
            <div class="flex gap-1">
              <form method="post" action="{{ route('menu.geser', [$g, 'naik']) }}">@csrf<button class="btn btn-sm" title="Naik"><x-icon name="arrow-up" class="w-4 h-4" /></button></form>
              <form method="post" action="{{ route('menu.geser', [$g, 'turun']) }}">@csrf<button class="btn btn-sm" title="Turun"><x-icon name="arrow-down" class="w-4 h-4" /></button></form>
              <button class="btn btn-sm" @click="edit=!edit"><x-icon name="pencil" class="w-4 h-4" /></button>
              @unless ($g->sistem)<form method="post" action="{{ route('menu.destroy', $g) }}" data-confirm="Hapus grup ini beserta menu di dalamnya?">@csrf @method('delete')<button class="btn-danger btn-sm"><x-icon name="trash" class="w-4 h-4" /></button></form>@endunless
            </div>
          </div>
          <form x-show="edit" x-cloak method="post" action="{{ route('menu.update', $g) }}" class="p-5 bg-slate-50 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">@csrf @method('put')
            @include('menu._form', ['m' => $g])<button class="btn-primary mt-4">Simpan grup</button></form>
          <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($g->children as $m)
              <li x-data="{ e: false }">
                <div class="flex items-center gap-3 px-5 py-2.5 {{ $m->aktif ? '' : 'opacity-50' }}">
                  <x-icon :name="$m->icon ?: 'document'" class="w-5 h-5 text-slate-500" />
                  <div class="flex-1 min-w-0">
                    <div class="text-sm font-medium">{{ $m->label }} @if (!$m->aktif)<span class="badge-mute">disembunyikan</span>@endif @if (!$m->sistem)<span class="badge-info">tambahan</span>@endif</div>
                    <div class="text-xs text-slate-500 truncate">
                      {{ ['route' => 'Halaman: ' . ($routes[$m->target] ?? $m->target), 'url' => 'Tautan: ' . $m->target, 'page' => 'Halaman kustom: ' . $m->target][$m->tipe] ?? '' }}
                      · {{ $m->roles ? implode(', ', array_map(fn ($r) => $roles[$r], $m->roles)) : 'semua peran' }}
                    </div>
                  </div>
                  <form method="post" action="{{ route('menu.geser', [$m, 'naik']) }}">@csrf<button class="btn btn-sm" title="Naik"><x-icon name="arrow-up" class="w-3.5 h-3.5" /></button></form>
                  <form method="post" action="{{ route('menu.geser', [$m, 'turun']) }}">@csrf<button class="btn btn-sm" title="Turun"><x-icon name="arrow-down" class="w-3.5 h-3.5" /></button></form>
                  <button class="btn btn-sm" @click="e=!e" title="Ubah"><x-icon name="pencil" class="w-3.5 h-3.5" /></button>
                  @unless ($m->sistem)<form method="post" action="{{ route('menu.destroy', $m) }}" data-confirm="Hapus menu ini?">@csrf @method('delete')<button class="btn-danger btn-sm" title="Hapus"><x-icon name="trash" class="w-3.5 h-3.5" /></button></form>@endunless
                </div>
                <form x-show="e" x-cloak method="post" action="{{ route('menu.update', $m) }}" class="px-5 pb-5 pt-2 bg-slate-50 dark:bg-slate-800/40">@csrf @method('put')
                  @include('menu._form', ['m' => $m])<button class="btn-primary mt-4">Simpan menu</button></form>
              </li>
            @empty
              <li class="px-5 py-4 text-sm text-slate-500">Grup kosong.</li>
            @endforelse
          </ul>
        </div>
      @endforeach
    </div>

    <div class="space-y-6">
      <div class="card card-body">
        <h3 class="card-title mb-4">Tambah menu baru</h3>
        <form method="post" action="{{ route('menu.store') }}">@csrf
          @include('menu._form', ['m' => null, 'narrow' => true])
          <button class="btn-primary mt-5"><x-icon name="plus" class="w-4 h-4" /> Tambah</button>
        </form>
      </div>
      <div class="card card-body text-sm">
        <h3 class="card-title mb-2">Kembalikan ke bawaan</h3>
        <p class="text-slate-500 mb-3">Menghapus semua menu tambahan dan mengembalikan susunan awal.</p>
        <form method="post" action="{{ route('menu.reset') }}" data-confirm="Kembalikan menu ke susunan bawaan? Menu tambahan akan dihapus.">@csrf<button class="btn-danger">Reset menu</button></form>
      </div>
    </div>
  </div>
</x-app>
