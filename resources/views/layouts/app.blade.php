<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>{{ $title ?? 'Dashboard' }} · {{ setting('app_name') }}</title>
  @if ($fav = logo_url())<link rel="icon" href="{{ $fav }}">@endif
  <script>if (localStorage.getItem('finstb-theme') === 'dark' || (!localStorage.getItem('finstb-theme') && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');</script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ side: false, dark: document.documentElement.classList.contains('dark') }">
@php($u = auth()->user())
<div class="min-h-screen lg:flex">
  {{-- ============ Sidebar ============ --}}
  <div x-show="side" x-cloak @click="side=false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden no-print"></div>
  <aside :class="side ? 'translate-x-0' : '-translate-x-full'" class="no-print fixed inset-y-0 left-0 z-40 w-72 transform bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 transition lg:translate-x-0 lg:static lg:shrink-0 flex flex-col">
    <div class="flex items-center gap-3 px-5 h-16 border-b border-slate-100 dark:border-slate-800">
      <x-brand />
      <div class="min-w-0">
        <div class="font-bold text-slate-900 dark:text-white leading-tight">{{ setting('app_name') }}</div>
        <div class="text-xs text-slate-500 truncate">{{ setting('campus_name') }}</div>
      </div>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
      @foreach ($menu as $g)
        <div>
          <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $g->grup->label }}</div>
          <div class="space-y-0.5">
            @foreach ($g->items as $m)
              <a href="{{ $m->href() }}" class="nav-link {{ $m->aktifSekarang() ? 'on' : '' }}" @if ($m->tab_baru) target="_blank" rel="noopener noreferrer" @endif>
                <x-icon :name="$m->icon ?: 'document'" />
                <span class="truncate">{{ $m->label }}</span>
                @if ($m->tipe === 'url')<x-icon name="link" class="w-3.5 h-3.5 ml-auto opacity-50" />@endif
              </a>
            @endforeach
          </div>
        </div>
      @endforeach
    </nav>
    <div class="border-t border-slate-100 dark:border-slate-800 p-3">
      <a href="{{ route('akun.edit') }}" class="flex items-center gap-3 rounded-xl p-2 hover:bg-slate-100 dark:hover:bg-slate-800 no-underline">
        <div class="grid place-items-center w-9 h-9 rounded-full bg-brand-100 text-brand-800 dark:bg-brand-900 dark:text-brand-200 text-sm font-bold">{{ $u->inisial() }}</div>
        <div class="min-w-0 flex-1">
          <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $u->nama }}</div>
          <div class="text-xs text-slate-500">{{ $u->roleLabel() }}</div>
        </div>
      </a>
    </div>
  </aside>

  {{-- ============ Konten ============ --}}
  <div class="flex-1 min-w-0 flex flex-col">
    <header class="no-print sticky top-0 z-20 h-16 flex items-center gap-3 px-4 lg:px-8 bg-white/80 dark:bg-slate-900/80 backdrop-blur border-b border-slate-200 dark:border-slate-800">
      <button class="lg:hidden btn btn-sm" @click="side=true" aria-label="Buka menu"><x-icon name="menu" /></button>
      <h1 class="text-lg font-semibold truncate">{{ $title ?? '' }}</h1>
      <div class="flex-1"></div>
      @if ($u->role !== 'mahasiswa')
        <form action="{{ route('cari') }}" method="get" class="hidden md:block">
          <label class="relative block">
            <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request()->routeIs('cari') ? request('q') : '' }}" placeholder="Cari NIM, nama, kuitansi…" class="input pl-9 w-72 py-1.5">
          </label>
        </form>
      @endif
      <button class="btn btn-sm" @click="dark=!dark; setTheme(dark ? 'dark' : 'light')" :aria-label="dark ? 'Mode terang' : 'Mode gelap'">
        <x-icon name="moon" x-show="!dark" /><x-icon name="sun" x-show="dark" x-cloak />
      </button>
      <div class="relative" x-data="{ open: false }" @click.outside="open=false">
        <button class="btn btn-sm relative" @click="open=!open" aria-label="Notifikasi">
          <x-icon name="bell" />
          @if (count($notif))
            <span class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1 grid place-items-center rounded-full bg-red-600 text-white text-[11px] font-bold">{{ array_sum(array_column($notif, 1)) }}</span>
          @endif
        </button>
        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 card p-2 z-50">
          <div class="px-3 py-2 text-sm font-semibold">Perlu tindakan</div>
          @forelse ($notif as [$label, $n, $href])
            <a href="{{ $href }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800 no-underline text-slate-700 dark:text-slate-200">
              <span>{{ $label }}</span><span class="badge-bad">{{ $n }}</span>
            </a>
          @empty
            <div class="px-3 py-4 text-sm text-slate-500">Tidak ada yang menunggu. 🎉</div>
          @endforelse
        </div>
      </div>
      <form method="post" action="{{ route('logout') }}">@csrf
        <button class="btn btn-sm" title="Keluar" aria-label="Keluar"><x-icon name="logout" /></button>
      </form>
    </header>

    <main class="flex-1 p-4 lg:p-8 space-y-6 print-full">
      @foreach ($pengumuman as $p)
        <div class="no-print rounded-2xl border px-5 py-3 flex gap-3 items-start {{ ['penting' => 'border-red-200 bg-red-50 dark:bg-red-950/40 dark:border-red-900', 'sukses' => 'border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-900'][$p->tipe] ?? 'border-sky-200 bg-sky-50 dark:bg-sky-950/40 dark:border-sky-900' }}">
          <x-icon name="megaphone" class="w-5 h-5 mt-0.5" />
          <div class="text-sm"><b>{{ $p->judul }}</b> — {{ $p->isi }}</div>
        </div>
      @endforeach
      <x-flash />
      {{ $slot }}
    </main>
    <footer class="no-print px-8 py-4 text-xs text-slate-400">{{ setting('app_name') }} · {{ setting('campus_name') }} · {{ setting('tagline') }}</footer>
  </div>
</div>
</body>
</html>
