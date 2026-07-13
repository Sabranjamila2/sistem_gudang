# Sistem Gudang

Sistem Gudang adalah aplikasi Laravel 12 untuk pengelolaan persediaan internal. Aplikasi ini mencakup master barang, transaksi stok masuk/keluar, histori pergerakan stok, laporan PDF/Excel, manajemen user berbasis role, dan modul catering untuk jadwal serta pemakaian bahan.

## Fitur Utama

- Autentikasi login untuk pengguna internal.
- Manajemen user dengan role `admin`, `manajer`, dan `petugas`.
- Master barang dengan `kode_barang` unik, stok minimum, satuan, dan tanggal kedaluwarsa.
- Transaksi stok masuk, stok keluar, dan penyesuaian stok dengan histori `stock_movements`.
- Import data barang via Excel/CSV menggunakan `kode_barang` sebagai identifier stabil.
- Laporan ringkasan stok, kartu stok, stok minimum, hampir kedaluwarsa, dan riwayat pergerakan.
- Export laporan ke PDF dan Excel.
- Modul catering untuk jadwal catering, estimasi bahan, dan pencatatan pemakaian bahan yang mengurangi stok.

## Role User

- `admin`: akses penuh ke user management, master barang, transaksi stok, laporan, dan modul catering.
- `manajer`: akses laporan, melihat/mengelola jadwal catering, dan mengelola user internal dengan batasan hanya untuk petugas.
- `petugas`: akses transaksi stok, master barang sesuai gate aplikasi, melihat jadwal catering, dan mencatat estimasi/pemakaian bahan.

## Requirement

- PHP 8.2+
- Composer 2+
- Node.js 20+ dan npm
- MySQL/MariaDB atau SQLite
- Ekstensi PHP umum Laravel: `pdo`, `pdo_mysql` atau `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `intl`, `zip`

## Instalasi

1. Clone project lalu masuk ke folder proyek.
2. Install dependency backend:

```bash
composer install
```

3. Install dependency frontend:

```bash
npm install
```

4. Siapkan environment:

```bash
copy .env.example .env
php artisan key:generate
```

5. Sesuaikan konfigurasi database di file `.env`.
6. Jalankan migration dan seeder demo:

```bash
php artisan migrate
php artisan db:seed
```

7. Build asset frontend:

```bash
npm run build
```

## Konfigurasi Environment

Gunakan hanya `.env.example` sebagai template. File `.env` dan variasi file environment lain sengaja diabaikan oleh Git melalui `.gitignore` agar tidak ikut ter-commit atau terpaket.

Contoh konfigurasi MySQL untuk XAMPP:

```env
APP_NAME="Sistem Gudang"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=root
DB_PASSWORD=
```

Jika ingin setup cepat untuk pengujian lokal, Anda juga bisa menggunakan SQLite dengan membuat file `database/database.sqlite`.

## Menjalankan Server

Untuk mode development:

```bash
php artisan serve
npm run dev
```

Atau gunakan script Composer bawaan:

```bash
composer run dev
```

## Migrasi dan Seeder

- Migration utama mencakup tabel `users`, `barangs`, `stock_movements`, `jadwal_caterings`, dan `jadwal_catering_items`.
- Migration tambahan terbaru menambahkan `kode_barang`, soft delete pada `barangs`, dan mengamankan foreign key histori agar penghapusan barang tidak menghapus data pergerakan.
- Seeder demo membuat akun role utama, beberapa master barang, dan satu jadwal catering.

## Akun Demo

Seeder default membuat akun berikut:

- `admin@sistem-gudang.test` / `password`
- `manajer@sistem-gudang.test` / `password`
- `petugas@sistem-gudang.test` / `password`

Ganti password demo setelah deploy ke lingkungan selain local/demo.

## Import Excel

Import dilakukan dari menu `Transaksi Stok -> Impor Excel`.

Header minimum yang didukung:

```text
kode_barang, name, category, unit, min_stock, current_stock, expiry_date
```

Catatan:

- `kode_barang` wajib diisi dan dipakai sebagai kunci update data.
- `current_stock` opsional. Jika diisi dan nilainya berubah, sistem akan membuat histori `adjustment`.
- `expiry_date` harus berupa tanggal yang valid.

## Laporan

Menu `Laporan` menyediakan:

- Ringkasan stok
- Stok di bawah minimum
- Barang mendekati kedaluwarsa
- Kartu stok per barang
- Riwayat pergerakan stok

Laporan dapat diunduh ke PDF atau Excel dari halaman laporan.

## Modul Catering

Modul catering saat ini diaktifkan dan tersedia melalui menu `Jadwal Catering`.

Alur singkat:

1. Admin/manajer membuat jadwal catering.
2. User yang memiliki akses estimasi mengisi kebutuhan bahan.
3. Pemakaian bahan dicatat dari jadwal catering dan sistem otomatis mengurangi stok sekaligus membuat histori stok keluar.

## Catatan Keamanan dan Packaging

- Registrasi publik dinonaktifkan. Pembuatan user dilakukan dari panel manajemen user internal.
- Barang yang dihapus dari UI akan diarsipkan dengan soft delete agar histori stok tetap terbaca.
- Hindari memasukkan file `.env`, backup database, atau kredensial produksi ke paket final.

## Testing

Jalankan test dengan:

```bash
php artisan test
```

Feature test dasar mencakup:

- akses register publik ditolak
- pembuatan user oleh admin
- pembatasan stok keluar
- pencatatan histori movement
- keamanan delete barang terhadap histori
- import barang berbasis `kode_barang`
- pembatasan akses sesuai role
