## KONTEKS

Rancang dan implementasikan database untuk website informatif Desa Pandanwangi (lanjutan dari Task 1: struktur routing & alur). Fokus informasi publik, tanpa data kependudukan individual, tanpa sistem pengajuan surat/pengaduan. Role admin hanya: `super_admin` dan `admin_konten`.

## KONVENSI UMUM

- Primary key: `id` (BIGINT auto increment atau UUID, konsisten di semua tabel).
- Semua tabel memiliki `created_at`, `updated_at`.
- Tabel konten utama memiliki `deleted_at` (soft delete): users, posts, events, galleries, services, potentials, documents.
- Slug: unik, lowercase, dibuat otomatis dari judul (tangani duplikat dengan akhiran -2, -3).
- Status konten: enum `draft`, `scheduled`, `published`, `archived`.
- Nama tabel & kolom: snake_case, bahasa Inggris. Label tampilan di UI memakai Bahasa Indonesia.
- Foreign key dengan aturan jelas: relasi anak yang tidak bermakna tanpa induk memakai ON DELETE CASCADE, referensi opsional memakai ON DELETE SET NULL.
- Tambahkan index pada: slug, status, published_at, foreign key, dan kolom filter (year, type, category_id).
- Tambahkan FULLTEXT/search index pada judul dan isi untuk fitur pencarian global.

## 1. AUTENTIKASI & AUDIT

**users**
- name, email (unique), username (unique), password_hash
- role: enum(super_admin, admin_konten)
- avatar_media_id (FK media, nullable)
- is_active (bool, default true)
- failed_login_count (int, default 0), locked_until (datetime, nullable)
- last_login_at, last_login_ip

**password_resets**
- email, token_hash, expires_at, used_at

**audit_logs**
- user_id (FK users, SET NULL), action (create/update/delete/login/logout/login_failed/publish/etc.)
- entity_type, entity_id, description
- old_values (JSON, nullable), new_values (JSON, nullable)
- ip_address, user_agent, created_at
- Index: user_id, entity_type+entity_id, created_at

## 2. PENGATURAN UMUM & TAMPILAN

**site_settings** (key-value, dikelompokkan)
- group (identity, contact, social, seo, appearance), key (unique per group), value (text/JSON), type (text/image/json/bool)
- Kunci minimal: village_name, tagline, logo_media_id, favicon_media_id, address, whatsapp, phone, email, service_hours (JSON per hari), facebook_url, instagram_url, youtube_url, tiktok_url, map_lat, map_lng, map_embed_url, seo_title, seo_description, og_image_media_id, welcome_title, welcome_text, head_name (nama kepala desa), head_photo_media_id, footer_text

**banners** (hero/slider beranda)
- title, subtitle, media_id, link_url, button_text, sort_order, is_active, start_at, end_at

**menu_items** (navigasi dinamis)
- parent_id (self FK, nullable), label, url atau route_name, target (_self/_blank), sort_order, is_active, location (header/footer)

**quick_links** (layanan cepat di beranda)
- label, icon, url, sort_order, is_active

## 3. MEDIA (FILE TERPUSAT)

**media**
- original_name, file_name (hasil rename otomatis), path, disk, mime_type, extension, size_bytes
- width, height (untuk gambar), alt_text
- variants (JSON: path thumbnail/medium/webp)
- uploaded_by (FK users, SET NULL)
- Aturan: whitelist tipe (jpg, png, webp, pdf, docx, xlsx), batas ukuran (gambar 5MB, dokumen 10MB), simpan nama acak.

## 4. KATEGORI & TAG

**categories**
- type: enum(post, announcement, gallery, potential, document, service)
- name, slug, description, sort_order, is_active
- Unique: (type, slug)

**tags**: name, slug (unique)

**post_tag** (pivot): post_id, tag_id (composite unique)

## 5. PROFIL DESA

**village_profile** (singleton, 1 baris)
- history (rich text), vision (text), mission (rich text)
- area_size_ha, boundary_north, boundary_south, boundary_east, boundary_west
- altitude, climate_notes, geography_description
- demography_description (narasi singkat; angka ada di tabel statistik)
- boundary_map_media_id (FK media, nullable)

**village_officials** (struktur pemerintahan)
- name, position (kepala desa, sekdes, kaur, kasi, kepala dusun, dll.), photo_media_id
- parent_id (self FK, untuk bagan atasan-bawahan, nullable), sort_order
- period_start, period_end, is_active
- Opsional: whatsapp (nullable)

**hamlets** [OPSIONAL, aktifkan bila ada halaman per dusun]
- name, slug, head_name, rt_count, rw_count, description, cover_media_id

## 6. BERITA & PENGUMUMAN

**posts**
- type: enum(news, announcement)
- title, slug (unique), excerpt, content (rich text)
- category_id (FK categories, SET NULL), thumbnail_media_id (FK media, SET NULL)
- status, published_at (dipakai juga untuk jadwal terbit)
- is_featured (bool), is_pinned (bool, untuk pengumuman penting)
- expired_at (nullable, khusus pengumuman)
- views_count (int, default 0)
- meta_title, meta_description
- author_id (FK users, SET NULL)
- Index: type+status+published_at

## 7. AGENDA

**events**
- title, slug, description (rich text), location_name, location_lat, location_lng
- start_at, end_at, is_all_day
- thumbnail_media_id, status, organizer, contact_person (opsional)
- views_count, meta_title, meta_description, author_id
- Status tampilan "akan datang/berlangsung/selesai" dihitung dari start_at & end_at (bukan kolom).

## 8. GALERI

**galleries** (album)
- title, slug, description, category_id, cover_media_id, event_date, status, views_count, author_id

**gallery_items**
- gallery_id (FK CASCADE), type: enum(photo, video)
- media_id (untuk foto, nullable) atau video_url (untuk YouTube, nullable)
- caption, sort_order
- Constraint: salah satu dari media_id/video_url wajib terisi.

## 9. TRANSPARANSI

**budget_years**
- year (unique), title (mis. "APBDes 2026"), status (draft/published), notes, published_at

**budget_items** (APBDes & realisasi)
- budget_year_id (FK CASCADE)
- type: enum(income, expense, financing)
- parent_id (self FK, nullable, untuk hierarki bidang → sub-bidang → uraian)
- code (kode rekening, nullable), name
- budget_amount (DECIMAL 18,2), realization_amount (DECIMAL 18,2, default 0)
- sort_order
- Persentase realisasi dihitung di aplikasi, bukan disimpan.

**documents** (Perdes, laporan, dokumen publik)
- title, slug, description, category_id (type=document)
- document_number (nomor Perdes/dokumen, nullable), year
- file_media_id (FK media), is_public (bool), status
- download_count, published_at

## 10. INFORMASI LAYANAN

**services**
- name, slug, short_description, description (rich text)
- category_id (type=service, nullable), icon
- estimated_time (text, mis. "1 hari kerja"), cost_info (text, mis. "Gratis")
- form_media_id (template/formulir PDF unduhan, nullable)
- whatsapp_template (text, pesan awal WhatsApp, mendukung placeholder {service_name})
- status, sort_order, views_count

**service_requirements**
- service_id (FK CASCADE), requirement (text), is_required (bool), sort_order

**service_steps**
- service_id (FK CASCADE), step_number, title, description

## 11. POTENSI DESA

**potentials**
- type: enum(umkm, tourism, product)
- name, slug, description (rich text), category_id (nullable)
- price_min, price_max (DECIMAL, nullable) atau price_note (text)
- address, lat, lng
- owner_name, whatsapp, phone, instagram_url, website_url (semua nullable)
- opening_hours (text/JSON, untuk wisata), ticket_info (text, untuk wisata)
- cover_media_id, status, is_featured, views_count
- meta_title, meta_description

**potential_images**
- potential_id (FK CASCADE), media_id, caption, sort_order

## 12. STATISTIK DESA (AGREGAT)

**statistic_categories**
- name (mis. "Jumlah Penduduk", "Jenis Kelamin", "Pekerjaan", "Pendidikan", "Agama", "Kelompok Usia")
- slug, chart_type: enum(bar, pie, line, number), description, sort_order, is_active

**statistic_items**
- statistic_category_id (FK CASCADE)
- year (int), label (mis. "Laki-laki", "Petani"), value (BIGINT/DECIMAL), sort_order
- Unique: (statistic_category_id, year, label)

**highlight_stats** (angka ringkas di beranda, mis. total penduduk, jumlah dusun, luas wilayah)
- label, value (text), unit, icon, sort_order, is_active

## 13. KONTAK

**contact_messages** [OPSIONAL, hanya jika formulir kontak diaktifkan]
- name, contact (email/WA), message
- is_read (bool), read_at, read_by (FK users, SET NULL)
- ip_address, user_agent
- Tanpa status tindak lanjut/balasan di sistem (read-only + tanda sudah dibaca).

## 14. STATISTIK PENGUNJUNG

**daily_visits**
- date (unique), visits_count, unique_visitors_count

**page_visits** (agregat per halaman per hari, BUKAN log mentah per request)
- date, path, content_type (nullable), content_id (nullable), visits_count
- Unique: (date, path)
- Jangan simpan IP mentah; bila perlu unique visitor, gunakan hash harian (IP+UA+tanggal+salt).

## RELASI UTAMA (ERD)

```mermaid
erDiagram
    users ||--o{ posts : "menulis"
    users ||--o{ audit_logs : "melakukan"
    users ||--o{ media : "mengunggah"
    categories ||--o{ posts : "mengelompokkan"
    categories ||--o{ galleries : "mengelompokkan"
    categories ||--o{ potentials : "mengelompokkan"
    categories ||--o{ documents : "mengelompokkan"
    categories ||--o{ services : "mengelompokkan"
    posts }o--o{ tags : "post_tag"
    media ||--o{ posts : "thumbnail"
    media ||--o{ events : "thumbnail"
    media ||--o{ gallery_items : "berkas"
    media ||--o{ documents : "berkas"
    media ||--o{ potential_images : "foto"
    galleries ||--o{ gallery_items : "berisi"
    services ||--o{ service_requirements : "memiliki"
    services ||--o{ service_steps : "memiliki"
    potentials ||--o{ potential_images : "memiliki"
    budget_years ||--o{ budget_items : "memiliki"
    budget_items ||--o{ budget_items : "induk-anak"
    village_officials ||--o{ village_officials : "atasan-bawahan"
    statistic_categories ||--o{ statistic_items : "memiliki"
    menu_items ||--o{ menu_items : "induk-anak"
```

## ATURAN BISNIS DI LEVEL DATA

- Konten berstatus `scheduled` otomatis menjadi `published` saat `published_at` terlewati (scheduler/cron, jalan tiap menit atau saat request).
- Konten publik hanya mengambil status `published` dan `deleted_at IS NULL`. Pengumuman dengan `expired_at` terlewati disembunyikan dari beranda tapi tetap bisa diakses via arsip.
- Hapus media yang masih dipakai harus diblokir atau diberi peringatan.
- Penghapusan permanen (force delete) hanya untuk super_admin.
- `views_count` bertambah maksimal 1x per pengunjung per konten per sesi (cegah refresh spam).
- Tidak ada kolom NIK, KK, atau data pribadi warga di tabel mana pun.

## SEEDER AWAL

- 1 akun super_admin (email & password diambil dari environment variable, wajib ganti saat login pertama)
- site_settings default (nama desa "Desa Pandanwangi", kontak placeholder)
- 1 baris village_profile kosong
- Kategori awal: Berita (Umum, Kegiatan, Pembangunan, Kesehatan), Pengumuman, Dokumen (Perdes, APBDes, Laporan), Potensi (Kuliner, Kerajinan, Pertanian, Wisata Alam), Layanan (Kependudukan, Surat Menyurat, Perizinan)
- Kategori statistik awal: Jumlah Penduduk, Jenis Kelamin, Kelompok Usia, Pekerjaan, Pendidikan, Agama
- Data contoh (dummy) 3 berita, 2 agenda, 1 album, 3 layanan, 3 potensi, 1 tahun APBDes agar tampilan bisa langsung dicek

## OUTPUT YANG DIHARAPKAN DARI TASK INI

1. File migrasi/skema untuk seluruh tabel di atas (urut sesuai dependensi FK).
2. Definisi model/entity beserta relasinya.
3. Seeder (akun awal, pengaturan default, kategori, data contoh).
4. Index dan constraint sesuai spesifikasi.
5. Diagram ERD final dalam file dokumentasi (mis. docs/erd.md).

Belum perlu membuat UI atau endpoint lengkap.

## TAMBAHAN TASK 2: DATABASE PRODUKSI

- DBMS target: MySQL 8.0+ atau MariaDB 10.6+, menggunakan InnoDB, charset `utf8mb4`, dan collation `utf8mb4_unicode_ci`.
- Nama database `pandanwangi_web`; user aplikasi `pandanwangi_app` hanya diberi hak pada database tersebut.
- Semua kredensial koneksi (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dibaca dari environment variable. Sediakan `.env.example` tanpa nilai rahasia.
- Slug pada tabel soft delete harus aman terhadap unique index: slug diubah dengan penanda unik saat soft delete atau proses restore harus mengecek konflik dan membuat slug unik lagi.
- Buat FULLTEXT index InnoDB untuk pencarian di `posts`, `events`, `documents`, `services`, dan `potentials`.
- Sediakan skrip `CREATE DATABASE pandanwangi_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`.
