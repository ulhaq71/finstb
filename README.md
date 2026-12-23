# Finstb — Sistem Keuangan Kampus STIMIK Tunas Bangsa

Versi baru dari SIKAMPUS, dibangun ulang dengan **Laravel 12 + PHP 8.2**, tampilan modern (Tailwind, mode gelap), grafik interaktif, dan menu yang bisa diatur sendiri dari aplikasi.

## Kebutuhan
- PHP 8.2 atau lebih baru (ekstensi: pdo_mysql/pdo_sqlite, mbstring, gd, zip, xml, intl disarankan)
- Composer 2
- MySQL/MariaDB (atau SQLite untuk coba-coba)
- Node.js **tidak wajib**: aset tampilan sudah di-build di `public/build`.

## Instalasi
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# atur DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate
php artisan db:seed                 # membuat admin + menu bawaan + referensi akun
php artisan storage:link
```
Password admin awal ditampilkan di layar saat `db:seed` (atau isi `FINSTB_ADMIN_PASSWORD` di `.env` sebelum seed). Admin wajib mengganti password saat login pertama.

Arahkan document root web server ke folder **`public/`**. Untuk mencoba cepat: `php artisan serve` lalu buka http://127.0.0.1:8000.

### Data contoh (opsional, untuk demo)
```bash
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
```
Akun demo (password `Demo12345!`): `ketua`, `prodi.ti`, `2023TI001` (mahasiswa).

### Pindah data dari SIKAMPUS lama
Isi blok `LEGACY_DB_*` di `.env` dengan database SIKAMPUS lama, lalu:
```bash
php artisan migrate
php artisan finstb:import-legacy --lampiran=/path/sikampus/uploads
```
Semua data (prodi, mahasiswa, tagihan, pembayaran, beasiswa, RKAT, pengeluaran, audit, user) disalin dengan ID yang sama. Password lama (Argon2id) tetap bisa dipakai karena `HASH_VERIFY=false`. Tambahkan `--force` untuk menimpa data yang sudah ada.

## Peran pengguna
| Peran | Akses |
|---|---|
| Admin | Semua fitur, termasuk pengguna, menu, halaman, pengumuman, pengaturan |
| Ketua | Dashboard, laporan, persetujuan pengeluaran di atas batas, pengesahan RKAT |
| Prodi | Data mahasiswa & tagihan prodinya, RKAT dan pengajuan pengeluaran unitnya |
| Mahasiswa | Portal: tagihan, riwayat pembayaran, kuitansi |

## Fitur utama
- **Dashboard** dengan grafik penerimaan bulanan, tingkat kolektibilitas per prodi, target penagihan, dan antrean persetujuan.
- **Mahasiswa**: CRUD, impor CSV (dengan template), pembuatan akun portal.
- **Tagihan**: tagihan massal per angkatan/prodi (otomatis memotong beasiswa, aman dijalankan ulang), cicilan, potongan, pembatalan.
- **Pembayaran**: kuitansi cetak (dengan terbilang), void dengan alasan, pengingat & kuitansi via WhatsApp.
- **Laporan**: rekap, tunggakan (aging), kas harian; ekspor Excel, PDF, CSV.
- **RKAT & anggaran**: penyusunan per unit (12 bulan), ajukan → sahkan/kembalikan, revisi, impor Excel; realisasi per unit, bulanan, dan sumber dana.
- **Pengeluaran berjenjang**: draft → verifikasi → setujui (ketua bila di atas batas) → bayar, cek pagu otomatis, lampiran bukti.
- **Penerimaan lain** di luar SPP.
- **Akuntansi**: bagan akun (COA) STIMIK bawaan + impor dari Excel, **Jurnal Umum** (manual, saldo awal, penyesuaian) dengan jurnal otomatis dari pembayaran mahasiswa, pengeluaran yang dibayar, dan penerimaan lain, **Buku Besar**, **Neraca Saldo**, **Neraca** (dengan pembanding), dan **Laba Rugi / Laporan Aktivitas** (ringkas + anggaran atau per bulan).
- **Menu fleksibel** (Admin → Menu): tambah grup/item, link ke fitur, URL luar, atau halaman buatan sendiri; atur urutan, ikon, peran yang boleh melihat, aktif/nonaktif; tombol reset ke bawaan.
- **Halaman** (konten Markdown, misal info rekening pembayaran) dan **pengumuman** berjadwal per peran.
- **Pengaturan**: logo kampus (tampil di menu samping, login, kuitansi, dan laporan PDF), nama aplikasi, kampus, template pesan WA, batas persetujuan ketua, blokir lewat pagu, prefix nomor kuitansi, target penagihan.
- Pencarian global, notifikasi, log audit, mode gelap, tampilan ramah ponsel.
- Keamanan: batas percobaan login, header keamanan, akun nonaktif otomatis keluar, wajib ganti password.

## Memperbarui aplikasi yang sudah terpasang

### Lewat Git (disarankan)
Pemasangan pertama di komputer/hosting:
```bash
git clone https://github.com/ulhaq71/finstb.git
cd finstb
# lanjutkan langkah Instalasi di atas (composer install, .env, migrate, db:seed)
```
Kalau Finstb sudah terpasang dari zip, sambungkan folder lama ke repository tanpa menyentuh `.env`, `vendor`, dan `storage`:
```bash
cd /Applications/XAMPP/htdocs/finstb      # sesuaikan dengan folder Anda
git init -b main
git remote add origin https://github.com/ulhaq71/finstb.git
git fetch origin
git reset --hard origin/main               # .env, vendor, dan isi storage aman (diabaikan git)
```
Setiap ada versi baru:
```bash
git pull
composer install --no-dev --optimize-autoloader   # hanya bila composer.lock berubah
php artisan migrate --force
php artisan optimize:clear
```
Aset tampilan (`public/build`) ikut tersimpan di repository, jadi Node.js tidak diperlukan di server.

### Lewat zip
1. Cadangkan database.
2. Timpa folder `app`, `resources`, `routes`, `database/migrations`, `database/seeders`, dan `public/build` (hapus `public/build` lama dulu). Jangan timpa `.env`, `vendor`, dan `storage`.
3. Jalankan `php artisan migrate --force`, lalu `php artisan optimize:clear`.

Untuk modul akuntansi: setelah update pertama, buka **Akuntansi → Jurnal Umum** lalu klik **Sinkronkan jurnal otomatis** agar transaksi lama ikut dijurnal.

## Mengganti data simulasi dengan data riil
Masuk sebagai admin → **Pengaturan** → bagian **Kosongkan data**. Centang jenis data yang ingin dihapus (tagihan & pembayaran, mahasiswa, RKAT & kas, prodi/jenis biaya/beasiswa, pengguna selain admin, halaman & pengumuman, log audit), ketik `KOSONGKAN`, masukkan kata sandi, lalu klik tombol hapus. Akun admin, kode rekening, sumber dana, menu, dan pengaturan tetap ada. Nomor ID mulai lagi dari 1. Cadangkan database dulu karena penghapusan tidak bisa dibatalkan.

## Pengujian
```bash
composer install
php artisan test
```
