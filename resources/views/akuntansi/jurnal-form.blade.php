<x-app title="Buat Jurnal">
  @php($old = old('baris', [['coa_id' => '', 'keterangan' => '', 'debit' => '', 'kredit' => ''], ['coa_id' => '', 'keterangan' => '', 'debit' => '', 'kredit' => '']]))
  <form method="post" action="{{ route('akuntansi.jurnal.store') }}" class="space-y-6"
    x-data="{
      baris: @js(array_values($old)),
      num(v) { return parseInt(String(v ?? '').replace(/[^0-9]/g, '')) || 0 },
      get td() { return this.baris.reduce((a, b) => a + this.num(b.debit), 0) },
      get tk() { return this.baris.reduce((a, b) => a + this.num(b.kredit), 0) },
      fmt(n) { return 'Rp ' + n.toLocaleString('id-ID') },
      tambah() { this.baris.push({ coa_id: '', keterangan: '', debit: '', kredit: '' }) },
      hapus(i) { if (this.baris.length > 2) this.baris.splice(i, 1) },
      seimbangkan(i) { const s = this.td - this.tk; const b = this.baris[i]; b.debit = ''; b.kredit = '';
        const s2 = this.td - this.tk; if (s2 > 0) b.kredit = s2.toLocaleString('id-ID'); else if (s2 < 0) b.debit = (-s2).toLocaleString('id-ID') },
      rp(e, i, f) { const n = this.num(e.target.value); this.baris[i][f] = n ? n.toLocaleString('id-ID') : ''; if (n) this.baris[i][f === 'debit' ? 'kredit' : 'debit'] = '' },
    }">@csrf
    <div class="card card-body grid gap-4 sm:grid-cols-4">
      <div class="fg"><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required></div>
      <div class="fg"><label class="label">Jenis</label><select name="sumber" class="input">
        @foreach (['manual' => 'Jurnal umum', 'saldo_awal' => 'Saldo awal', 'penyesuaian' => 'Penyesuaian'] as $k => $l)<option value="{{ $k }}" @selected(old('sumber') === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="fg sm:col-span-2"><label class="label">Keterangan</label><input name="keterangan" value="{{ old('keterangan') }}" class="input" required maxlength="255" placeholder="mis. Bayar listrik bulan Desember"></div>
      <div class="fg"><label class="label">No. referensi / bukti (opsional)</label><input name="ref" value="{{ old('ref') }}" class="input" maxlength="40"></div>
    </div>

    <div class="card">
      <div class="card-head"><div><div class="card-title">Rincian akun</div><div class="card-sub">Isi debit <i>atau</i> kredit di setiap baris. Total debit harus sama dengan total kredit.</div></div></div>
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th class="w-[34%]">Akun</th><th>Keterangan baris (opsional)</th><th class="num w-44">Debit</th><th class="num w-44">Kredit</th><th class="w-20"></th></tr></thead>
        <tbody>
          <template x-for="(b, i) in baris" :key="i">
            <tr>
              <td><select :name="`baris[${i}][coa_id]`" x-model="b.coa_id" class="input py-1.5" required>
                <option value="">— pilih akun —</option>
                @foreach ($akun->groupBy('kategori') as $kat => $list)<optgroup label="{{ \App\Services\Akuntansi::KATEGORI[$kat] ?? $kat }}">@foreach ($list as $c)<option value="{{ $c->id }}">{{ $c->label() }}</option>@endforeach</optgroup>@endforeach
              </select></td>
              <td><input :name="`baris[${i}][keterangan]`" x-model="b.keterangan" class="input py-1.5" maxlength="255"></td>
              <td><input :name="`baris[${i}][debit]`" :value="b.debit" @input="rp($event, i, 'debit')" inputmode="numeric" class="input py-1.5 text-right" placeholder="0"></td>
              <td><input :name="`baris[${i}][kredit]`" :value="b.kredit" @input="rp($event, i, 'kredit')" inputmode="numeric" class="input py-1.5 text-right" placeholder="0"></td>
              <td class="text-right whitespace-nowrap">
                <button type="button" class="btn btn-sm w-9 h-9 p-0 justify-center font-bold" title="Isi selisih di baris ini" @click="seimbangkan(i)">=</button>
                <button type="button" class="btn btn-sm w-9 h-9 p-0 justify-center" title="Hapus baris" @click="hapus(i)" :disabled="baris.length <= 2"><x-icon name="x" class="w-4 h-4" /></button>
              </td>
            </tr>
          </template>
        </tbody>
        <tfoot><tr class="font-semibold">
          <td><button type="button" class="btn btn-sm" @click="tambah()"><x-icon name="plus" class="w-4 h-4" /> Tambah baris</button></td>
          <td class="text-right">Total</td>
          <td class="num" x-text="fmt(td)"></td><td class="num" x-text="fmt(tk)"></td><td></td>
        </tr></tfoot>
      </table></div>
      <div class="px-5 py-3 text-sm" :class="td === tk && td > 0 ? 'text-brand-700 dark:text-brand-300' : 'text-red-600'"
        x-text="td === tk && td > 0 ? 'Seimbang ✓' : (td === 0 ? 'Isi nominal debit dan kredit.' : 'Selisih ' + fmt(Math.abs(td - tk)))"></div>
    </div>
    <div class="flex gap-2"><button class="btn-primary disabled:opacity-40 disabled:cursor-not-allowed" :disabled="td !== tk || td === 0">Simpan jurnal</button><a href="{{ route('akuntansi.jurnal') }}" class="btn">Batal</a></div>
  </form>
</x-app>
