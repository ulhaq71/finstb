{{-- Baris laporan bertingkat: kelompok (akun induk) -> akun. $groups dari Akuntansi::kelompok; $cols = kunci nilai yang ditampilkan --}}
@foreach ($groups as $g)
  @if ($g['induk'])<tr><td colspan="{{ 1 + count($cols) }}" class="font-semibold pt-3 text-slate-700 dark:text-slate-200"><span class="font-mono text-xs text-slate-400 mr-1">{{ $g['induk']->kode }}</span>{{ $g['induk']->nama }}</td></tr>@endif
  @foreach ($g['akun'] as $a)
    <tr><td class="pl-8"><span class="font-mono text-xs text-slate-400 mr-1">{{ $a['coa']->kode }}</span>
      <a href="{{ route('akuntansi.bukubesar', array_filter(['akun' => $a['coa']->id, 'dari' => $bbDari ?? null, 'sampai' => $bbSampai ?? null])) }}" class="text-inherit">{{ $a['coa']->nama }}</a></td>
      @foreach ($cols as $c)@php($v = $c === 'pct' ? (($a['v']['anggaran'] ?? 0) ? pct($a['v']['total'], $a['v']['anggaran']) . '%' : '') : (is_array($a['v']) ? ($a['v'][$c] ?? null) : ($c === 'v' ? $a['v'] : ($nilaiB[$a['coa']->id] ?? 0))))
        @php($v = $c === 'anggaran' && !$v ? null : $v)
        <td class="num {{ is_numeric($v) && $v < 0 ? 'text-red-600' : '' }}">{{ $v === null ? '' : (is_numeric($v) ? ($v < 0 ? '(' . rupiah(-$v) . ')' : rupiah($v)) : $v) }}</td>@endforeach
    </tr>
  @endforeach
  @if ($g['induk'] && count($g['akun']) > 1)
    <tr class="text-sm"><td class="pl-8 text-slate-500">Jumlah {{ $g['induk']->nama }}</td>
      @foreach ($cols as $c)@php($v = $c === 'pct' ? null : (is_array($g['total']) ? ($g['total'][$c] ?? null) : ($c === 'v' ? $g['total'] : null)))<td class="num border-t border-slate-200 dark:border-slate-700 text-slate-600">{{ $v === null || ($c === 'anggaran' && !$v) ? '' : ($v < 0 ? '(' . rupiah(-$v) . ')' : rupiah($v)) }}</td>@endforeach</tr>
  @endif
@endforeach
