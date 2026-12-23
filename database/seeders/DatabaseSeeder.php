<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\MenuDefaults;
use App\Services\RefData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Data awal wajib: kode rekening, sumber dana, unit kerja, menu bawaan, dan akun admin. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        RefData::seed();
        MenuDefaults::seed();
        if (!User::where('role', 'admin')->exists()) {
            $pw = env('FINSTB_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
            User::create(['username' => 'admin', 'nama' => 'Administrator Keuangan', 'password' => $pw, 'role' => 'admin', 'must_change' => !env('FINSTB_ADMIN_PASSWORD')]);
            $this->command?->warn("Akun admin dibuat → username: admin  kata sandi: $pw  (catat sekarang, wajib diganti saat login pertama)");
        }
    }
}
