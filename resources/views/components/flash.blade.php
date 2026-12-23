@foreach (['ok' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:bg-emerald-950/50 dark:border-emerald-900 dark:text-emerald-200',
           'err' => 'border-red-200 bg-red-50 text-red-900 dark:bg-red-950/50 dark:border-red-900 dark:text-red-200',
           'warn' => 'border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/50 dark:border-amber-900 dark:text-amber-200',
           'info' => 'border-sky-200 bg-sky-50 text-sky-900 dark:bg-sky-950/50 dark:border-sky-900 dark:text-sky-200'] as $k => $cls)
  @if (session($k))
    <div class="no-print rounded-2xl border px-5 py-3 text-sm flex items-start gap-3 {{ $cls }}" x-data="{ s: true }" x-show="s">
      <x-icon :name="$k === 'ok' ? 'check' : ($k === 'err' ? 'alert' : 'bell')" class="w-5 h-5" />
      <div class="flex-1">{!! nl2br(e(session($k))) !!}</div>
      <button @click="s=false" aria-label="Tutup"><x-icon name="x" class="w-4 h-4" /></button>
    </div>
  @endif
@endforeach
@if ($errors->any())
  <div class="rounded-2xl border px-5 py-3 text-sm border-red-200 bg-red-50 text-red-900 dark:bg-red-950/50 dark:border-red-900 dark:text-red-200">
    <b>Periksa kembali isian Anda:</b>
    <ul class="list-disc pl-5 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif
@if (session('secret'))
  <div class="rounded-2xl border px-5 py-4 text-sm border-sky-200 bg-sky-50 text-sky-900 dark:bg-sky-950/50 dark:border-sky-900 dark:text-sky-200">
    <b>Kredensial login (hanya ditampilkan sekali, catat sekarang):</b><br>
    Pengguna: <code class="font-mono font-bold">{{ session('secret')['user'] }}</code> &nbsp;
    Kata sandi sementara: <code class="font-mono font-bold">{{ session('secret')['pass'] }}</code><br>
    <small>Pengguna wajib menggantinya saat login pertama.</small>
  </div>
@endif
