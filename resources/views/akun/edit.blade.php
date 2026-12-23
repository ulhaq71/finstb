<x-app title="Akun Saya">
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-body">
      <div class="flex items-center gap-4">
        <div class="grid place-items-center w-14 h-14 rounded-full bg-brand-100 text-brand-800 dark:bg-brand-900 dark:text-brand-200 text-xl font-bold">{{ $u->inisial() }}</div>
        <div><div class="font-semibold text-lg">{{ $u->nama }}</div><div class="text-sm text-slate-500">{{ $u->username }} · {{ $u->roleLabel() }}</div></div>
      </div>
      <dl class="mt-5 text-sm space-y-2">
        @if ($u->prodi)<div class="flex justify-between"><dt class="text-slate-500">Prodi</dt><dd>{{ $u->prodi->nama }}</dd></div>@endif
        <div class="flex justify-between"><dt class="text-slate-500">Login terakhir</dt><dd>{{ $u->last_login?->format('d/m/Y H:i') ?? '-' }}</dd></div>
      </dl>
    </div>
    <div class="card card-body lg:col-span-2">
      <h3 class="card-title mb-1">Ganti kata sandi</h3>
      <p class="card-sub mb-5">Minimal 10 karakter, berisi huruf dan angka.</p>
      <form method="post" action="{{ route('akun.update') }}" class="max-w-md">@csrf @method('put')
        <div class="fg"><label class="label">Kata sandi lama</label><input type="password" name="lama" class="input" required autocomplete="current-password"></div>
        <div class="fg"><label class="label">Kata sandi baru</label><input type="password" name="baru" class="input" required autocomplete="new-password"></div>
        <div class="fg"><label class="label">Ulangi kata sandi baru</label><input type="password" name="baru_confirmation" class="input" required autocomplete="new-password"></div>
        <div class="fg"><label class="label">Email (opsional)</label><input type="email" name="email" value="{{ old('email', $u->email) }}" class="input"></div>
        <button class="btn-primary">Simpan</button>
      </form>
    </div>
  </div>
</x-app>
