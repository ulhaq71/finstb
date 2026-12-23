<x-app title="Pengingat WhatsApp">
  <div class="card">
    <form method="get" class="flex flex-wrap items-end gap-3 p-5 border-b border-slate-100 dark:border-slate-800">
      <div><label class="label">Tampilkan</label><select name="mode" class="input">
        <option value="semua" @selected($mode === 'semua')>Terlambat + segera jatuh tempo</option>
        <option value="lewat" @selected($mode === 'lewat')>Sudah lewat jatuh tempo</option>
        <option value="segera" @selected($mode === 'segera')>Segera jatuh tempo</option></select></div>
      <div><label class="label">"Segera" = dalam (hari)</label><input type="number" name="hari" min="1" max="60" value="{{ $hari }}" class="input w-28"></div>
      <div><label class="label">Prodi</label><select name="prodi" class="input"><option value="">Semua</option>@foreach ($prodi as $p)<option value="{{ $p->id }}" @selected(request('prodi') == $p->id)>{{ $p->kode }}</option>@endforeach</select></div>
      <button class="btn">Terapkan</button>
    </form>
    <div class="px-5 py-3 text-sm text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/40 flex gap-2 items-start">
      <x-icon name="chat" class="w-5 h-5 text-brand-600" />
      <div>Tombol <b>Kirim</b> membuka WhatsApp dengan pesan yang sudah terisi. Anda tinggal menekan kirim. Isi pesan bisa diubah di <a href="{{ route('pengaturan.index') }}">Pengaturan</a>.
        @if ($tanpaHp) <b>{{ $tanpaHp }}</b> mahasiswa belum memiliki nomor HP yang valid.@endif</div>
    </div>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Mahasiswa</th><th>Prodi</th><th>Jatuh tempo terdekat</th><th class="num">Sisa tagihan</th><th>Terakhir diingatkan</th><th></th></tr></thead>
      <tbody>
        @forelse ($rows as $r)
          <tr><td><a href="{{ route('mahasiswa.show', $r->id) }}" class="font-semibold">{{ $r->nim }}</a><div class="text-xs text-slate-500">{{ $r->nama }}</div></td><td>{{ $r->pk }}</td>
            <td>{{ tgl($r->due) }} <x-status :s="$r->due < $today ? 'telat' : 'sebagian'" /></td>
            <td class="num">{{ rupiah($r->sisa) }}</td>
            <td class="text-sm">{{ isset($last['mid=' . $r->id]) ? tgl($last['mid=' . $r->id], 'd/m/Y H:i') : 'belum pernah' }}</td>
            <td class="text-right">@if (wa_number($r->hp))<a class="btn-primary btn-sm" target="_blank" rel="noopener noreferrer" href="{{ route('wa.index', ['kirim' => $r->id]) }}"><x-icon name="chat" class="w-4 h-4" /> Kirim</a>
              @else<span class="badge-mute">No. HP kosong</span>@endif</td></tr>
        @empty
          <tr><td colspan="6"><x-empty icon="check" text="Tidak ada mahasiswa yang perlu diingatkan. 🎉" /></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</x-app>
