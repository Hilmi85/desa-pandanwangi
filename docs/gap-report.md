# Laporan Kesenjangan Task 1–5

Audit awal Task 6, 3 Desember 2026. Status berdasarkan pemeriksaan struktur, route, migrasi, seeder, dan smoke test. Rincian keamanan, performa, serta aksesibilitas dilanjutkan pada fase Task 6 terkait.

## Task 2 — Skema dan seeder

| Bagian/Fitur | Status | Bukti (file/route) | Catatan |
|---|---|---|---|
| Autentikasi dan audit | Selesai | `database/migrations/2026_12_03_024052_extend_users_for_village_admins.php`, `2026_12_03_024055_create_auth_and_audit_tables.php` | Ada kolom role, status aktif, hitung gagal login, penguncian, reset password, dan audit log. Pengujian keamanannya dilanjutkan di Fase 1. |
| Pengaturan, banner, menu, layanan cepat | Sebagian | `2026_12_03_024057_create_site_settings_and_navigation_tables.php` | Tabel tersedia; audit lanjutan akan memeriksa kecocokan semua kunci pengaturan dengan kebutuhan Task 5. |
| Pustaka media | Sebagian | `2026_12_03_024050_create_media_catalog_tables.php` | Skema tersedia; validasi berkas, metadata, dan batas ukuran diperiksa di Fase 1. |
| Kategori, tag, dan relasi konten | Selesai | `2026_12_03_024050_create_media_catalog_tables.php`, `2026_12_03_024101_create_public_content_tables.php` | Tabel dan relasi tersedia. |
| Profil desa, perangkat, dan dusun | Selesai | `2026_12_03_024059_create_village_profile_tables.php` | Termasuk profil tunggal, perangkat berhierarki, serta dusun. |
| Berita, pengumuman, agenda, galeri | Selesai | `2026_12_03_024101_create_public_content_tables.php` | Termasuk status, soft delete, slug, penulis, dan relasi foto/video galeri. |
| APBDes dan dokumen publik | Selesai | `2026_12_03_024102_create_transparency_tables.php` | Termasuk rincian anggaran bertingkat, dokumen, serta status publikasi. |
| Layanan dan potensi | Selesai | `2026_12_03_024101_create_public_content_tables.php` | Termasuk syarat/langkah layanan dan foto potensi. |
| Statistik desa dan angka ringkas | Selesai | `2026_12_03_024104_create_statistics_contacts_and_visits_tables.php` | Tabel kategori, item statistik per tahun, dan angka ringkas tersedia. |
| Pesan kontak dan statistik kunjungan | Sebagian | `2026_12_03_024104_create_statistics_contacts_and_visits_tables.php` | Tabel tersedia; formulir kontak publik belum aktif dan praktik privasi pengunjung diaudit di Fase 1. |
| Halaman statis | Selesai | `2026_12_03_034101_create_pages_table.php`, migrasi tambahan `2026_12_03_134636_add_author_and_menu_fields_to_pages_table.php` | Termasuk status, soft delete, `show_in_menu`, dan penulis. |
| Migrasi dan seed database kosong | Selesai | `database/migrations`, `database/seeders/VillageWebsiteSeeder.php` | Migrasi dan seeder berhasil pada database SQLite sementara yang terisolasi; koneksi MySQL proyek tidak dipakai untuk operasi tulis. Status migrasi MySQL yang ada juga terverifikasi seluruhnya `Ran`. |

## Task 3 — Sisi publik

| Bagian/Fitur | Status | Bukti (file/route) | Catatan |
|---|---|---|---|
| A. Komponen global | Sebagian | `resources/views/public/layout.blade.php`, `resources/views/public/partials/` | Layout, navigasi, breadcrumb, kartu, dan komponen berbagi tersedia. Detail aksesibilitas dan keamanan header diperiksa pada fase berikutnya. |
| B. Beranda | Selesai | `PublicSiteController@home`, `resources/views/public/home.blade.php`, `/` | Route lolos smoke test pada database kosong dan seed. |
| C. Profil desa | Selesai | `PublicSiteController@profile`, `PublicSiteController@hamlet`, `/profil/*` | Bagian profil dan dusun tersedia serta lolos smoke test. |
| D. Berita dan pengumuman | Selesai | `PublicSiteController@listing`, `PublicSiteController@detail`, `/berita`, `/pengumuman` | Listing dan detail tersedia; pembatasan konten publik diperiksa lagi di Fase 1. |
| E. Agenda | Selesai | `PublicSiteController@listing`, `PublicSiteController@detail`, `/agenda`, `/agenda/{slug}/kalender.ics` | Route agenda dan kalender tersedia. |
| F. Galeri | Selesai | `PublicSiteController@gallery`, `PublicContentController@galleryDetail`, `/galeri` | Album dan detail tersedia. |
| G. Transparansi | Selesai | `PublicSiteController@transparency`, `PublicContentController@budget`, `/transparansi/*` | APBDes, ekspor CSV, daftar dan unduhan dokumen tersedia. |
| H. Informasi layanan | Selesai | `PublicSiteController@listing`, `PublicSiteController@detail`, `/layanan` | Daftar dan detail tersedia. |
| I. Potensi desa | Selesai | `PublicSiteController@listing`, `PublicSiteController@detail`, `/potensi` | Daftar dan detail tersedia. |
| J. Statistik | Selesai | `PublicSiteController@statistics`, `PublicContentController@statisticsCsv`, `/statistik` | Halaman grafik dan ekspor CSV tersedia. |
| K. Kontak | Sebagian | `PublicSiteController@contact`, `/kontak` | Halaman kontak tersedia; formulir kontak/penerimaan pesan tidak tersedia dan fitur ini bersifat opsional. |
| L. Pencarian | Sebagian | `PublicSearch`, `/cari`, `/cari/saran` | Pencarian tersedia. Kegagalan pada SQLite saat smoke test telah diperbaiki; hasil hanya konten terbit yang diuji. |
| M. Halaman pendukung dan kunjungan | Sebagian | `PublicSiteController@sitemap`, `PublicSiteController@privacy`, `/peta-situs`, `/sitemap.xml`, `/robots.txt` | Sitemap, robots, kebijakan privasi, dan pencatatan kunjungan tersedia; SEO teknis dan privasi akan diverifikasi lebih lanjut. |
| Kinerja, keamanan, dan kualitas | Sebagian | `resources/css/app.css`, `resources/js/app.js`, `tests/Feature/RouteSmokeTest.php` | Build berhasil. Audit cache, query, Lighthouse, dan aksesibilitas masih dijadwalkan pada Fase 3–5. |

## Task 4 — Design system

| Bagian/Fitur | Status | Bukti (file/route) | Catatan |
|---|---|---|---|
| Token dan komponen dasar | Selesai | `docs/design-system.md`, `resources/css/app.css`, `resources/views/components/icon.blade.php` | Token warna, tipografi, ukuran, dan komponen CSS tersedia. |
| Halaman styleguide | Selesai | `resources/views/public/styleguide.blade.php`, `/styleguide` | Route hanya didaftarkan pada lingkungan `local` dan `testing`; smoke test berhasil. |
| Responsif dan aksesibilitas | Sebagian | `resources/css/app.css`, `resources/views/public/` | Perlu audit terukur pada Fase 5. |

## Task 5 — Panel admin

| Bagian/Fitur | Status | Bukti (file/route) | Catatan |
|---|---|---|---|
| 2. Layout dan navigasi | Sebagian | `config/admin.php`, `resources/views/admin/layout.blade.php`, route `/admin/*` | Navigasi berbasis izin dan layout tersedia. Pencarian cepat, lonceng notifikasi, dan beberapa perilaku layout yang diminta belum ditemukan. |
| 3. Login dan keamanan sesi | Sebagian | `AdminAuthController`, `/admin/login`, `/admin/lupa-password`, `/admin/reset-password/{token}` | Login, reset, kebijakan kata sandi, dan penguncian tersedia; captcha, penawaran 2FA, serta pemeriksaan idle/rotasi sesi lengkap masih perlu diverifikasi/dikerjakan. |
| 4. RBAC | Sebagian | `config/admin.php`, `EnsureAdminPermission`, `EnforcePasswordChange`, `docs/rbac.md`, `AdminAccessMatrixTest` | Izin terpusat dan pemeriksaan server ada. Cakupan test belum berupa matriks setiap role terhadap semua endpoint; Fase 1 akan menambah verifikasi. |
| 5. Dashboard | Sebagian | `AdminDashboardController`, `resources/views/admin/dashboard.blade.php`, `/admin` | Ringkasan dan aktivitas tersedia. Grafik kunjungan, checklist onboarding, serta sebagian pengingat/widget belum lengkap atau belum diverifikasi. |
| 6. Pola CRUD umum | Sebagian | `AdminModuleController`, `resources/views/admin/module.blade.php`, `form.blade.php` | Pola daftar/form generik dan sampah tersedia untuk beberapa modul; autosave lokal, peringatan perubahan belum disimpan, pratinjau draf, aksi massal lintas modul, dan konsistensi seluruh modul belum lengkap. |
| 7.1 Berita dan pengumuman | Sebagian | Modul `berita` dan `pengumuman` di `config/admin.php` | CRUD dan sanitasi tersedia; pratinjau, redirect slug, dan sebagian pengalaman editor masih perlu audit. |
| 7.2 Agenda | Sebagian | Modul `agenda` dan `AdminModuleController` | CRUD tersedia; status waktu dan validasi lintas kasus perlu diuji. |
| 7.3 Galeri | Sebagian | `AdminGalleryController`, `/admin/galeri/{gallery}/kelola` | Album, banyak foto, video, sampul, dan pengurutan tersedia; kompresi sisi klien/progress unggah belum lengkap. |
| 7.4 Halaman statis | Sebagian | `AdminModuleController`, `Page`, `/admin/halaman` | Tabel dan CRUD tersedia; pemeriksaan redirect slug dan pengalaman editor dilanjutkan. |
| 7.5 APBDes | Sebagian | `AdminBudgetController`, `/admin/apbdes/*` | Pohon, salin struktur, CSV, serta pratinjau impor tersedia; impor Excel dan beberapa pemeriksaan bisnis perlu dilengkapi. |
| 7.6 Dokumen publik | Sebagian | Modul `dokumen`, `PublicContentController` | CRUD dan halaman publik tersedia; keamanan unggahan/unduhan diuji di Fase 1. |
| 7.7 Informasi layanan | Sebagian | Modul `layanan`, `AdminModuleController` | Repeater syarat/langkah dan pratinjau WhatsApp memiliki test; pengurutan visual dan duplikasi masih perlu pemeriksaan. |
| 7.8 Potensi desa | Sebagian | Modul `potensi`, `AdminModuleController` | CRUD tersedia; peta interaktif, foto banyak, dan normalisasi nomor WA perlu audit. |
| 7.9 Profil desa | Sebagian | `AdminVillageProfileController`, `/admin/profil-desa` | Profil dapat dikelola; penyimpanan per tab dan metadata pembaruan perlu dicocokkan. |
| 7.10 Perangkat desa | Sebagian | Modul `perangkat-desa` | CRUD dan relasi hierarki tersedia; crop foto dan pratinjau bagan belum ditemukan pada audit awal. |
| 7.11 Statistik dan angka ringkas | Sebagian | `AdminStatisticsController`, modul `statistik` dan `angka-ringkas` | Grid per tahun, salin, dan CSV tersedia; pratinjau grafik dan tombol ambil dari statistik perlu dilengkapi. |
| 7.12 Banner dan layanan cepat | Sebagian | Modul `banner` dan `layanan-cepat` | CRUD tersedia; batas lima banner aktif dan pratinjau desktop/mobile perlu diverifikasi. |
| 7.13 Menu navigasi | Sebagian | `AdminUtilityController`, `/admin/menu` | Pengelolaan dan pemulihan menu bawaan tersedia; validasi dua level dan tautan rusak perlu audit. |
| 7.14 Pengaturan situs | Sebagian | `AdminUtilityController`, `/admin/pengaturan` | Pengaturan dasar tersedia; beberapa tab, validasi, cache, dan mode pemeliharaan diperiksa di fase berikutnya. |
| 7.15 Pesan masuk | Belum | Skema `contact_messages`; tidak ada route/form publik aktif | Belum ada jalur penerimaan pesan aktif; modul opsional ini belum dapat dipakai. |
| 8. Rich text | Sebagian | `RichTextSanitizer`, `resources/views/admin/form.blade.php` | Sanitizer server tersedia; toolbar dan perilaku editor penuh perlu dilengkapi/audit. |
| 9. Pustaka media | Sebagian | `AdminUtilityController`, `/admin/media` | Upload dan varian gambar tersedia; validasi magic bytes, EXIF, pemakaian media, dan batas unggah diaudit di Fase 1. |
| 10. Manajemen pengguna | Sebagian | `AdminUtilityController`, `/admin/pengguna` | Daftar, buat, reset, nonaktif, kunci, dan pengamanan super admin tersedia; edit sebagian profil serta sesi perangkat belum ditemukan. |
| 11. Log aktivitas | Selesai | `AdminUtilityController`, `/admin/log`, `audit_logs` | Daftar, filter, diff, dan ekspor CSV tersedia; cakupan aksi audit diperiksa di Fase 1. |
| 12. Backup dan pemeliharaan | Sebagian | `AdminSystemController`, `CreateBackupNow`, `/admin/sistem` | Backup ZIP dan pencatatan tersedia; rotasi, backup otomatis, dan dokumentasi operasional diperiksa di Fase 2. |
| 13. Notifikasi admin | Belum | Tidak ditemukan route/model notifikasi panel | Lonceng notifikasi belum tersedia. |
| 14. Panduan | Sebagian | `AdminUtilityController`, `/admin/panduan`, `docs/admin-guide.md` | Halaman panduan ada; tutorial visual dan tur login pertama belum ditemukan. |
| 15–16. Route dan keamanan panel | Sebagian | `routes/web.php`, middleware admin, `RouteSmokeTest`, `AdminAccessMatrixTest` | Route GET lolos smoke test tanpa seed dan dengan seed. Matriks endpoint lengkap, CSRF, rate limit, header, dan IDOR dilanjutkan di Fase 1. |

## Temuan Fase 0

- Tiga view Blade sebelumnya menghasilkan error kompilasi: profil publik, daftar dokumen publik, dan lupa kata sandi. Sudah diperbaiki dengan memisahkan directive Blade yang menempel; terverifikasi lewat `php artisan view:cache` dan smoke test.
- Pencarian memakai `whereFullText` yang tidak didukung SQLite. Jalur SQLite kini menggunakan pencarian LIKE terikat parameter, sedangkan driver lain tetap memakai full-text. Tes publik memastikan draf tidak muncul.
- `README.md` masih berisi template bawaan Laravel. Perbaikan dokumentasi instalasi masuk Fase 6.
- Build Vite berhasil, dengan peringatan dua aset publik belum dapat diselesaikan saat build (`/fonts/plus-jakarta-sans-latin-wght-normal.woff2` dan `/images/pandan-leaf-pattern.svg`). Periksa keberadaan dan pemuatan aktualnya pada Fase 4.
