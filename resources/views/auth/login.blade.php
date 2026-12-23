<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
  <title>Masuk · {{ setting('app_name') }}</title>
  @if ($fav = logo_url())<link rel="icon" href="{{ $fav }}">@endif
  <script>if (localStorage.getItem('finstb-theme') === 'dark') document.documentElement.classList.add('dark');</script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
  <div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between p-12 bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 text-white">
      <div class="flex items-center gap-3"><x-brand box="w-12 h-12 rounded-2xl" icon="w-7 h-7" tone="soft" />
        <div><div class="text-xl font-bold">{{ setting('app_name') }}</div><div class="text-sm text-white/70">{{ setting('campus_name') }}</div></div></div>
      <div>
        <h1 class="text-4xl font-bold leading-tight text-white">Keuangan kampus,<br>jelas dan terkendali.</h1>
        <p class="mt-4 text-white/80 max-w-md">Tagihan, pembayaran, beasiswa, RKAT, hingga pengeluaran berjenjang dalam satu tempat, dengan grafik yang mudah dibaca.</p>
        <ul class="mt-8 space-y-3 text-white/90 text-sm">
          <li class="flex gap-2"><x-icon name="check" class="w-5 h-5" /> Tagihan massal, cicilan, dan beasiswa otomatis</li>
          <li class="flex gap-2"><x-icon name="check" class="w-5 h-5" /> Pengingat WhatsApp dan kuitansi digital</li>
          <li class="flex gap-2"><x-icon name="check" class="w-5 h-5" /> RKAT dengan kontrol pagu dan persetujuan berjenjang</li>
        </ul>
      </div>
      <div class="text-xs text-white/60">{{ setting('tagline') }}</div>
    </div>
    <div class="flex items-center justify-center p-6">
      <div class="w-full max-w-sm">
        <div class="lg:hidden flex items-center gap-3 mb-8"><x-brand box="w-11 h-11 rounded-xl" /><div class="text-xl font-bold">{{ setting('app_name') }}</div></div>
        <h2 class="text-2xl font-bold">Masuk</h2>
        <p class="text-sm text-slate-500 mb-6">Gunakan akun yang diberikan Bagian Keuangan.</p>
        <x-flash />
        <form method="post" action="{{ url('/login') }}" class="mt-4">@csrf
          <div class="fg"><label class="label" for="username">Nama pengguna / NIM</label><input id="username" name="username" value="{{ old('username') }}" class="input" required autofocus autocomplete="username"></div>
          <div class="fg"><label class="label" for="password">Kata sandi</label><input id="password" type="password" name="password" class="input" required autocomplete="current-password"></div>
          <label class="flex items-center gap-2 text-sm mb-5"><input type="checkbox" name="remember" class="rounded text-brand-600"> Ingat saya</label>
          <button class="btn-primary w-full py-2.5">Masuk</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
