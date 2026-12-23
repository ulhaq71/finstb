<form method="get" class="card card-body flex flex-wrap items-end gap-3 no-print">
  <div><label class="label">Tahun</label><input type="number" name="tahun" value="{{ $tahun }}" class="input w-28"></div>
  @if ($us === null)<div><label class="label">Unit</label><select name="unit" class="input"><option value="">Semua unit</option>@foreach ($units as $x)<option value="{{ $x->id }}" @selected($fu === $x->id)>{{ $x->label() }}</option>@endforeach</select></div>@endif
  <button class="btn">Terapkan</button>
  <div class="flex-1"></div>
  <div class="flex flex-wrap gap-1">
    @foreach (['index' => 'Per akun', 'unit' => 'Per unit', 'bulanan' => 'Bulanan & kumulatif', 'sumber' => 'Sumber dana'] as $k => $l)
      <a href="{{ route($k === 'index' ? 'anggaran.index' : 'anggaran.' . $k, array_filter(['tahun' => $tahun, 'unit' => $us === null ? $fu : null])) }}" class="{{ $tab === $k ? 'btn-primary' : 'btn' }} btn-sm">{{ $l }}</a>
    @endforeach
  </div>
  <x-export />
  <button type="button" class="btn btn-sm" data-print><x-icon name="printer" class="w-4 h-4" /></button>
</form>
@if ($note)<div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:border-amber-900 dark:text-amber-200 px-5 py-3 text-sm">{{ $note }}</div>@endif
