<x-app title="Pengaturan">
  <form method="post" action="{{ route('pengaturan.update') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-2">@csrf @method('put')
    <div class="card card-body">
      <h3 class="card-title mb-4">Identitas</h3>
      <div class="fg" x-data="{ pv: null }">
        <label class="label">Logo kampus</label>
        <div class="flex items-center gap-4">
          <template x-if="pv"><img :src="pv" alt="Pratinjau logo" class="w-16 h-16 rounded-xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700"></template>
          <template x-if="!pv"><x-brand box="w-16 h-16 rounded-xl" icon="w-8 h-8" /></template>
          <div class="min-w-0 flex-1">
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="input text-sm" @change="pv = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
            <p class="hint">PNG, JPG, atau WEBP, maks. 1 MB. Sebaiknya persegi dengan latar transparan. Tampil di menu samping, halaman login, kuitansi, dan laporan PDF.</p>
            @if (logo_url())<label class="mt-1 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="hapus_logo" value="1" class="rounded"> Hapus logo (kembali ke ikon bawaan)</label>@endif
          </div>
        </div>
        @error('logo')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
      </div>
      <div class="fg"><label class="label">Nama aplikasi</label><input name="app_name" value="{{ old('app_name', $s['app_name']) }}" class="input" required></div>
      <div class="fg"><label class="label">Nama kampus</label><input name="campus_name" value="{{ old('campus_name', $s['campus_name']) }}" class="input" required></div>
      <div class="fg"><label class="label">Tagline</label><input name="tagline" value="{{ old('tagline', $s['tagline']) }}" class="input"></div>
      <div class="fg"><label class="label">Alamat (tampil di kuitansi)</label><input name="alamat" value="{{ old('alamat', $s['alamat']) }}" class="input"></div>
      <div class="grid grid-cols-2 gap-4">
        <div class="fg"><label class="label">Kota (tanda tangan kuitansi)</label><input name="kota_kuitansi" value="{{ old('kota_kuitansi', $s['kota_kuitansi'] ?? '') }}" class="input" placeholder="mis. Pematangsiantar"></div>
        <div class="fg"><label class="label">Orientasi cetak kuitansi</label>
          <select name="kuitansi_orientasi" class="input">
            @foreach (['portrait' => 'Portrait (14 × 21,7 cm)', 'landscape' => 'Landscape (21,7 × 14 cm)'] as $v => $t)
              <option value="{{ $v }}" @selected(old('kuitansi_orientasi', $s['kuitansi_orientasi'] ?? 'portrait') === $v)>{{ $t }}</option>
            @endforeach
          </select></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div class="fg"><label class="label">Awalan no. kuitansi</label><input name="kuitansi_prefix" value="{{ old('kuitansi_prefix', $s['kuitansi_prefix']) }}" class="input"></div>
        <div class="fg"><label class="label">Awalan no. bukti pengeluaran</label><input name="bukti_prefix" value="{{ old('bukti_prefix', $s['bukti_prefix']) }}" class="input"></div>
      </div>
      <div class="fg"><label class="label">Target tingkat penagihan (%)</label><input type="number" name="target_penagihan" value="{{ old('target_penagihan', $s['target_penagihan']) }}" class="input w-32"></div>
    </div>
    <div class="card card-body">
      <h3 class="card-title mb-4">Anggaran (RKAT)</h3>
      <div class="fg"><label class="label">Batas persetujuan Admin (Rp)</label><input name="batas_ketua" value="{{ old('batas_ketua', $s['batas_ketua']) }}" data-rupiah class="input">
        <p class="hint">Pengeluaran di atas nominal ini wajib disetujui Ketua.</p></div>
      <label class="flex items-start gap-2 text-sm mb-6"><input type="checkbox" name="blokir_lewat_pagu" value="1" class="rounded text-brand-600 mt-0.5" @checked($s['blokir_lewat_pagu'] === '1')> Blokir pengajuan yang melebihi sisa pagu RKAT</label>
      <h3 class="card-title mb-4">Pengingat WhatsApp</h3>
      <div class="fg"><label class="label">"Segera jatuh tempo" = dalam (hari)</label><input type="number" name="wa_hari_sebelum" value="{{ old('wa_hari_sebelum', $s['wa_hari_sebelum']) }}" class="input w-32"></div>
      <div class="fg"><label class="label">Pesan pengingat</label><textarea name="wa_pengingat" rows="5" class="input text-sm">{{ old('wa_pengingat', $s['wa_pengingat']) }}</textarea>
        <p class="hint">Penampung: {nama} {nim} {sisa} {jatuh_tempo} {kampus}</p></div>
      <div class="fg"><label class="label">Pesan kuitansi</label><textarea name="wa_kuitansi" rows="4" class="input text-sm">{{ old('wa_kuitansi', $s['wa_kuitansi']) }}</textarea>
        <p class="hint">Penampung: {nama} {nim} {biaya} {jumlah} {tanggal} {kuitansi} {sisa} {kampus}</p></div>
    </div>
    <div class="card card-body xl:col-span-2" id="akuntansi">
      <h3 class="card-title mb-1">Akuntansi (jurnal otomatis)</h3>
      <p class="text-sm text-slate-500 mb-4">Setiap pembayaran mahasiswa dijurnal: <b>debit</b> akun kas/bank sesuai metode bayar, <b>kredit</b> akun pendapatan dari jenis biayanya. Pengeluaran yang dibayar dan penerimaan lain memakai akun kas di bawah (bisa diganti saat transaksi).</p>
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="fg"><label class="label">Awal tahun buku</label><select name="bulan_awal_buku" class="input">@for ($i = 1; $i <= 12; $i++)<option value="{{ $i }}" @selected((int) old('bulan_awal_buku', $s['bulan_awal_buku']) === $i)>{{ bulan_nama($i, true) }}</option>@endfor</select></div>
        @foreach (['coa_tunai' => 'Kas untuk bayar Tunai', 'coa_transfer' => 'Bank untuk Transfer Bank', 'coa_va' => 'Bank untuk Virtual Account', 'coa_qris' => 'Bank untuk QRIS', 'coa_lainnya' => 'Kas untuk metode Lainnya', 'coa_kas_keluar' => 'Kas/bank default pengeluaran', 'coa_kas_masuk' => 'Kas/bank default penerimaan lain'] as $k => $l)
          <div class="fg"><label class="label">{{ $l }}</label><select name="{{ $k }}" class="input">@foreach ($kas as $c)<option value="{{ $c->kode }}" @selected(old($k, $s[$k]) === $c->kode)>{{ $c->label() }}</option>@endforeach</select></div>
        @endforeach
        <div class="fg"><label class="label">Pendapatan jika jenis biaya belum dipetakan</label><select name="coa_pendapatan_default" class="input">@foreach ($pend as $c)<option value="{{ $c->kode }}" @selected(old('coa_pendapatan_default', $s['coa_pendapatan_default']) === $c->kode)>{{ $c->label() }}</option>@endforeach</select></div>
      </div>
    </div>
    <div class="xl:col-span-2"><button class="btn-primary">Simpan pengaturan</button></div>
  </form>

  <form method="post" action="{{ route('pengaturan.kosongkan') }}" class="card card-body mt-8 border-red-200 dark:border-red-900/60"
        x-data="{ g: @js(old('grup', [])), k: '' }" data-confirm="Data yang dipilih akan dihapus permanen. Lanjutkan?">@csrf
    <h3 class="card-title text-red-700 dark:text-red-400 flex items-center gap-2"><x-icon name="trash" class="w-5 h-5" /> Kosongkan data</h3>
    <p class="text-sm text-slate-500 mt-1 mb-4">Untuk menghapus data simulasi sebelum memasukkan data riil. Akun admin, kode rekening, sumber dana, menu, dan pengaturan tidak ikut terhapus. Penghapusan <b>tidak bisa dibatalkan</b>, jadi cadangkan database dulu (misalnya ekspor lewat phpMyAdmin).</p>
    <div class="grid sm:grid-cols-2 gap-3">
      @foreach ($grupReset as $key => [$label, $ket])
        <label class="flex gap-3 rounded-xl border border-slate-200 dark:border-slate-700 p-3 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50">
          <input type="checkbox" name="grup[]" value="{{ $key }}" x-model="g" class="mt-1 rounded text-red-600">
          <span><span class="font-medium">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $ket }}</span></span>
        </label>
      @endforeach
    </div>
    <div class="grid sm:grid-cols-2 gap-4 mt-4">
      <div class="fg"><label class="label">Ketik <b>KOSONGKAN</b> untuk konfirmasi</label><input name="konfirmasi" x-model="k" class="input" autocomplete="off"></div>
      <div class="fg"><label class="label">Kata sandi Anda</label><input type="password" name="password" class="input" autocomplete="current-password"></div>
    </div>
    @if ($errors->hasAny(['grup', 'konfirmasi', 'password']))<p class="text-sm text-red-600">{{ $errors->first('grup') ?: ($errors->first('konfirmasi') ?: $errors->first('password')) }}</p>@endif
    <div><button class="btn-danger mt-2" :disabled="!g.length || k !== 'KOSONGKAN'">Kosongkan data terpilih</button></div>
  </form>
</x-app>
