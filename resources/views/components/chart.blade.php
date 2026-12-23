@props(['config', 'height' => 'h-72', 'table' => null])
{{-- Grafik Chart.js; tabel data disediakan untuk aksesibilitas (tombol "Lihat tabel"). --}}
<div x-data="{ tbl: false }">
  <div class="{{ $height }} relative" x-show="!tbl"><canvas data-chart='@json($config)' role="img" aria-label="{{ $attributes->get('aria-label', 'Grafik') }}"></canvas></div>
  <div x-show="tbl" x-cloak class="overflow-x-auto {{ $height }}">
    <table class="tbl">
      <thead><tr><th></th>@foreach ($config['datasets'] as $d)<th class="num">{{ $d['label'] }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach ($config['labels'] as $i => $l)
          <tr><td>{{ $l }}</td>@foreach ($config['datasets'] as $d)<td class="num">{{ ($config['money'] ?? true) ? rupiah($d['data'][$i] ?? 0) : number_format($d['data'][$i] ?? 0, 0, ',', '.') . ($config['suffix'] ?? '') }}</td>@endforeach</tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <button type="button" class="mt-2 text-xs text-slate-500 hover:text-brand-700 no-print" @click="tbl=!tbl" x-text="tbl ? 'Lihat grafik' : 'Lihat tabel data'"></button>
</div>
