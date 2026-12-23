<x-app title="Impor Mahasiswa">
  <div class="card card-body max-w-2xl">
    <h3 class="card-title">Impor dari CSV</h3>
    <ol class="list-decimal pl-5 text-sm text-slate-600 dark:text-slate-400 my-4 space-y-1">
      <li>Unduh <a href="{{ route('mahasiswa.import.template') }}">template CSV</a> lalu isi di Excel.</li>
      <li>Kolom: <b>nim, nama, kode_prodi, angkatan</b>, opsional <b>email, hp</b>. Pemisah koma atau titik koma.</li>
      <li>Kode prodi yang tersedia: @foreach ($prodi as $p)<code class="badge-mute">{{ $p->kode }}</code> @endforeach</li>
    </ol>
    <form method="post" enctype="multipart/form-data" action="{{ route('mahasiswa.import.store') }}">@csrf
      <div class="fg"><input type="file" name="csv" accept=".csv,text/csv" required class="block text-sm file:btn file:mr-3"></div>
      <label class="flex items-center gap-2 text-sm mb-5"><input type="checkbox" name="timpa" value="1" class="rounded text-brand-600"> Perbarui data jika NIM sudah ada</label>
      <div class="flex gap-2"><button class="btn-primary">Impor</button><a href="{{ route('mahasiswa.index') }}" class="btn">Batal</a></div>
    </form>
  </div>
</x-app>
