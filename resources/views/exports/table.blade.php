<!doctype html>
<html><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
  h1 { font-size: 14px; margin: 0; color: #065f46; }
  .sub { color: #555; margin: 2px 0 10px; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #059669; color: #fff; text-align: left; padding: 4px; }
  td { border-bottom: 1px solid #ddd; padding: 3px 4px; }
  .num { text-align: right; }
  tr.foot td { font-weight: bold; border-top: 2px solid #333; }
</style></head>
<body>
  @if ($logo = logo_data_uri())
  <table style="width:auto;margin-bottom:6px"><tr><td style="border:0;padding:0 8px 0 0"><img src="{{ $logo }}" style="height:40px"></td>
    <td style="border:0;padding:0"><div style="font-size:12px;font-weight:bold">{{ setting('campus_name') }}</div><div style="color:#555">{{ setting('alamat') }}</div></td></tr></table>
  @endif
  <h1>{{ setting('campus_name') }} — {{ $title }}</h1>
  <div class="sub">{{ $subtitle ?? 'Dicetak ' . now()->format('d/m/Y H:i') }}</div>
  <table>
    <thead><tr>@foreach ($header as $i => $h)<th class="{{ in_array($i, $money, true) ? 'num' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
      @foreach ($rows as $ri => $r)
        <tr class="{{ $hasFooter && $loop->last ? 'foot' : '' }}">
          @foreach (array_values($r) as $i => $v)
            <td class="{{ in_array($i, $money, true) ? 'num' : '' }}">{{ in_array($i, $money, true) && is_numeric($v) ? number_format((int) $v, 0, ',', '.') : $v }}</td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</body></html>
