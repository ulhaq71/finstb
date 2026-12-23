<div class="flex flex-wrap gap-1 no-print">
  @foreach (['jurnal' => 'Jurnal Umum', 'bukubesar' => 'Buku Besar', 'neracasaldo' => 'Neraca Saldo', 'neraca' => 'Neraca', 'labarugi' => 'Laba Rugi'] as $k => $l)
    <a href="{{ route('akuntansi.' . $k, request()->only(['dari', 'sampai'])) }}" class="{{ ($aktif ?? '') === $k ? 'btn-primary' : 'btn' }} btn-sm">{{ $l }}</a>
  @endforeach
</div>
