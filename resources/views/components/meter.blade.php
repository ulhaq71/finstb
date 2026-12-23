@props(['value' => 0, 'max' => 100, 'tone' => null])
@php($p = $max > 0 ? min(100, max(0, $value / $max * 100)) : 0)
@php($c = $tone ?? ($p >= 90 ? 'bg-emerald-500' : ($p >= 60 ? 'bg-sky-500' : ($p >= 30 ? 'bg-amber-500' : 'bg-red-500'))))
<div {{ $attributes->merge(['class' => 'h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden']) }} role="meter" aria-valuenow="{{ round($p) }}" aria-valuemin="0" aria-valuemax="100">
  <div class="h-full rounded-full {{ $c }}" style="width: {{ $p }}%"></div>
</div>
