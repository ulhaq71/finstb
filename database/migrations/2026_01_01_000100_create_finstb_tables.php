<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prodi', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 120);
            $t->string('jenjang', 10)->default('S1');
            $t->timestamps();
        });

        Schema::create('mahasiswa', function (Blueprint $t) {
            $t->id();
            $t->string('nim', 30)->unique();
            $t->string('nama', 150);
            $t->foreignId('prodi_id')->constrained('prodi');
            $t->unsignedSmallInteger('angkatan');
            $t->string('status', 10)->default('aktif'); // aktif | cuti | lulus | nonaktif
            $t->string('email', 150)->nullable();
            $t->string('hp', 30)->nullable();
            $t->timestamps();
            $t->index(['prodi_id', 'angkatan']);
        });

        Schema::create('akun_anggaran', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 150);
            $t->string('jenis', 10); // pendapatan | belanja
            $t->string('kelompok', 80)->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('jenis_biaya', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 120);
            $t->unsignedBigInteger('nominal_default')->default(0);
            $t->boolean('aktif')->default(true);
            $t->foreignId('akun_id')->nullable()->constrained('akun_anggaran')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('tagihan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mahasiswa_id')->constrained('mahasiswa');
            $t->foreignId('jenis_biaya_id')->constrained('jenis_biaya');
            $t->string('periode', 30);
            $t->unsignedBigInteger('jumlah');
            $t->unsignedBigInteger('terbayar')->default(0);
            $t->date('jatuh_tempo');
            $t->string('status', 10)->default('belum'); // belum | sebagian | lunas | batal
            $t->unsignedBigInteger('jumlah_awal')->nullable();
            $t->unsignedBigInteger('potongan')->default(0);
            $t->string('ket_potongan', 150)->nullable();
            $t->timestamps();
            $t->unique(['mahasiswa_id', 'jenis_biaya_id', 'periode']);
            $t->index(['status', 'jatuh_tempo']);
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->string('no_kuitansi', 30)->unique();
            $t->foreignId('tagihan_id')->constrained('tagihan');
            $t->unsignedBigInteger('jumlah');
            $t->date('tanggal');
            $t->string('metode', 20);
            $t->string('catatan', 255)->nullable();
            $t->string('status', 8)->default('valid'); // valid | void
            $t->string('void_alasan', 255)->nullable();
            $t->unsignedBigInteger('void_oleh')->nullable();
            $t->dateTime('void_at')->nullable();
            $t->unsignedBigInteger('dibuat_oleh');
            $t->timestamps();
            $t->index(['tanggal', 'status']);
        });

        Schema::create('cicilan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $t->unsignedSmallInteger('urutan');
            $t->unsignedBigInteger('jumlah');
            $t->date('jatuh_tempo');
            $t->timestamps();
            $t->unique(['tagihan_id', 'urutan']);
        });

        Schema::create('beasiswa', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 120);
            $t->string('tipe', 8)->default('persen'); // persen | nominal
            $t->unsignedBigInteger('nilai')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('potongan_mhs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mahasiswa_id')->constrained('mahasiswa');
            $t->foreignId('beasiswa_id')->constrained('beasiswa');
            $t->foreignId('jenis_biaya_id')->nullable()->constrained('jenis_biaya'); // NULL = semua jenis biaya
            $t->string('periode', 30)->nullable(); // NULL = semua periode
            $t->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('aksi', 50);
            $t->string('detail', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });

        // ===================== RKAT / Anggaran =====================
        Schema::create('unit_kerja', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 120);
            $t->foreignId('prodi_id')->nullable()->unique()->constrained('prodi')->nullOnDelete();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('sumber_dana', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 120);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('rka_dokumen', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedSmallInteger('versi');
            $t->string('status', 12)->default('draft'); // draft | diajukan | disahkan | digantikan
            $t->string('catatan', 255)->nullable();
            $t->unsignedBigInteger('dibuat_oleh');
            $t->dateTime('diajukan_at')->nullable();
            $t->unsignedBigInteger('disahkan_oleh')->nullable();
            $t->dateTime('disahkan_at')->nullable();
            $t->timestamps();
            $t->unique(['tahun', 'versi']);
        });

        Schema::create('rka_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dokumen_id')->constrained('rka_dokumen')->cascadeOnDelete();
            $t->foreignId('unit_id')->constrained('unit_kerja');
            $t->foreignId('akun_id')->constrained('akun_anggaran');
            $t->foreignId('sumber_dana_id')->constrained('sumber_dana');
            for ($i = 1; $i <= 12; $i++) {
                $t->unsignedBigInteger('m' . $i)->default(0);
            }
            $t->string('keterangan', 255)->nullable();
            $t->timestamps();
            $t->unique(['dokumen_id', 'unit_id', 'akun_id', 'sumber_dana_id'], 'uq_rka_item');
        });

        Schema::create('penerimaan_lain', function (Blueprint $t) {
            $t->id();
            $t->string('no_bukti', 30)->unique();
            $t->date('tanggal');
            $t->foreignId('unit_id')->constrained('unit_kerja');
            $t->foreignId('akun_id')->constrained('akun_anggaran');
            $t->foreignId('sumber_dana_id')->constrained('sumber_dana');
            $t->unsignedBigInteger('jumlah');
            $t->string('uraian', 255);
            $t->string('status', 8)->default('valid');
            $t->string('void_alasan', 255)->nullable();
            $t->unsignedBigInteger('dibuat_oleh');
            $t->timestamps();
            $t->index(['tanggal', 'status']);
        });

        Schema::create('pengeluaran', function (Blueprint $t) {
            $t->id();
            $t->string('no_bukti', 30)->unique();
            $t->date('tanggal');
            $t->foreignId('unit_id')->constrained('unit_kerja');
            $t->foreignId('akun_id')->constrained('akun_anggaran');
            $t->foreignId('sumber_dana_id')->constrained('sumber_dana');
            $t->unsignedBigInteger('jumlah');
            $t->string('uraian', 255);
            $t->string('penerima', 150)->nullable();
            $t->string('status', 12)->default('diajukan'); // diajukan | diverifikasi | disetujui | dibayar | ditolak | batal
            $t->unsignedBigInteger('pengaju_id');
            $t->unsignedBigInteger('verifikator_id')->nullable();
            $t->dateTime('verif_at')->nullable();
            $t->unsignedBigInteger('penyetuju_id')->nullable();
            $t->dateTime('setuju_at')->nullable();
            $t->unsignedBigInteger('pembayar_id')->nullable();
            $t->date('tanggal_bayar')->nullable();
            $t->string('alasan_tolak', 255)->nullable();
            $t->string('lampiran', 80)->nullable();
            $t->string('lampiran_nama', 120)->nullable();
            $t->timestamps();
            $t->index(['status', 'tanggal']);
            $t->index(['akun_id', 'unit_id']);
        });

        // ===================== Fitur baru: menu dinamis, halaman kustom, pengaturan, pengumuman =====================
        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('menus')->cascadeOnDelete(); // null = judul grup
            $t->string('label', 80);
            $t->string('icon', 30)->nullable();
            $t->string('tipe', 10)->default('route'); // route | url | page | group
            $t->string('target', 255)->nullable();   // nama route, URL, atau slug halaman
            $t->json('roles')->nullable();            // null = semua peran
            $t->unsignedInteger('urutan')->default(0);
            $t->boolean('aktif')->default(true);
            $t->boolean('tab_baru')->default(false);
            $t->boolean('sistem')->default(false);    // menu bawaan (tidak bisa dihapus, hanya disembunyikan)
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->string('judul', 150);
            $t->longText('konten')->nullable(); // Markdown
            $t->json('roles')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 80)->primary();
            $t->text('value')->nullable();
        });

        Schema::create('pengumuman', function (Blueprint $t) {
            $t->id();
            $t->string('judul', 150);
            $t->text('isi');
            $t->string('tipe', 10)->default('info'); // info | penting | sukses
            $t->json('roles')->nullable();
            $t->date('mulai')->nullable();
            $t->date('selesai')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pengumuman', 'settings', 'pages', 'menus', 'pengeluaran', 'penerimaan_lain', 'rka_item', 'rka_dokumen', 'sumber_dana', 'unit_kerja',
            'audit_log', 'potongan_mhs', 'beasiswa', 'cicilan', 'pembayaran', 'tagihan', 'jenis_biaya', 'akun_anggaran', 'mahasiswa', 'prodi'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
