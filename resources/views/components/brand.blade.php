@props(['box' => 'w-10 h-10 rounded-xl', 'icon' => 'w-6 h-6', 'tone' => 'solid'])
@if ($logo = logo_url())
  <img src="{{ $logo }}" alt="Logo {{ setting('campus_name') }}" {{ $attributes->merge(['class' => "$box shrink-0 object-contain bg-white p-1 shadow-sm"]) }}>
@else
  <div {{ $attributes->merge(['class' => "$box shrink-0 grid place-items-center text-white " . ($tone === 'soft' ? 'bg-white/15' : 'bg-gradient-to-br from-brand-500 to-brand-700 shadow-sm')]) }}>
    <x-icon name="leaf" class="{{ $icon }}" />
  </div>
@endif
