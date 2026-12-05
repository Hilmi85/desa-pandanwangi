# ERD Database Desa Pandanwangi

Skema ini menyimpan informasi publik desa, konten editorial, statistik agregat, dan akun pengelola. Tidak ada tabel untuk NIK, KK, atau data kependudukan per orang.

Target produksi adalah MySQL 8.0+ atau MariaDB 10.6+ dengan InnoDB, `utf8mb4`, dan `utf8mb4_unicode_ci`. Konfigurasi koneksi Laravel membaca environment; template ada di `.env.example`. Skrip `database/scripts/create_database.sql` membuat database. Untuk akun aplikasi, salin `create_app_user.sql.example`, ganti placeholder password, lalu gunakan nilai password yang sama di `.env`; grant dibatasi ke `pandanwangi_web.*`.

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        string username UK
        string password_hash
        enum role
        bigint avatar_media_id FK
        boolean is_active
        timestamp deleted_at
    }
    media {
        bigint id PK
        string original_name
        string file_name UK
        string path UK
        string disk
        string mime_type
        string extension
        bigint size_bytes
        json variants
        bigint uploaded_by FK
    }
    categories {
        bigint id PK
        enum type
        string name
        string slug
        boolean is_active
    }
    tags {
        bigint id PK
        string name
        string slug UK
    }
    post_tag {
        bigint id PK
        bigint post_id FK
        bigint tag_id FK
    }
    password_resets {
        bigint id PK
        string email
        string token_hash UK
        timestamp expires_at
        timestamp used_at
    }
    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
    }
    site_settings {
        bigint id PK
        enum group
        string key
        text value
        enum type
    }
    banners {
        bigint id PK
        string title
        bigint media_id FK
        int sort_order
        boolean is_active
        timestamp start_at
        timestamp end_at
    }
    menu_items {
        bigint id PK
        bigint parent_id FK
        string label
        string url
        string route_name
        enum target
        enum location
    }
    quick_links {
        bigint id PK
        string label
        string icon
        string url
        int sort_order
        boolean is_active
    }
    village_profiles {
        bigint id PK
        string singleton_key UK
        text history
        text vision
        text mission
        decimal area_size_ha
        bigint boundary_map_media_id FK
    }
    village_officials {
        bigint id PK
        string name
        string position
        bigint photo_media_id FK
        bigint parent_id FK
        date period_start
        date period_end
    }
    hamlets {
        bigint id PK
        string name
        string slug UK
        bigint cover_media_id FK
    }
    posts {
        bigint id PK
        enum type
        string title
        string slug UK
        text excerpt
        text content
        bigint category_id FK
        bigint thumbnail_media_id FK
        enum status
        timestamp published_at
        bigint author_id FK
        timestamp deleted_at
    }
    events {
        bigint id PK
        string title
        string slug UK
        text description
        timestamp start_at
        timestamp end_at
        bigint thumbnail_media_id FK
        enum status
        bigint author_id FK
        timestamp deleted_at
    }
    galleries {
        bigint id PK
        string title
        string slug UK
        bigint category_id FK
        bigint cover_media_id FK
        date event_date
        enum status
        bigint author_id FK
        timestamp deleted_at
    }
    gallery_items {
        bigint id PK
        bigint gallery_id FK
        enum type
        bigint media_id FK
        string video_url
        int sort_order
    }
    documents {
        bigint id PK
        string title
        string slug UK
        bigint category_id FK
        string document_number
        int year
        bigint file_media_id FK
        boolean is_public
        enum status
        timestamp deleted_at
    }
    services {
        bigint id PK
        string name
        string slug UK
        bigint category_id FK
        bigint form_media_id FK
        text whatsapp_template
        enum status
        timestamp deleted_at
    }
    service_requirements {
        bigint id PK
        bigint service_id FK
        text requirement
        boolean is_required
        int sort_order
    }
    service_steps {
        bigint id PK
        bigint service_id FK
        int step_number
        string title
        text description
    }
    potentials {
        bigint id PK
        enum type
        string name
        string slug UK
        text description
        bigint category_id FK
        bigint cover_media_id FK
        enum status
        timestamp deleted_at
    }
    potential_images {
        bigint id PK
        bigint potential_id FK
        bigint media_id FK
        text caption
        int sort_order
    }
    budget_years {
        bigint id PK
        int year UK
        string title
        enum status
        timestamp published_at
    }
    budget_items {
        bigint id PK
        bigint budget_year_id FK
        enum type
        bigint parent_id FK
        string code
        string name
        decimal budget_amount
        decimal realization_amount
    }
    statistic_categories {
        bigint id PK
        string name
        string slug UK
        enum chart_type
        boolean is_active
    }
    statistic_items {
        bigint id PK
        bigint statistic_category_id FK
        int year
        string label
        decimal value
    }
    highlight_stats {
        bigint id PK
        string label
        text value
        string unit
        string icon
        boolean is_active
    }
    contact_messages {
        bigint id PK
        string name
        string contact
        text message
        boolean is_read
        bigint read_by FK
    }
    daily_visits {
        bigint id PK
        date date UK
        bigint visits_count
        bigint unique_visitors_count
    }
    page_visits {
        bigint id PK
        date date
        string path
        string content_type
        bigint content_id
        bigint visits_count
    }

    users o|--o{ media : uploads
    users o|--o{ posts : authors
    users o|--o{ events : authors
    users o|--o{ galleries : authors
    users o|--o{ audit_logs : actors
    users o|--o{ contact_messages : reads
    media o|--o{ users : avatars
    media o|--o{ banners : displays
    media o|--o{ posts : thumbnails
    media o|--o{ events : thumbnails
    media o|--o{ village_profiles : maps
    media o|--o{ village_officials : photos
    media o|--o{ hamlets : covers
    media o|--o{ galleries : covers
    media o|--o{ gallery_items : files
    media ||--o{ documents : files
    media o|--o{ services : forms
    media o|--o{ potentials : covers
    media ||--o{ potential_images : files
    categories o|--o{ posts : classifies
    categories o|--o{ galleries : classifies
    categories o|--o{ documents : classifies
    categories o|--o{ services : classifies
    categories o|--o{ potentials : classifies
    posts ||--o{ post_tag : tagged
    tags ||--o{ post_tag : assigned
    galleries ||--o{ gallery_items : contains
    services ||--o{ service_requirements : requires
    services ||--o{ service_steps : steps
    potentials ||--o{ potential_images : contains
    budget_years ||--o{ budget_items : contains
    budget_items o|--o{ budget_items : parent_of
    statistic_categories ||--o{ statistic_items : contains
    village_officials o|--o{ village_officials : supervises
    menu_items o|--o{ menu_items : parent_of
```

## Urutan migrasi

1. `media`, `categories`, `tags` dibuat dahulu karena dipakai oleh entitas lain.
2. Tabel `users` bawaan Laravel diperluas dengan role, username, avatar, status akun, audit login, dan soft delete.
3. `password_resets` dan `audit_logs`.
4. Pengaturan situs, banner, navigasi, dan quick link.
5. Profil, perangkat, dan dusun.
6. Berita, agenda, galeri, dokumen, layanan, dan potensi beserta tabel anak/pivot.
7. Tahun dan rincian anggaran.
8. Statistik, pesan kontak opsional, dan agregat kunjungan.
9. Constraint sumber item galeri dan indeks pencarian teks penuh.

## Aturan skema dan aplikasi

- Tabel domain memakai `id` auto increment BIGINT serta `created_at` dan `updated_at`. Entitas konten yang ditandai pada prompt memakai `deleted_at` dan Eloquent SoftDeletes. `village_profiles` hanya menerima `singleton_key = main`, dibatasi oleh key unik, model, dan constraint database.
- `users.role` hanya menerima `super_admin` dan `admin_konten`. Password disimpan di `password_hash`; akun awal membaca nama, email, username, dan password dari `SUPER_ADMIN_*` di `.env` dan bisa langsung dipakai masuk tanpa kewajiban mengganti password.
- Slug dibuat lowercase dari `title` atau `name`, dengan akhiran `-2`, `-3`, dan seterusnya bila sudah ada. Slug kategori unik per `type`; slug konten dan tag unik global. Saat soft delete, slug konten diberi penanda unik bila panjang kolom mencukupi sehingga slug asal bisa dipakai ulang. Saat restore, slug asal dipulihkan atau diberi akhiran unik jika telah dipakai konten lain; slug panjang yang tidak dapat diberi penanda tetap diperiksa oleh generator slug.
- Kategori, status, tipe konten, tipe statistik, tipe media galeri, dan tipe anggaran menggunakan kolom enum pada migrasi.
- Relasi anak memakai cascade jika datanya tidak bermakna tanpa induk. Referensi opsional memakai `SET NULL`. File wajib atau yang menjadi anggota galeri/potensi memakai `RESTRICT`, dan model `Media` juga memblokir penghapusan selama file masih direferensikan.
- `gallery_items` wajib mengisi tepat satu dari `media_id` atau `video_url`. SQLite memakai trigger untuk constraint ini; MySQL/PostgreSQL memakai CHECK constraint.
- SQLite memakai FTS5 dengan trigger sinkronisasi; MySQL/MariaDB memakai FULLTEXT index InnoDB dan PostgreSQL memakai GIN `tsvector`. Migrasi pencarian mendukung SQLite, MySQL, MariaDB, dan PostgreSQL.
- Konten publik mengambil status `published` dan baris yang tidak di-soft-delete. Scope `Post::visible()` menyaring pengumuman kedaluwarsa; scope `published()` masih tersedia untuk arsip.
- Command `content:publish-scheduled` menerbitkan konten terjadwal tiap menit melalui Laravel Scheduler dan mencatat aksi otomatis ke `audit_logs`. Jalankan `php artisan schedule:work` saat pengembangan atau pasang cron `php artisan schedule:run` setiap menit di server.
- Model konten dengan `views_count` menyediakan `recordSessionView()` untuk membatasi kenaikan menjadi sekali per sesi per konten. Handler halaman detail perlu memanggil method ini.
- `Event::displayStatus()` menghitung label `akan datang`, `berlangsung`, atau `selesai` dari waktu mulai dan selesai; status agenda itu tidak disimpan sebagai kolom.
- Model yang memakai SoftDeletes menolak `forceDelete()` kecuali aktor terautentikasi ber-role `super_admin`.
- Seed konten contoh berstatus `draft` dan diberi label `[CONTOH]`, sehingga tidak muncul ke publik sebelum diverifikasi dan diterbitkan.
- `site_settings` menyimpan referensi media sebagai pasangan key-value, bukan foreign key SQL. Model media memeriksa key gambar identitas/SEO sebelum menghapus berkas.
- Model media membatasi ekstensi dan MIME yang terdeteksi server ke JPG, PNG, WebP, PDF, DOCX, dan XLSX; batas ukuran gambar 5 MB dan dokumen 10 MB. Nama file baru dibuat secara acak.
- `page_visits.content_type` dan `content_id` sengaja tidak menjadi foreign key karena menunjuk beberapa jenis konten. Data kunjungan disimpan per hari/per halaman, bukan log per request; IP mentah tidak disimpan.
- `hamlets` dan `contact_messages` disertakan sebagai opsi yang dapat dihapus bila halaman dusun atau formulir kontak tidak digunakan.
- Laravel tetap memiliki tabel infrastruktur bawaan `password_reset_tokens`, sessions, cache, dan queue. Tabel `password_resets` di skema ini memakai `token_hash`; integrasi broker reset password perlu dikonfigurasi terpisah bila fitur reset password diaktifkan.

## Indeks unik dan komposit utama

- `categories (type, slug)`; `site_settings (group, key)`; `post_tag (post_id, tag_id)`.
- `statistic_items (statistic_category_id, year, label)`; `service_steps (service_id, step_number)`.
- `page_visits (date, path)`; `budget_years.year`; `daily_visits.date`.
- Foreign key, status, tanggal publikasi, tahun, tipe, kategori, dan kolom filter lain diberi indeks pada migrasi.
