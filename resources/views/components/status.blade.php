@props(['s'])
@php
$map = [
  'lunas' => ['ok', 'Lunas'], 'sebagian' => ['warn', 'Sebagian'], 'belum' => ['bad', 'Belum bayar'], 'batal' => ['mute', 'Batal'],
  'valid' => ['ok', 'Valid'], 'void' => ['mute', 'Void'],
  'draft' => ['mute', 'Draft'], 'diajukan' => ['warn', 'Diajukan'], 'disahkan' => ['ok', 'Disahkan'], 'digantikan' => ['mute', 'Digantikan'],
  'diverifikasi' => ['info', 'Diverifikasi'], 'disetujui' => ['info', 'Disetujui'], 'dibayar' => ['ok', 'Dibayar'], 'ditolak' => ['bad', 'Ditolak'],
  'aktif' => ['ok', 'Aktif'], 'cuti' => ['warn', 'Cuti'], 'lulus' => ['info', 'Lulus'], 'nonaktif' => ['mute', 'Nonaktif'],
  'telat' => ['bad', 'Terlambat'], 'posted' => ['ok', 'Posted'],
];
[$c, $t] = $map[$s] ?? ['mute', ucfirst($s)];
@endphp
<span class="badge-{{ $c }}"><span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>{{ $t }}</span>
