# Panduan Menjalankan Project Desa Pandanwangi

Panduan ini menjelaskan cara menyiapkan project dari clone repository sampai masuk ke panel admin di Windows dengan Laragon.

## 1. Persiapan

Pastikan komputer memiliki:

- Laragon dengan PHP 8.3 atau lebih baru.
- MySQL atau MariaDB yang bisa dijalankan dari Laragon.
- Composer.
- Node.js versi LTS yang kompatibel dengan Vite 8 beserta npm.
- Git.

Jalankan Laragon, lalu hidupkan MySQL. Apache tidak wajib jika aplikasi dijalankan memakai `php artisan serve`.

## 2. Clone project

Buka PowerShell dan jalankan:

```powershell
cd C:\laragon\www
git clone https://github.com/Hilmi85/desa-pandanwangi.git
cd desa-pandanwangi
```

Jika repository bersifat privat, pastikan GitHub sudah memberi akunmu akses.

## 3. Pasang dependency dan siapkan `.env`

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Atur nilai berikut di `.env`. Jangan mengisi password dengan contoh di bawah; ganti dengan nilai lokal yang kuat dan unik.

```dotenv
APP_NAME="Desa Pandanwangi"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pandanwangi_web
DB_USERNAME=root
DB_PASSWORD=

SUPER_ADMIN_NAME="Administrator Desa"
SUPER_ADMIN_EMAIL=admin@example.com
SUPER_ADMIN_USERNAME=superadmin
SUPER_ADMIN_PASSWORD="GANTI_DENGAN_PASSWORD_UNIK_MINIMAL_12_KARAKTER"

SEED_DEMO_DATA=true
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan akun MySQL Laragon milikmu. Konfigurasi lokal Laragon sering memakai `root` tanpa password, tetapi instalasi bisa berbeda.

`SEED_DEMO_DATA=true` akan menambahkan konten contoh. Ubah menjadi `false` jika hanya ingin data dasar. Password Super Admin harus sekurangnya 12 karakter. File `.env` berisi rahasia lokal dan jangan di-commit ke GitHub.

## 4. Buat database

Buat database bernama `pandanwangi_web` melalui HeidiSQL atau phpMyAdmin yang tersedia di Laragon. Gunakan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.

Jika menggunakan client MySQL, perintahnya:

```sql
CREATE DATABASE pandanwangi_web
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Pastikan nama database dan kredensialnya sama dengan isi `.env`.

## 5. Buat application key, tabel, akun admin, dan data awal

Jalankan:

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Seeder utama membuat akun Super Admin dari nilai `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_USERNAME`, dan `SUPER_ADMIN_PASSWORD` di `.env`. Seeder akan berhenti dengan pesan error jika salah satu nilainya kosong atau password kurang dari 12 karakter.

`storage:link` menghubungkan file upload agar bisa dibuka melalui aplikasi. Jika link storage sudah ada, perintah ini cukup dijalankan sekali.

> `migrate --seed` digunakan untuk instalasi awal atau database lokal baru. Jangan gunakan `migrate:fresh` pada database yang berisi data penting karena perintah itu menghapus seluruh tabel.

## 6. Pasang dan build aset frontend

```powershell
npm ci
npm run build
```

Build membuat aset yang dibutuhkan Laravel di `public/build`, sehingga aplikasi dapat dibuka tanpa Vite dev server.

Saat mengerjakan CSS atau JavaScript, buka PowerShell kedua di folder project dan jalankan:

```powershell
npm run dev
```

Biarkan Vite tetap berjalan selama pengembangan frontend.

## 7. Jalankan aplikasi

Di PowerShell pertama:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka situs publik di [http://127.0.0.1:8000](http://127.0.0.1:8000). Jika Vite dev server dipakai, jalankan `npm run dev` pada PowerShell kedua secara bersamaan.

## 8. Masuk ke panel admin

Buka [http://127.0.0.1:8000/admin/login](http://127.0.0.1:8000/admin/login), lalu masuk menggunakan:

- **Username atau email:** nilai `SUPER_ADMIN_USERNAME` atau `SUPER_ADMIN_EMAIL` dari `.env`.
- **Password:** nilai `SUPER_ADMIN_PASSWORD` dari `.env`.

Gunakan password yang kamu buat sendiri saat menyiapkan `.env`; panduan ini tidak menyediakan kredensial bersama.

## Kendala umum

### Gagal tersambung ke database

- Pastikan MySQL/MariaDB sudah aktif di Laragon.
- Pastikan database `pandanwangi_web` sudah dibuat.
- Periksa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
- Jika baru mengubah `.env`, jalankan `php artisan config:clear`.

### Seeder mengeluhkan konfigurasi Super Admin

Lengkapi empat variabel `SUPER_ADMIN_*` di `.env`. Gunakan email yang valid dan password minimal 12 karakter, lalu jalankan:

```powershell
php artisan db:seed --class=InitialAdminSeeder
```

### Muncul pesan Vite manifest tidak ditemukan

Pastikan dependency frontend sudah dipasang dan build berhasil:

```powershell
npm ci
npm run build
```

### Lupa password admin lokal

Gunakan tautan **Lupa kata sandi?** pada halaman login. `.env.example` memakai `MAIL_MAILER=log`, jadi untuk setup lokal tautan reset tercatat di `storage/logs/laravel.log` dan dapat dibuka langsung di browser. Tautan hanya berlaku 60 menit dan sekali pakai.

Mengubah `SUPER_ADMIN_PASSWORD` setelah akun dibuat tidak mengganti password akun yang sudah ada; seeder admin awal hanya membuat akun jika email tersebut belum terdaftar.
