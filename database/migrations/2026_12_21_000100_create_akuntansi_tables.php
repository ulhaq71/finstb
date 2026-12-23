<?php

use App\Services\Akuntansi;
use App\Services\MenuDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modul akuntansi: bagan akun (COA), jurnal umum, dan pemetaan transaksi ke akun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coa', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 150);
            $t->char('normal', 1)->default('D');          // D | K
            $t->boolean('postable')->default(true);         // false = akun induk / judul kelompok
            $t->string('kategori', 20);                     // aset | kewajiban | aset_bersih | pendapatan | beban | pendapatan_lain | beban_lain
            $t->unsignedBigInteger('anggaran')->default(0); // anggaran per tahun (untuk laporan aktivitas)
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('jurnal', function (Blueprint $t) {
            $t->id();
            $t->string('no_jurnal', 30)->unique();
            $t->date('tanggal');
            $t->string('keterangan', 255);
            $t->string('sumber', 20)->default('manual');   // manual | saldo_awal | penyesuaian | pembayaran | pengeluaran | penerimaan
            $t->unsignedBigInteger('sumber_id')->nullable();
            $t->string('ref', 40)->nullable();
            $t->string('status', 10)->default('posted');   // posted | void
            $t->string('void_alasan', 255)->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
            $t->index(['status', 'tanggal']);
            $t->unique(['sumber', 'sumber_id']);
        });

        Schema::create('jurnal_detail', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $t->foreignId('coa_id')->constrained('coa');
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('kredit')->default(0);
            $t->string('keterangan', 255)->nullable();
            $t->index('coa_id');
        });

        Schema::table('akun_anggaran', fn (Blueprint $t) => $t->foreignId('coa_id')->nullable()->after('kelompok')->constrained('coa')->nullOnDelete());
        Schema::table('pengeluaran', fn (Blueprint $t) => $t->foreignId('kas_coa_id')->nullable()->after('tanggal_bayar')->constrained('coa')->nullOnDelete());
        Schema::table('penerimaan_lain', fn (Blueprint $t) => $t->foreignId('kas_coa_id')->nullable()->constrained('coa')->nullOnDelete());

        Akuntansi::seedCoa();
        MenuDefaults::tambahYangBaru();
    }

    public function down(): void
    {
        Schema::table('penerimaan_lain', fn (Blueprint $t) => $t->dropConstrainedForeignId('kas_coa_id'));
        Schema::table('pengeluaran', fn (Blueprint $t) => $t->dropConstrainedForeignId('kas_coa_id'));
        Schema::table('akun_anggaran', fn (Blueprint $t) => $t->dropConstrainedForeignId('coa_id'));
        Schema::dropIfExists('jurnal_detail');
        Schema::dropIfExists('jurnal');
        Schema::dropIfExists('coa');
    }
};
