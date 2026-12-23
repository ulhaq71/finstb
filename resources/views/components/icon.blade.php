@props(['name' => 'document'])
<svg {{ $attributes->merge(['class' => 'w-5 h-5 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
  @foreach (explode(' M', \App\View\Icons::PATHS[$name] ?? \App\View\Icons::PATHS['document']) as $i => $d)
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $i ? 'M' . $d : $d }}" />
  @endforeach
</svg>
