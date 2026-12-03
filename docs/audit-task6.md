# Progres Audit dan Hardening Task 6

Tanggal mulai: 3 Desember 2026 (Asia/Jakarta).

## Kondisi proyek

- Stack terverifikasi: Laravel 13.45.0, PHP 8.3.21, MySQL, Tailwind CSS 4.3.5, Vite 8.4.1, PHPUnit 12.5.45.
- Migrasi dan seeder berhasil dijalankan pada database SQLite sementara yang terisolasi. Migrasi MySQL proyek diperiksa read-only melalui Laravel Boost; seluruh migrasi berstatus `Ran`.
- Proyek tidak memiliki repository Git (`git rev-parse` gagal dengan pesan bukan repository), sehingga commit per fase tidak dapat dibuat.
- Tidak ada file `.ai/rules` pada proyek.

## Fase 0 — Cek kelengkapan

**Status: selesai.** Laporan fitur per Task 2–5 ada di [gap-report.md](gap-report.md).

Pekerjaan dan verifikasi:

- Struktur, versi dependensi, migrasi, seeder, 114 route, test, dan konfigurasi build telah diperiksa.
- Route GET publik dan admin diuji pada database kosong dan dengan seeder. Tidak ada respons 500.
- Memperbaiki error kompilasi Blade pada profil publik, daftar dokumen, dan lupa kata sandi.
- Memperbaiki pencarian SQLite yang sebelumnya memicu error karena dukungan full-text berbeda antar driver. Konten draf tetap dikecualikan dari pencarian dan saran.
- Perintah `php artisan test --compact`: **68 lulus, 362 assertion**.
- `php artisan view:cache`: lulus.
- `vendor/bin/pint --format agent`: lulus.
- `npm run build`: lulus. Ukuran awal gzip: JS 10.67 KB, CSS 30.91 KB. Build memberi peringatan font dan pola gambar belum terselesaikan; verifikasi pemuatan aktual dijadwalkan di Fase 4.
- Tidak ada commit karena direktori kerja bukan repository Git.

### Temuan Fase 0

| ID | Tingkat | Temuan | Status | Verifikasi |
|---|---|---|---|---|
| F0-01 | Tinggi | Tiga halaman Blade gagal dikompilasi dan menghasilkan 500. | Diperbaiki | `php artisan view:cache`, route smoke seeded, suite test penuh. |
| F0-02 | Sedang | Pencarian menggunakan full-text pada SQLite dan gagal di lingkungan test. | Diperbaiki | Tes pencarian dan saran; suite test penuh. |
| F0-03 | Rendah | README belum berisi panduan menjalankan proyek ini. | Dibiarkan untuk fase terkait | Dijadwalkan diperbaiki pada Fase 6. |
| F0-04 | Sedang | Build Vite memberi peringatan untuk URL font dan pola gambar. | Dibiarkan untuk fase terkait | Ukuran bundle tercatat; pemeriksaan aset aktual dan perbaikan dijadwalkan pada Fase 4. |
| F0-05 | Sedang | Sebagian kemampuan Task 5 belum tersedia/tercakup, termasuk notifikasi, pencarian admin, autosave, dan matriks akses seluruh endpoint. | Dibiarkan untuk fase terkait | Daftar bukti dan cakupan rinci ada di `docs/gap-report.md`; keamanan/RBAC berlanjut di Fase 1. |

## Fase 1 — Keamanan

**Status: selesai untuk temuan Kritis/Tinggi dan perbaikan Sedang yang murah.** Tidak ada temuan Kritis atau Tinggi yang tersisa dari pemeriksaan kode dan tes yang dijalankan. Fitur opsional formulir kontak belum aktif, sehingga endpoint kirim pesan dan pembatasannya belum berlaku.

Pekerjaan dan verifikasi:

- Login: pesan gagal generik, captcha setelah tiga kegagalan, kunci akun lima kali selama 15 menit, regenerasi sesi, kewajiban ganti kata sandi pertama, token reset acak yang disimpan dalam bentuk hash dan sekali pakai, respons reset anti-enumerasi, cookie HttpOnly/SameSite dan Secure sesuai konfigurasi HTTPS, serta logout saat idle 30 menit. Tes mengunci perilaku ini.
- RBAC: permission tetap dipusatkan di `config/admin.php`; tes memeriksa guest pada seluruh route admin terautentikasi, seluruh endpoint yang ditolak untuk `admin_konten`, dan GET terlindungi untuk kedua role. Tes media memastikan Admin Konten lain tidak dapat melihat kontrol edit/hapus dan mendapat 403 pada permintaan langsung.
- Header global memakai nonce CSP tanpa `unsafe-inline`/`unsafe-eval`, `style-src-attr 'none'`, `frame-ancestors`, nosniff, Referrer-Policy, Permissions-Policy, X-Frame-Options, dan HSTS hanya untuk request HTTPS. Vite dev origin ditambahkan dari berkas `public/hot` bila tersedia. HTML beranda, login, grafik, styleguide, dan dashboard diuji tanpa atribut `style` atau handler inline.
- Editor rich text diuji dengan script, handler event, `javascript:`, SVG, style, gambar luar, iframe luar, dan embed YouTube nocookie. JSON-LD diuji dengan muatan `</script>`.
- Unggahan dibatasi ekstensi, MIME, ukuran dan tanda berkas; SVG/PHP ditolak, gambar dibatasi 6.000 piksel per sisi dan 8 megapiksel sebelum decode, gambar diproses ulang menjadi varian, serta payload/metadata EXIF tidak ikut tersimpan. PDF palsu, ekstensi ganda, gambar bermuatan payload, dan gambar beresolusi ekstrem diuji.
- Penyaringan query kini memvalidasi tipe input, daftar kolom urut, ukuran halaman dan filter; operator full-text dibersihkan. Rate limit mencakup login, reset, pencarian, autocomplete, unggah, impor, ekspor log, daftar media, dan pencarian log admin. Tes menjalankan permintaan sampai batas untuk pencarian, unggah, impor statistik, login, dan reset.
- Seeder demo kini hanya berjalan jika `SEED_DEMO_DATA=true`; seed wajib tetap tersedia. Kebijakan privasi bawaan menjelaskan bahwa formulir kontak belum aktif dan statistik kunjungan memakai pengenal HMAC harian, bukan IP mentah.
- Pemeriksaan route dan template tidak menemukan perubahan data melalui GET maupun form mutasi tanpa `@csrf`. Query dinamis memakai Eloquent/parameter; `selectRaw` dan agregasi tersisa berisi ekspresi tetap tanpa input pengguna.
- `composer audit --no-interaction`: tidak ditemukan advisory. `npm audit --audit-level=high`: 0 kerentanan.
- `php artisan test --compact`: **100 lulus, 659 assertion**. `vendor/bin/pint --format agent`: lulus. `npm run build`: lulus; ukuran gzip JS 10.67 KB dan CSS 31.85 KB. Build masih memberi dua peringatan URL aset font/pola yang akan ditangani dan diverifikasi di Fase 4.
- Tidak ada commit karena direktori kerja bukan repository Git.

### Temuan Fase 1

| ID | Tingkat | Temuan | Status | Verifikasi |
|---|---|---|---|---|
| F1-01 | Tinggi | CSP sebelumnya mengizinkan skrip/style inline; header keamanan belum diterapkan konsisten di semua halaman. | Diperbaiki | `SecurityHeadersTest`: nonce, kebijakan tanpa unsafe-inline/eval, respons publik/admin, halaman grafik dan JSON-LD. |
| F1-02 | Tinggi | Seeder konten contoh dapat berjalan saat seed produksi jika dipanggil tanpa pemisahan flag. | Diperbaiki | `SeederSafetyTest`: seeder default hanya membuat data wajib; data demo memerlukan flag eksplisit. |
| F1-03 | Sedang | Validasi upload belum membatasi dimensi gambar; berkas dokumen juga memerlukan pemeriksaan signature agar ekstensi/MIME palsu tertolak. | Diperbaiki | `AdminAccessMatrixTest`: resolusi ekstrem, `.php.jpg`, PDF tanpa signature, payload dan penanda EXIF. |
| F1-04 | Sedang | Parameter array dan nilai sort/filter yang tidak dikenal pada daftar publik/admin dapat memicu coercion yang tidak jelas; operator pencarian dapat mengubah makna pencarian. | Diperbaiki | `RouteSmokeTest`, `AdminAccessMatrixTest`: query array, sort di luar daftar, operator full-text, pencarian/saran. |
| F1-05 | Sedang | Simpan impor statistik dan pencarian log admin belum memiliki rate limit. | Diperbaiki | `RateLimitSecurityTest`: impor statistik 10/menit; konfigurasi route log 60/menit. |
| F1-06 | Sedang | Cakupan tes role belum menyapu seluruh GET terlindungi serta endpoint yang ditolak untuk Admin Konten dan guest. | Diperbaiki | `AdminRoutePermissionMatrixTest`: kedua role pada seluruh GET terlindungi, Admin Konten pada endpoint terlarang, guest pada route terautentikasi. |
| F1-07 | Rendah | Kontrol edit/hapus media milik operator lain terlihat di pustaka walau server menolak akses langsung. | Diperbaiki | `AdminAccessMatrixTest`: kontrol disembunyikan dan DELETE langsung menghasilkan 403; berkas tetap ada. |
| F1-08 | Rendah | Naskah kebijakan privasi bawaan menjelaskan formulir kontak hipotetis, padahal belum ada form aktif. | Diperbaiki | `RouteSmokeTest`: kebijakan menyatakan form belum tersedia dan menjelaskan praktik kunjungan saat ini. |
| F1-09 | Rendah | Pemeriksaan dependensi diperlukan untuk memastikan lockfile paket tidak memiliki advisory. | Diperbaiki | Composer dan npm audit bersih; tidak ada dependensi yang diubah. |

Tidak ada risiko tersisa yang dinilai Kritis/Tinggi dari ruang lingkup Fase 1. Formulir kontak belum diaktifkan; jika ditambahkan nanti, route tersebut perlu rate limit dan pengujian privasi sebelum dirilis.

## Fase 2 — Ketahanan sistem

Belum dimulai.

## Fase 3 — SEO teknis

Belum dimulai.

## Fase 4 — Performa

Belum dimulai. Ukuran baseline build Vite sudah dicatat pada Fase 0.

## Fase 5 — Aksesibilitas dan kompatibilitas

Belum dimulai.

## Fase 6 — Kualitas kode, test, dan dokumentasi

Belum dimulai.
