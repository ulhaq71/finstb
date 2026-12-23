<div class="flex flex-wrap gap-2 no-print">
  @foreach (['laporan.index' => 'Rekap per prodi', 'laporan.tunggakan' => 'Analisis tunggakan', 'laporan.harian' => 'Penerimaan harian'] as $rt => $l)
    <a href="{{ route($rt) }}" class="{{ request()->routeIs($rt) ? 'btn-primary' : 'btn' }}">{{ $l }}</a>
  @endforeach
  <div class="flex-1"></div>
  <x-export />
  <button class="btn" data-print><x-icon name="printer" class="w-4 h-4" /> Cetak</button>
</div>
