@props(['label', 'value', 'sub' => null, 'icon' => 'chart', 'tone' => 'brand', 'href' => null])
@php
$tones = ['brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-900/40 dark:text-brand-300', 'sky' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
  'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'red' => 'bg-red-50 text-red-700 dark:bg-red-900/40 dark:text-red-300',
  'violet' => 'bg-violet-50 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300', 'slate' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'];
@endphp
<{!! $href ? 'a href="' . e($href) . '"' : 'div' !!} class="card card-body flex items-start gap-4 no-underline {{ $href ? 'hover:border-brand-300 transition' : '' }}">
  <div class="grid place-items-center w-11 h-11 rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}"><x-icon :name="$icon" class="w-6 h-6" /></div>
  <div class="min-w-0">
    <div class="text-sm text-slate-500 dark:text-slate-400">{{ $label }}</div>
    <div class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5 truncate" title="{{ $value }}">{{ $value }}</div>
    @if ($sub)<div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $sub }}</div>@endif
    {{ $slot }}
  </div>
</{{ $href ? 'a' : 'div' }}>
