@php
  $m = $k->tagihan->mahasiswa;
  $tegak = ($o ?? 'portrait') === 'portrait';
  // ukuran kertas (mm): portrait 140 x 217, landscape 217 x 140
  [$W, $H] = $tegak ? [140, 217] : [217, 140];
  [$pv, $ph] = $tegak ? [10, 10] : [8, 10];
  $wm = $tegak ? 95 : 85;
  $kota = setting('kota_kuitansi', '');
@endphp
<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<title>Kuitansi {{ $k->no_kuitansi }}</title>
<style>
  @page { size: {{ $W }}mm {{ $H }}mm; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body { font-family: {{ $pdf ? '"DejaVu Sans"' : 'Arial, Helvetica' }}, sans-serif; color: #111; font-size: {{ $tegak ? '10pt' : '10.5pt' }}; background: {{ $pdf ? '#fff' : '#e5e7eb' }}; }
  .lembar { position: relative; box-sizing: content-box; width: {{ $W - 2 * $ph }}mm; height: {{ $H - 2 * $pv - ($pdf ? 0.5 : 0) }}mm; padding: {{ $pv }}mm {{ $ph }}mm; background: #fff; overflow: hidden; {{ $pdf ? '' : 'margin: 10mm auto; box-shadow: 0 4px 18px rgba(0,0,0,.15);' }} }
  .wm { position: absolute; left: 0; top: 0; box-sizing: content-box; width: {{ $W }}mm; height: {{ $H }}mm; text-align: center; z-index: 0; }
  .wm img { width: {{ $wm }}mm; height: {{ $wm }}mm; margin-top: {{ ($H - $wm) / 2 }}mm; opacity: .08; }
  .wm .teks { margin-top: {{ $H / 2 - 10 }}mm; font-size: {{ $tegak ? '28pt' : '40pt' }}; font-weight: bold; color: #000; opacity: .05; }
  .isi { position: relative; z-index: 1; }
  table { border-collapse: collapse; width: 100%; }
  .kop td { vertical-align: middle; padding: 0 0 2mm 0; }
  .kop { border-bottom: 2px solid #065f46; }
  .kampus { font-size: 13pt; font-weight: bold; color: #065f46; }
  .alamat { font-size: 8.5pt; color: #444; }
  .judul { font-size: 16pt; font-weight: bold; letter-spacing: 3px; color: #065f46; }
  .nomor { font-size: 9pt; }
  .judulbar { margin-top: 7mm; text-align: center; }
  .data { margin-top: 4mm; }
  .data td { padding: {{ $tegak ? '2.6mm' : '1.9mm' }} 0; vertical-align: top; }
  .data td.l { width: {{ $tegak ? '33mm' : '40mm' }}; color: #444; }
  .data td.t { width: 4mm; }
  .garis { border-bottom: 1px dotted #888; }
  .terbilang { font-style: italic; background: #f0fdf4; padding: 1.5mm 2mm !important; }
  .bawah { margin-top: 5mm; }
  .bawah td { vertical-align: top; }
  .jumlah { display: inline-block; border: 2px solid #065f46; padding: 2mm 5mm; font-size: 17pt; font-weight: bold; color: #065f46; }
  .ttd { text-align: center; font-size: 9.5pt; }
  .ttd .ruang { height: {{ $tegak ? '24mm' : '18mm' }}; }
  .void { position: absolute; left: 0; top: {{ $H / 2 - 15 }}mm; width: {{ $W }}mm; text-align: center; font-size: {{ $tegak ? '48pt' : '60pt' }}; font-weight: bold; color: #dc2626; opacity: .25; z-index: 2; }
  .kecil { font-size: 8pt; color: #555; }
  .kaki { position: absolute; left: {{ $ph }}mm; right: {{ $ph }}mm; bottom: 6mm; border-top: 1px solid #d1d5db; padding-top: 1.5mm; z-index: 1; }
  .tombol { text-align: center; margin: 6mm 0 0; font-family: Arial, sans-serif; }
  .tombol button { font-size: 11pt; padding: 8px 18px; border-radius: 8px; border: 0; background: #059669; color: #fff; cursor: pointer; }
  .tombol a { color: #047857; margin-left: 8px; }
  @media print { body { background: #fff; } .lembar { margin: 0; box-shadow: none; } .tombol { display: none; } }
</style></head>
<body>
@if (!$pdf)
  <div class="tombol"><button onclick="window.print()">Cetak kuitansi</button>
    <span class="kecil">Kertas {{ $tegak ? '14 × 21,7 cm (portrait)' : '21,7 × 14 cm (landscape)' }}, skala 100%, tanpa margin.</span>
    <a class="kecil" href="{{ route('pembayaran.cetak', [$k, 'o' => $tegak ? 'landscape' : 'portrait']) }}">Ganti ke {{ $tegak ? 'landscape' : 'portrait' }}</a></div>
@endif
<div class="lembar">
  <div class="wm">@if ($logo)<img src="{{ $logo }}" alt="">@else<div class="teks">{{ setting('campus_name') }}</div>@endif</div>
  @if ($k->status === 'void')<div class="void">VOID</div>@endif
  <div class="isi">
    <table class="kop"><tr>
      @if ($logo)<td style="width:16mm"><img src="{{ $logo }}" alt="" style="width:13mm;height:13mm"></td>@endif
      <td><div class="kampus">{{ setting('campus_name') }}</div><div class="alamat">{{ setting('alamat') ?: setting('tagline') }}</div></td>
      @unless ($tegak)<td style="width:70mm;text-align:right"><div class="judul">KUITANSI</div><div class="nomor">No. <b>{{ $k->no_kuitansi }}</b></div></td>@endunless
    </tr></table>
    @if ($tegak)<div class="judulbar"><div class="judul">KUITANSI</div><div class="nomor">No. <b>{{ $k->no_kuitansi }}</b></div></div>@endif

    <table class="data">
      <tr><td class="l">Telah terima dari</td><td class="t">:</td><td class="garis"><b>{{ $m->nama }}</b>{!! $tegak ? '<br>' : ' &nbsp;' !!}(NIM {{ $m->nim }})</td></tr>
      <tr><td class="l">Program studi</td><td class="t">:</td><td class="garis">{{ $m->prodi->nama }}</td></tr>
      <tr><td class="l">Uang sejumlah</td><td class="t">:</td><td class="terbilang">{{ ucfirst(trim(terbilang((int) $k->jumlah))) }} rupiah</td></tr>
      <tr><td class="l">Untuk pembayaran</td><td class="t">:</td><td class="garis">{{ $k->tagihan->jenisBiaya->nama }} — {{ $k->tagihan->periode }}</td></tr>
      <tr><td class="l">{{ $tegak ? 'Metode' : 'Metode / sisa tagihan' }}</td><td class="t">:</td><td class="garis">{{ $k->metode }}{{ $k->catatan ? ' (' . $k->catatan . ')' : '' }}@unless ($tegak) &nbsp;·&nbsp; sisa {{ rupiah($k->tagihan->sisa) }}@endunless</td></tr>
      @if ($tegak)<tr><td class="l">Sisa tagihan</td><td class="t">:</td><td class="garis">{{ rupiah($k->tagihan->sisa) }}</td></tr>@endif
    </table>

    @if ($tegak)
      <div style="margin-top:10mm;text-align:center"><div class="jumlah">{{ rupiah($k->jumlah) }}</div>
        @if ($k->status === 'void')<div class="kecil" style="color:#b91c1c;margin-top:2mm">Dibatalkan: {{ $k->void_alasan }}</div>@endif</div>
      <div class="ttd" style="margin-top:10mm">{{ $kota ? $kota . ', ' : '' }}{{ tgl_panjang($k->tanggal) }}</div>
      <table class="bawah" style="margin-top:2mm"><tr>
        <td class="ttd" style="width:50%">Penyetor<div class="ruang"></div>( {{ $m->nama }} )</td>
        <td class="ttd">Petugas Keuangan<div class="ruang"></div>( {{ $k->petugas->nama ?? '................' }} )</td>
      </tr></table>
    @else
      <table class="bawah"><tr>
        <td style="width:80mm; padding-top:6mm"><div class="jumlah">{{ rupiah($k->jumlah) }}</div>
          @if ($k->status === 'void')<div class="kecil" style="color:#b91c1c;margin-top:2mm">Dibatalkan: {{ $k->void_alasan }}</div>@endif</td>
        <td class="ttd">&nbsp;<br>Penyetor<div class="ruang"></div>( {{ $m->nama }} )</td>
        <td class="ttd">{{ $kota ? $kota . ', ' : '' }}{{ tgl_panjang($k->tanggal) }}<br>Petugas Keuangan<div class="ruang"></div>( {{ $k->petugas->nama ?? '................' }} )</td>
      </tr></table>
    @endif
  </div>
  <div class="kecil kaki">Dicetak {{ now()->format('d/m/Y H:i') }} · {{ setting('app_name') }} · Simpan kuitansi ini sebagai bukti pembayaran yang sah.</div>
</div>
</body></html>
