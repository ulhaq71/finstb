<?php

namespace App\Console\Commands;

use App\Services\MenuDefaults;
use App\Services\RefData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Pindahkan data dari database SIKAMPUS lama (PHP native) ke Finstb.
 * Isi LEGACY_DB_* di .env, lalu: php artisan finstb:import-legacy
 */
class ImportLegacy extends Command
{
    protected $signature = 'finstb:import-legacy {--lampiran= : Folder storage/lampiran aplikasi lama untuk disalin} {--force : Lewati konfirmasi}';
    protected $description = 'Impor data dari database SIKAMPUS lama (ID dipertahankan)';

    private const TABLES = ['prodi', 'akun_anggaran', 'jenis_biaya', 'mahasiswa', 'users', 'beasiswa', 'potongan_mhs', 'tagihan', 'cicilan', 'pembayaran',
        'unit_kerja', 'sumber_dana', 'rka_dokumen', 'rka_item', 'penerimaan_lain', 'pengeluaran', 'audit_log'];

    public function handle(): int
    {
        config(['database.connections.legacy' => [
            'driver' => env('LEGACY_DB_DRIVER', 'mysql'), 'host' => env('LEGACY_DB_HOST', '127.0.0.1'), 'port' => env('LEGACY_DB_PORT', 3306),
            'database' => env('LEGACY_DB_DATABASE', 'sikampus'), 'username' => env('LEGACY_DB_USERNAME', 'root'), 'password' => env('LEGACY_DB_PASSWORD', ''),
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
        ]]);
        $old = DB::connection('legacy');
        try { $old->getPdo(); } catch (\Throwable $e) { $this->error('Tidak bisa terhubung ke database lama: ' . $e->getMessage()); return 1; }

        if (DB::table('tagihan')->exists() && !$this->option('force') && !$this->confirm('Database Finstb sudah berisi data. Data dengan tabel yang sama akan DIHAPUS lalu diganti data lama. Lanjutkan?')) return 1;

        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $t) {
            if (!$old->getSchemaBuilder()->hasTable($t)) { $this->line("- $t: tidak ada di database lama, dilewati"); continue; }
            $cols = Schema::getColumnListing($t);
            DB::table($t)->delete();
            $n = 0;
            $old->table($t)->orderBy('id')->chunk(1000, function ($rows) use ($t, $cols, &$n) {
                $batch = [];
                foreach ($rows as $r) {
                    $r = (array) $r;
                    if ($t === 'users') { $r['password'] = $r['password_hash'] ?? ''; unset($r['password_hash']); }
                    if (in_array('updated_at', $cols, true) && !isset($r['updated_at'])) $r['updated_at'] = $r['created_at'] ?? now();
                    if (in_array('created_at', $cols, true) && empty($r['created_at'])) $r['created_at'] = now();
                    $batch[] = array_intersect_key($r, array_flip($cols));
                }
                DB::table($t)->insert($batch);
                $n += count($batch);
            });
            $this->info("✓ $t: $n baris");
        }
        Schema::enableForeignKeyConstraints();

        // Sesuaikan auto-increment (MySQL) agar ID baru tidak bentrok.
        if (DB::getDriverName() === 'mysql') {
            foreach (self::TABLES as $t) {
                $max = (int) DB::table($t)->max('id');
                DB::statement("ALTER TABLE `$t` AUTO_INCREMENT = " . ($max + 1));
            }
        }
        RefData::seed();
        MenuDefaults::seed();

        if ($dir = $this->option('lampiran')) {
            if (File::isDirectory($dir)) {
                File::ensureDirectoryExists(storage_path('app/private/lampiran'));
                foreach (File::files($dir) as $f) if (preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $f->getFilename())) File::copy($f->getPathname(), storage_path('app/private/lampiran/' . $f->getFilename()));
                $this->info('✓ lampiran pengeluaran disalin');
            } else $this->warn("Folder lampiran $dir tidak ditemukan.");
        }
        $this->info('Selesai. Kata sandi pengguna lama tetap berlaku (pastikan HASH_VERIFY=false di .env).');
        return 0;
    }
}
