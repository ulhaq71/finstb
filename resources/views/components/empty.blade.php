@props(['icon' => 'inbox', 'text' => 'Belum ada data.'])
<div class="py-12 text-center text-slate-500 dark:text-slate-400">
  <x-icon :name="$icon" class="w-10 h-10 mx-auto mb-2 opacity-40" />
  <p class="text-sm">{{ $text }}</p>
  {{ $slot }}
</div>
