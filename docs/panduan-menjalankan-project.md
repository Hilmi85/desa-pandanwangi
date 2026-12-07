# Catatan Menjalankan Project Desa Pandanwangi

Catatan ini merangkum seluruh langkah menjalankan website Desa Pandanwangi dari nol sampai bisa dipakai, termasuk instalasi, konfigurasi database, seeding, menjalankan server, dan akses admin.

> **Penting:** dokumen ini memuat kredensial admin lokal. Jangan unggah dokumen ini ke repositori publik atau bagikan ke pihak yang tidak berkepentingan. Untuk produksi, ganti semua kata sandi dan simpan rahasia di environment server.

---

## 1. Informasi aplikasi

| Item            | Nilai                    |
| --------------- | ------------------------ |
| Framework       | Laravel 13               |
| PHP             | 8.3 atau lebih baru      |
| Database        | MySQL 8                  |
| Frontend        | Tailwind CSS v4 + Vite 8 |
| Bahasa aplikasi | Indonesia                |
| Zona waktu      | Asia/Jakarta             |
| URL lokal       | http://localhost:8000    |

---

## 2. Kredensial admin

| Item          | Nilai                                              |
| ------------- | -------------------------------------------------- |
| URL login     | http://localhost:8000/admin/login                  |
| Email         | `admin@pandanwangi.local`                          |
| Username      | `admin`                                            |
| Password awal | `YcarLcMx8DWTEPtiHGNc2xFAWVUjZUth7yNkWQWqP5FPPjVZ` |

Login bisa memakai **email atau username**. Nilai di atas berasal dari `.env`:

```env
SUPER_ADMIN_NAME="Admin Desa Pandanwangi"
SUPER_ADMIN_EMAIL=admin@pandanwangi.local
SUPER_ADMIN_USERNAME=admin
SUPER_ADMIN_PASSWORD=YcarLcMx8DWTEPtiHGNc2xFAWVUjZUth7yNkWQWqP5FPPjVZ
```
<!-- akses login superadmin -->
email : admin@pandanwangi.local
password : YcarLcMx8DWTEPtiHGNc2xFAWVUjZUth7yNkWQWqP5FPPjVZ

<!-- akses login admin konten -->
email : adminkonten1@pandanwangi.local 
password :  uI6jVdWk4Z0xq5u0

Akun Super Admin ini dibuat dengan `must_change_password=false`, sehingga setelah login langsung masuk ke dashboard tanpa diminta mengganti kata sandi. Meskipun demikian, sangat disarankan segera mengganti kata sandi melalui menu **Profil Saya → Ganti Kata Sandi** setelah akses awal berhasil. Kata sandi baru minimal 10 karakter, mengandung huruf besar, huruf kecil, dan angka, serta tidak boleh sama dengan email atau username.

Pengguna baru yang dibuat dari menu **Pengguna Admin** menerima kata sandi awal yang ditampilkan sekali di panel. Akun tersebut bisa langsung masuk memakai email dan kata sandi itu tanpa diminta mengganti kata sandi terlebih dahulu. Arahkan pengguna mengganti kata sandi lewat **Profil Saya → Ganti Kata Sandi** agar keamanan akun tetap terjaga.

Catatan keamanan login:

- Setelah 3 percobaan gagal dalam satu sesi, muncul pemeriksaan hitungan sederhana.
- Setelah 5 percobaan gagal, akun terkunci selama 15 menit.
- Jangan mengubah `SUPER_ADMIN_PASSWORD` di `.env` setelah akun ter-seed; perubahan itu tidak otomatis mengubah kata sandi di database.

---

## 3. Yang perlu diinstal

### Wajib

| Perangkat | Versi yang disarankan | Keterangan                                                                                                         |
| --------- | --------------------- | ------------------------------------------------------------------------------------------------------------------ |
| PHP       | 8.3+                  | Dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, `curl`, `dom` |
| Composer  | 2.x                   | Untuk dependensi PHP                                                                                               |
| Node.js   | 20.19+ atau 22.12+    | Vite 8 membutuhkan Node modern; Node 22 LTS disarankan                                                             |
| npm       | 10+                   | Ikut terpasang bersama Node.js                                                                                     |
| MySQL     | 8.0+                  | Database utama                                                                                                     |
| Git       | Terbaru               | Untuk mengambil source code                                                                                        |

### Dibutuhkan untuk fitur tertentu

| Perangkat/ekstensi                       | Dipakai untuk                                                |
| ---------------------------------------- | ------------------------------------------------------------ |
| Ekstensi PHP `gd` (dengan dukungan WebP) | Memproses dan mengompres gambar unggahan                     |
| Ekstensi PHP `exif`                      | Membaca orientasi foto                                       |
| Ekstensi PHP `zip`                       | Fitur backup arsip ZIP                                       |
| `mysqldump`                              | Backup database dari panel admin                             |
| Laragon / XAMPP / server lokal lain      | Cara termudah menyiapkan PHP, MySQL, dan terminal di Windows |

Jika memakai **Laragon**, buka **Laragon → Terminal** agar perintah `php`, `composer`, `node`, `npm`, dan `mysql` langsung tersedia.

---

## 4. Langkah instalasi dari nol

### 4.1 Ambil source code

Jika dari Git:

```bash
git clone <URL-REPOSITORI> desa-pandanwangi
cd desa-pandanwangi
```

Jika project sudah ada di komputer:

```bash
cd C:\laragon\www\desa-pandanwangi
```

### 4.2 Instal dependensi PHP

```bash
composer install
```

### 4.3 Instal dependensi JavaScript

```bash
npm install
```

> File `.npmrc` project memakai `ignore-scripts=true`. Ini normal dan memang disengaja.

### 4.4 Buat database MySQL

Masuk ke MySQL sebagai root:

```bash
mysql -u root -p
```

Jalankan perintah berikut. Ganti `GANTI_PASSWORD_KUAT` dengan kata sandi pilihan Anda:

```sql
CREATE DATABASE pandanwangi_web
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER 'pandanwangi_app'@'localhost'
    IDENTIFIED BY 'GANTI_PASSWORD_KUAT';

GRANT ALL PRIVILEGES ON pandanwangi_web.*
    TO 'pandanwangi_app'@'localhost';

FLUSH PRIVILEGES;
EXIT;
```

Nama database, username, dan password di atas harus sama dengan isi `.env`. Jika memakai user MySQL lain, sesuaikan `.env`.

### 4.5 Siapkan file `.env`

Windows:

```bash
copy .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

Buka `.env`, lalu sesuaikan bagian berikut:

```env
APP_NAME="Desa Pandanwangi"
APP_ENV=local
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pandanwangi_web
DB_USERNAME=pandanwangi_app
DB_PASSWORD=GANTI_PASSWORD_KUAT

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

SUPER_ADMIN_NAME="Admin Desa Pandanwangi"
SUPER_ADMIN_EMAIL=admin@pandanwangi.local
SUPER_ADMIN_USERNAME=admin
SUPER_ADMIN_PASSWORD=KataSandiAwalMinimal12Karakter
```

`SUPER_ADMIN_PASSWORD` wajib diisi **minimal 12 karakter** agar seeder admin berhasil. Password ini adalah password awal; bisa langsung dipakai masuk dan diganti kapan saja.

Opsional, untuk mengisi konten contoh:

```env
SEED_DEMO_DATA=true
```

Konten contoh (berita, agenda, galeri, layanan, potensi) dibuat sebagai **draf**, bukan langsung terbit. Ini disengaja agar aman ditinjau dulu dari panel admin.

### 4.6 Buat application key

```bash
php artisan key:generate
```

Perintah ini mengisi `APP_KEY` di `.env`. Tanpa ini, sesi, cookie, dan enkripsi tidak berjalan.

### 4.7 Migrasi dan seeding database

```bash
php artisan migrate --seed
```

Yang dijalankan:

1. Membuat seluruh tabel.
2. Membuat akun Super Admin dari variabel `SUPER_ADMIN_*`.
3. Mengisi pengaturan situs, menu navigasi, layanan cepat, dan halaman statis.
4. Mengisi konten contoh hanya jika `SEED_DEMO_DATA=true`.

Jika ingin mengulang database dari nol (**menghapus semua data**):

```bash
php artisan migrate:fresh --seed
```

Hati-hati: `migrate:fresh` menghapus seluruh tabel dan data.

Jika hanya ingin menjalankan seeder tanpa migrasi:

```bash
php artisan db:seed
```

### 4.8 Hubungkan penyimpanan publik

```bash
php artisan storage:link
```

Langkah ini membuat folder `public/storage` mengarah ke `storage/app/public`, sehingga gambar unggahan dapat tampil. Cukup dijalankan sekali.

### 4.9 Build aset frontend

Untuk produksi atau agar aset pasti tersedia:

```bash
npm run build
```

Jika muncul error **“Unable to locate file in Vite manifest”**, jalankan `npm run build`, atau saat pengembangan jalankan `npm run dev`.

### 4.10 Alternatif: setup cepat

Project menyediakan perintah:

```bash
composer run setup
```

Perintah ini menjalankan `composer install`, menyalin `.env` bila belum ada, membuat `APP_KEY`, migrasi, `npm install`, dan `npm run build`. Perintah ini **tidak** menjalankan seeder, jadi lanjutkan dengan:

```bash
php artisan db:seed
```

Pastikan database sudah dibuat dan `.env` sudah benar sebelum menjalankan setup.

---

## 5. Menjalankan aplikasi

### 5.1 Cara cepat (satu terminal)

```bash
composer run dev
```

Perintah ini menjalankan tiga proses sekaligus:

- `php artisan serve` → web server di http://localhost:8000
- `php artisan queue:listen` → pemroses antrean
- `npm run dev` → Vite untuk hot reload aset

Hentikan dengan `Ctrl+C`.

### 5.2 Cara manual (tiga terminal)

Terminal 1 — web server:

```bash
php artisan serve
```

Terminal 2 — antrean:

```bash
php artisan queue:listen --tries=1 --timeout=0
```

Terminal 3 — Vite:

```bash
npm run dev
```

Jika memakai aset hasil build (`npm run build`), terminal Vite tidak wajib dijalankan.

### 5.3 Penjadwal Laravel

Beberapa tugas berjalan otomatis:

- Menerbitkan konten terjadwal setiap menit.
- Membuat backup harian pukul 02.00.

Untuk pengembangan, jalankan di terminal terpisah:

```bash
php artisan schedule:work
```

Di server produksi, gunakan cron yang memanggil `php artisan schedule:run` setiap menit, atau `php artisan schedule:work` di bawah pengawas proses.

Backup membutuhkan `mysqldump`. Jika tidak ada di `PATH`, atur `MYSQL_DUMP_BINARY` di `.env` ke lokasi lengkap `mysqldump`.

---

## 6. URL penting

| Halaman               | URL                                             |
| --------------------- | ----------------------------------------------- |
| Website publik        | http://localhost:8000                           |
| Login admin           | http://localhost:8000/admin/login               |
| Dashboard admin       | http://localhost:8000/admin                     |
| Ganti kata sandi awal | http://localhost:8000/admin/ganti-password-awal |
| Lupa kata sandi       | http://localhost:8000/admin/lupa-password       |
| Peta situs            | http://localhost:8000/peta-situs                |
| Sitemap XML           | http://localhost:8000/sitemap.xml               |

---

## 7. Perintah harian yang sering dipakai

| Kebutuhan                    | Perintah                                 |
| ---------------------------- | ---------------------------------------- |
| Menjalankan semua proses dev | `composer run dev`                       |
| Hanya web server             | `php artisan serve`                      |
| Hanya Vite                   | `npm run dev`                            |
| Build aset produksi          | `npm run build`                          |
| Migrasi baru                 | `php artisan migrate`                    |
| Migrasi + seeding            | `php artisan migrate --seed`             |
| Reset database + seed        | `php artisan migrate:fresh --seed`       |
| Menjalankan seeder saja      | `php artisan db:seed`                    |
| Membuat symlink storage      | `php artisan storage:link`               |
| Membersihkan cache           | `php artisan optimize:clear`             |
| Menjalankan test             | `php artisan test --compact`             |
| Merapikan format PHP         | `vendor/bin/pint --dirty --format agent` |
| Melihat daftar route         | `php artisan route:list`                 |
| Melihat log aplikasi         | lihat `storage/logs/laravel.log`         |
| Menjalankan penjadwal        | `php artisan schedule:work`              |

Setelah mengubah menu atau pengaturan situs, cache halaman publik biasanya dibersihkan otomatis. Jika perubahan belum terlihat, jalankan:

```bash
php artisan optimize:clear
```

---

## 8. Jika lupa kata sandi admin

Cara normal: buka http://localhost:8000/admin/lupa-password. Email pengaturan ulang akan ditulis ke log karena `MAIL_MAILER=log` pada pengembangan. Lihat tautannya di `storage/logs/laravel.log`.

Jika perlu memulihkan langsung dari terminal (**khusus pengembangan**), jalankan:

```bash
php artisan tinker --execute 'App\Models\User::where("username", "admin")->update(["password_hash" => "PasswordBaru123", "failed_login_count" => 0, "locked_until" => null, "must_change_password" => false]);'
```

Ganti `PasswordBaru123` dengan kata sandi baru. Nilai `password_hash` akan otomatis di-hash oleh model.

Untuk membuka kembali akun yang terkunci:

```bash
php artisan tinker --execute 'App\Models\User::where("username", "admin")->update(["failed_login_count" => 0, "locked_until" => null]);'
```

---

## 9. Troubleshooting umum

| Gejala                                                 | Penyebab                                | Solusi                                                   |
| ------------------------------------------------------ | --------------------------------------- | -------------------------------------------------------- |
| `could not find driver`                                | Ekstensi `pdo_mysql` tidak aktif        | Aktifkan di `php.ini`, restart terminal/server           |
| `SQLSTATE[HY000] [1045] Access denied`                 | User/password database salah            | Samakan `.env` dengan user MySQL yang dibuat             |
| `Unknown database 'pandanwangi_web'`                   | Database belum dibuat                   | Jalankan langkah 4.4                                     |
| Halaman 419 / sesi tidak valid                         | `APP_KEY` kosong atau cookie bermasalah | `php artisan key:generate`, bersihkan cookie browser     |
| `Unable to locate file in Vite manifest`               | Aset belum dibuild                      | `npm run build` atau `npm run dev`                       |
| Gambar unggahan tidak tampil                           | Symlink storage belum ada               | `php artisan storage:link`                               |
| Error unggah gambar “Pemrosesan gambar belum tersedia” | Ekstensi `gd`/WebP tidak aktif          | Aktifkan `gd` dengan WebP, restart PHP                   |
| Perubahan menu/pengaturan tidak muncul                 | Cache halaman publik                    | `php artisan optimize:clear`                             |
| Login gagal terus                                      | Password salah atau akun terkunci       | Tunggu 15 menit atau reset lewat langkah 8               |
| Muncul soal hitungan saat login                        | Sudah 3 kali gagal di sesi itu          | Jawab soal, atau tutup sesi lalu coba lagi               |
| Backup gagal                                           | `mysqldump` tidak ditemukan             | Pasang MySQL client atau set `MYSQL_DUMP_BINARY`         |
| `npm install` terasa aneh / script tidak jalan         | `.npmrc` memakai `ignore-scripts=true`  | Normal; lanjutkan `npm run build`                        |
| Port 8000 dipakai aplikasi lain                        | Proses lain berjalan                    | `php artisan serve --port=8001` lalu sesuaikan `APP_URL` |

---

## 10. Status data awal

- Akun Super Admin awal dan pengguna baru yang dibuat dari panel dibuat dengan `must_change_password=false`, sehingga bisa langsung masuk memakai email dan kata sandi yang diberikan tanpa diminta mengganti kata sandi.
- Konten contoh dari seeder berstatus **draf** dan tidak tampil di halaman publik sampai diterbitkan dari panel admin.
- Beberapa pengaturan situs (alamat, WhatsApp, telepon, email, media sosial, peta) sengaja kosong dan perlu diisi lewat **Pengaturan Situs**.
- Selama belum ada banner aktif, beranda memakai tampilan hero bawaan.
- Halaman detail konten draf memang menghasilkan 404 bagi pengunjung; ini bukan kerusakan.

---

## 11. Catatan singkat untuk produksi

1. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai domain.
2. Gunakan database dan user MySQL khusus, bukan root.
3. Jalankan `composer install --no-dev --optimize-autoloader`, `npm ci`, lalu `npm run build`.
4. Jalankan `php artisan migrate --force`, `php artisan storage:link`, dan `php artisan optimize`.
5. Arahkan document root web server ke folder `public`.
6. Jalankan queue worker dan scheduler sebagai service/cron.
7. Aktifkan HTTPS dan pastikan `SESSION_SECURE_COOKIE=true` bila memakai HTTPS.
8. Simpan `SUPER_ADMIN_PASSWORD` produksi hanya di environment server, lalu segera ganti setelah login pertama.

---

Dokumen ini bisa dijadikan rujukan utama saat memasang ulang project di komputer lain, berpindah server, atau melatih operator baru.
