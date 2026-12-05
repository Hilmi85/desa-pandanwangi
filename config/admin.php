<?php

use App\Models\Banner;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\Page;
use App\Models\Post;
use App\Models\Potential;
use App\Models\QuickLink;
use App\Models\Service;
use App\Models\StatisticCategory;
use App\Models\Tag;
use App\Models\VillageOfficial;

return [
    'backup' => [
        'mysql_dump_binary' => env('MYSQL_DUMP_BINARY', 'mysqldump'),
        'timeout_seconds' => 300,
    ],
    'roles' => [
        'super_admin' => ['*'],
        'admin_konten' => [
            'dashboard.view', 'posts.view', 'posts.create', 'posts.update', 'posts.delete', 'posts.restore', 'posts.publish',
            'events.view', 'events.create', 'events.update', 'events.delete', 'events.restore', 'events.publish',
            'galleries.view', 'galleries.create', 'galleries.update', 'galleries.delete', 'galleries.restore', 'galleries.publish',
            'pages.view', 'pages.create', 'pages.update', 'pages.delete', 'pages.restore', 'pages.publish',
            'budget_years.view', 'budget_years.create', 'budget_years.update', 'budget_years.delete', 'budget_years.publish',
            'documents.view', 'documents.create', 'documents.update', 'documents.delete', 'documents.restore', 'documents.publish',
            'services.view', 'services.create', 'services.update', 'services.delete', 'services.restore', 'services.publish',
            'potentials.view', 'potentials.create', 'potentials.update', 'potentials.delete', 'potentials.restore', 'potentials.publish',
            'profile.view', 'profile.update', 'officials.view', 'officials.create', 'officials.update', 'officials.delete',
            'hamlets.view', 'hamlets.create', 'hamlets.update', 'hamlets.delete', 'statistics.view', 'statistics.create', 'statistics.update', 'statistics.delete',
            'highlights.view', 'highlights.create', 'highlights.update', 'highlights.delete',
            'banners.view', 'banners.create', 'banners.update', 'banners.delete',
            'quick_links.view', 'quick_links.create', 'quick_links.update', 'quick_links.delete',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete', 'tags.view', 'tags.create', 'tags.update', 'tags.delete',
            'media.view', 'media.create', 'media.update', 'media.delete', 'messages.view', 'messages.update',
            'account.view', 'account.update', 'guide.view',
        ],
    ],
    'permissions' => [
        'dashboard.view' => 'Melihat dashboard',
        'posts.view' => 'Melihat berita dan pengumuman', 'posts.create' => 'Membuat berita dan pengumuman', 'posts.update' => 'Mengubah berita dan pengumuman', 'posts.delete' => 'Memindahkan berita dan pengumuman ke sampah', 'posts.restore' => 'Memulihkan berita dan pengumuman', 'posts.force_delete' => 'Menghapus berita dan pengumuman permanen', 'posts.publish' => 'Menerbitkan berita dan pengumuman',
        'events.view' => 'Melihat agenda', 'events.create' => 'Membuat agenda', 'events.update' => 'Mengubah agenda', 'events.delete' => 'Memindahkan agenda ke sampah', 'events.restore' => 'Memulihkan agenda', 'events.force_delete' => 'Menghapus agenda permanen', 'events.publish' => 'Menerbitkan agenda',
        'galleries.view' => 'Melihat galeri', 'galleries.create' => 'Membuat album', 'galleries.update' => 'Mengubah album', 'galleries.delete' => 'Memindahkan album ke sampah', 'galleries.restore' => 'Memulihkan album', 'galleries.force_delete' => 'Menghapus album permanen', 'galleries.publish' => 'Menerbitkan album',
        'pages.view' => 'Melihat halaman statis', 'pages.create' => 'Membuat halaman statis', 'pages.update' => 'Mengubah halaman statis', 'pages.delete' => 'Memindahkan halaman statis ke sampah', 'pages.restore' => 'Memulihkan halaman statis', 'pages.force_delete' => 'Menghapus halaman statis permanen', 'pages.publish' => 'Menerbitkan halaman statis',
        'budget_years.view' => 'Melihat APBDes', 'budget_years.create' => 'Membuat tahun anggaran', 'budget_years.update' => 'Mengubah APBDes', 'budget_years.delete' => 'Menghapus tahun anggaran', 'budget_years.publish' => 'Menerbitkan APBDes',
        'documents.view' => 'Melihat dokumen publik', 'documents.create' => 'Menambahkan dokumen publik', 'documents.update' => 'Mengubah dokumen publik', 'documents.delete' => 'Memindahkan dokumen ke sampah', 'documents.restore' => 'Memulihkan dokumen', 'documents.force_delete' => 'Menghapus dokumen permanen', 'documents.publish' => 'Menerbitkan dokumen',
        'services.view' => 'Melihat informasi layanan', 'services.create' => 'Menambahkan informasi layanan', 'services.update' => 'Mengubah informasi layanan', 'services.delete' => 'Memindahkan layanan ke sampah', 'services.restore' => 'Memulihkan layanan', 'services.force_delete' => 'Menghapus layanan permanen', 'services.publish' => 'Menerbitkan layanan',
        'potentials.view' => 'Melihat potensi desa', 'potentials.create' => 'Menambahkan potensi desa', 'potentials.update' => 'Mengubah potensi desa', 'potentials.delete' => 'Memindahkan potensi ke sampah', 'potentials.restore' => 'Memulihkan potensi', 'potentials.force_delete' => 'Menghapus potensi permanen', 'potentials.publish' => 'Menerbitkan potensi',
        'profile.view' => 'Melihat profil desa', 'profile.update' => 'Mengubah profil desa', 'officials.view' => 'Melihat perangkat desa', 'officials.create' => 'Menambahkan perangkat desa', 'officials.update' => 'Mengubah perangkat desa', 'officials.delete' => 'Menghapus perangkat desa',
        'hamlets.view' => 'Melihat dusun', 'hamlets.create' => 'Menambahkan dusun', 'hamlets.update' => 'Mengubah dusun', 'hamlets.delete' => 'Menghapus dusun', 'statistics.view' => 'Melihat statistik', 'statistics.create' => 'Menambahkan kategori statistik', 'statistics.update' => 'Mengubah statistik', 'statistics.delete' => 'Menghapus kategori statistik',
        'highlights.view' => 'Melihat angka ringkas', 'highlights.create' => 'Menambahkan angka ringkas', 'highlights.update' => 'Mengubah angka ringkas', 'highlights.delete' => 'Menghapus angka ringkas',
        'banners.view' => 'Melihat banner', 'banners.create' => 'Menambahkan banner', 'banners.update' => 'Mengubah banner', 'banners.delete' => 'Menghapus banner',
        'quick_links.view' => 'Melihat layanan cepat', 'quick_links.create' => 'Menambahkan layanan cepat', 'quick_links.update' => 'Mengubah layanan cepat', 'quick_links.delete' => 'Menghapus layanan cepat',
        'menus.manage' => 'Mengelola menu navigasi', 'categories.view' => 'Melihat kategori', 'categories.create' => 'Menambahkan kategori', 'categories.update' => 'Mengubah kategori', 'categories.delete' => 'Menghapus kategori', 'tags.view' => 'Melihat tag', 'tags.create' => 'Menambahkan tag', 'tags.update' => 'Mengubah tag', 'tags.delete' => 'Menghapus tag',
        'media.view' => 'Melihat pustaka media', 'media.create' => 'Mengunggah media', 'media.update' => 'Mengubah informasi media', 'media.delete' => 'Menghapus media', 'messages.view' => 'Melihat pesan masuk', 'messages.update' => 'Menandai pesan masuk sudah dibaca', 'messages.delete' => 'Menghapus pesan masuk',
        'account.view' => 'Melihat profil sendiri', 'account.update' => 'Mengubah profil sendiri', 'settings.manage' => 'Mengelola pengaturan situs', 'users.manage' => 'Mengelola pengguna', 'audit.view' => 'Melihat log aktivitas', 'backup.manage' => 'Mengelola backup dan pemeliharaan', 'guide.view' => 'Melihat panduan admin',
    ],
    'modules' => [
        'berita' => [
            'title' => 'Berita', 'singular' => 'berita', 'permission' => 'posts', 'model' => Post::class,
            'scope' => ['type' => 'news'], 'search' => ['title', 'excerpt'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'sanitize' => ['content'],
            'category_type' => 'post', 'columns' => ['title' => 'Judul berita', 'category.name' => 'Kategori', 'status' => 'Status', 'published_at' => 'Tanggal terbit'],
            'fields' => [
                ['name' => 'title', 'label' => 'Judul berita', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'excerpt', 'label' => 'Ringkasan', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500']],
                ['name' => 'content', 'label' => 'Isi berita', 'type' => 'richtext', 'required' => true, 'rules' => ['string']],
                ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']],
                ['name' => 'tag_ids', 'label' => 'Tag', 'type' => 'tags'],
                ['name' => 'thumbnail_media_id', 'label' => 'Gambar utama', 'type' => 'media', 'rules' => ['nullable', 'integer']],
                ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                ['name' => 'is_featured', 'label' => 'Tampilkan sebagai berita unggulan', 'type' => 'checkbox', 'rules' => ['boolean']],
                ['name' => 'meta_title', 'label' => 'Judul SEO', 'type' => 'text', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'meta_description', 'label' => 'Deskripsi SEO', 'type' => 'textarea', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:500']],
            ],
        ],
        'pengumuman' => [
            'title' => 'Pengumuman', 'singular' => 'pengumuman', 'permission' => 'posts', 'model' => Post::class,
            'scope' => ['type' => 'announcement'], 'search' => ['title', 'excerpt'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'sanitize' => ['content'],
            'category_type' => 'announcement', 'columns' => ['title' => 'Judul pengumuman', 'is_pinned' => 'Penting', 'status' => 'Status', 'expired_at' => 'Berakhir'],
            'fields' => [
                ['name' => 'title', 'label' => 'Judul pengumuman', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']],
                ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'excerpt', 'label' => 'Ringkasan', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500']],
                ['name' => 'content', 'label' => 'Isi pengumuman', 'type' => 'richtext', 'required' => true, 'rules' => ['string']],
                ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']],
                ['name' => 'tag_ids', 'label' => 'Tag', 'type' => 'tags'],
                ['name' => 'thumbnail_media_id', 'label' => 'Gambar utama', 'type' => 'media', 'rules' => ['nullable', 'integer']],
                ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                ['name' => 'expired_at', 'label' => 'Tayang di beranda hingga', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                ['name' => 'is_pinned', 'label' => 'Tandai sebagai pengumuman penting', 'type' => 'checkbox', 'rules' => ['boolean']],
                ['name' => 'meta_title', 'label' => 'Judul SEO', 'type' => 'text', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'meta_description', 'label' => 'Deskripsi SEO', 'type' => 'textarea', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:500']],
            ],
        ],
        'agenda' => [
            'title' => 'Agenda', 'singular' => 'agenda', 'permission' => 'events', 'model' => Event::class,
            'search' => ['title', 'description', 'location_name'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'sanitize' => ['description'],
            'columns' => ['title' => 'Nama kegiatan', 'start_at' => 'Waktu mulai', 'location_name' => 'Lokasi', 'status' => 'Status'],
            'fields' => [
                ['name' => 'title', 'label' => 'Nama kegiatan', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'description', 'label' => 'Deskripsi kegiatan', 'type' => 'richtext', 'required' => true, 'rules' => ['string']], ['name' => 'start_at', 'label' => 'Waktu mulai', 'type' => 'datetime-local', 'required' => true, 'rules' => ['date']], ['name' => 'end_at', 'label' => 'Waktu selesai', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                ['name' => 'is_all_day', 'label' => 'Kegiatan berlangsung seharian', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'location_name', 'label' => 'Lokasi kegiatan', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'location_lat', 'label' => 'Lintang lokasi', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-90,90']], ['name' => 'location_lng', 'label' => 'Bujur lokasi', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-180,180']],
                ['name' => 'organizer', 'label' => 'Penyelenggara', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'contact_person', 'label' => 'Narahubung', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'thumbnail_media_id', 'label' => 'Gambar utama', 'type' => 'media', 'rules' => ['nullable', 'integer']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
            ],
        ],
        'galeri' => [
            'title' => 'Galeri', 'singular' => 'album', 'permission' => 'galleries', 'model' => Gallery::class,
            'search' => ['title', 'description'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'sanitize' => ['description'], 'category_type' => 'gallery',
            'columns' => ['title' => 'Nama album', 'event_date' => 'Tanggal kegiatan', 'items_count' => 'Foto dan video', 'status' => 'Status'], 'with_count' => ['items'],
            'fields' => [
                ['name' => 'title', 'label' => 'Nama album', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'description', 'label' => 'Deskripsi album', 'type' => 'richtext', 'rules' => ['nullable', 'string']], ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']], ['name' => 'cover_media_id', 'label' => 'Sampul album', 'type' => 'media', 'rules' => ['nullable', 'integer']], ['name' => 'event_date', 'label' => 'Tanggal kegiatan', 'type' => 'date', 'rules' => ['nullable', 'date']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
            ],
        ],
        'halaman' => [
            'title' => 'Halaman Statis', 'singular' => 'halaman', 'permission' => 'pages', 'model' => Page::class, 'search' => ['title', 'content'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'sanitize' => ['content'],
            'columns' => ['title' => 'Judul halaman', 'show_in_menu' => 'Tampil di menu', 'status' => 'Status', 'updated_at' => 'Terakhir diperbarui'],
            'fields' => [['name' => 'title', 'label' => 'Judul halaman', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'content', 'label' => 'Isi halaman', 'type' => 'richtext', 'required' => true, 'rules' => ['string']], ['name' => 'show_in_menu', 'label' => 'Tampilkan di menu navigasi', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']], ['name' => 'meta_title', 'label' => 'Judul SEO', 'type' => 'text', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'meta_description', 'label' => 'Deskripsi SEO', 'type' => 'textarea', 'panel' => 'seo', 'rules' => ['nullable', 'string', 'max:500']]],
        ],
        'apbdes' => [
            'title' => 'APBDes', 'singular' => 'tahun anggaran', 'permission' => 'budget_years', 'model' => BudgetYear::class, 'search' => ['title', 'year'], 'title_column' => 'title', 'status' => true, 'trash' => false,
            'status_values' => ['draft' => 'Draf', 'published' => 'Terbit'], 'publication_mode' => 'simple',
            'columns' => ['title' => 'Tahun anggaran', 'year' => 'Tahun', 'status' => 'Status', 'published_at' => 'Tanggal terbit'],
            'fields' => [['name' => 'year', 'label' => 'Tahun anggaran', 'type' => 'number', 'required' => true, 'unique' => true, 'rules' => ['integer', 'between:2000,2100']], ['name' => 'title', 'label' => 'Judul APBDes', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'notes', 'label' => 'Catatan pembaruan', 'type' => 'textarea', 'rules' => ['nullable', 'string']]],
        ],
        'dokumen' => [
            'title' => 'Dokumen Publik', 'singular' => 'dokumen', 'permission' => 'documents', 'model' => Document::class, 'search' => ['title', 'document_number', 'description'], 'title_column' => 'title', 'status' => true, 'trash' => true, 'slug' => 'title', 'category_type' => 'document', 'columns' => ['title' => 'Judul dokumen', 'document_number' => 'Nomor', 'year' => 'Tahun', 'status' => 'Status'],
            'fields' => [['name' => 'title', 'label' => 'Judul dokumen', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'document_number', 'label' => 'Nomor dokumen', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']], ['name' => 'year', 'label' => 'Tahun', 'type' => 'number', 'required' => true, 'rules' => ['integer', 'between:1900,2100']], ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']], ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'rules' => ['nullable', 'string']], ['name' => 'file_media_id', 'label' => 'Berkas PDF di pustaka media', 'type' => 'media', 'rules' => ['required', 'integer']], ['name' => 'is_public', 'label' => 'Tampilkan untuk umum', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']]],
        ],
        'layanan' => [
            'title' => 'Informasi Layanan', 'singular' => 'layanan', 'permission' => 'services', 'model' => Service::class, 'search' => ['name', 'short_description', 'description'], 'title_column' => 'name', 'status' => true, 'trash' => true, 'slug' => 'name', 'sanitize' => ['description'], 'category_type' => 'service', 'columns' => ['name' => 'Nama layanan', 'category.name' => 'Kategori', 'sort_order' => 'Urutan', 'status' => 'Status'],
            'fields' => [['name' => 'name', 'label' => 'Nama layanan', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'short_description', 'label' => 'Ringkasan', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500']], ['name' => 'description', 'label' => 'Deskripsi lengkap', 'type' => 'richtext', 'rules' => ['nullable', 'string']], ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']], ['name' => 'icon', 'label' => 'Nama ikon Lucide', 'type' => 'text', 'help' => 'Gunakan nama ikon dari pustaka ikon situs.', 'rules' => ['nullable', 'string', 'max:50']], ['name' => 'estimated_time', 'label' => 'Perkiraan waktu', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']], ['name' => 'cost_info', 'label' => 'Biaya', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']], ['name' => 'form_media_id', 'label' => 'Formulir PDF', 'type' => 'media', 'rules' => ['nullable', 'integer']], ['name' => 'whatsapp_template', 'label' => 'Pesan awal WhatsApp', 'type' => 'textarea', 'help' => 'Gunakan placeholder {service_name} untuk nama layanan.', 'rules' => ['nullable', 'string', 'max:1000']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']]],
        ],
        'potensi' => [
            'title' => 'Potensi Desa', 'singular' => 'potensi', 'permission' => 'potentials', 'model' => Potential::class, 'search' => ['name', 'description', 'address'], 'title_column' => 'name', 'status' => true, 'trash' => true, 'slug' => 'name', 'sanitize' => ['description'], 'category_type' => 'potential', 'columns' => ['name' => 'Nama potensi', 'type' => 'Jenis', 'category.name' => 'Kategori', 'status' => 'Status'],
            'fields' => [['name' => 'type', 'label' => 'Jenis potensi', 'type' => 'select', 'required' => true, 'options' => ['umkm' => 'UMKM', 'tourism' => 'Wisata', 'product' => 'Produk unggulan'], 'rules' => ['required', 'in:umkm,tourism,product']], ['name' => 'name', 'label' => 'Nama potensi', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'richtext', 'rules' => ['nullable', 'string']], ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'category', 'rules' => ['nullable', 'integer']], ['name' => 'price_min', 'label' => 'Harga minimum', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'min:0']], ['name' => 'price_max', 'label' => 'Harga maksimum', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'min:0', 'gte:price_min']], ['name' => 'price_note', 'label' => 'Catatan harga', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']], ['name' => 'lat', 'label' => 'Lintang lokasi', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-90,90']], ['name' => 'lng', 'label' => 'Bujur lokasi', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-180,180']], ['name' => 'owner_name', 'label' => 'Nama pemilik/pengelola', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'whatsapp', 'label' => 'WhatsApp', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']], ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']], ['name' => 'opening_hours', 'label' => 'Jam buka (format JSON)', 'type' => 'json', 'rules' => ['nullable', 'json']], ['name' => 'ticket_info', 'label' => 'Informasi tiket', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']], ['name' => 'cover_media_id', 'label' => 'Foto sampul', 'type' => 'media', 'rules' => ['nullable', 'integer']], ['name' => 'is_featured', 'label' => 'Tampilkan sebagai unggulan', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'published_at', 'label' => 'Tanggal terbit atau jadwal', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']]],
        ],
        'perangkat-desa' => [
            'title' => 'Perangkat Desa', 'singular' => 'perangkat desa', 'permission' => 'officials', 'model' => VillageOfficial::class, 'search' => ['name', 'position'], 'title_column' => 'name', 'trash' => false, 'columns' => ['name' => 'Nama', 'position' => 'Jabatan', 'is_active' => 'Status'],
            'fields' => [['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'position', 'label' => 'Jabatan', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'photo_media_id', 'label' => 'Foto', 'type' => 'media', 'rules' => ['nullable', 'integer']], ['name' => 'parent_id', 'label' => 'Atasan langsung', 'type' => 'official', 'rules' => ['nullable', 'integer']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'period_start', 'label' => 'Awal masa jabatan', 'type' => 'date', 'rules' => ['nullable', 'date']], ['name' => 'period_end', 'label' => 'Akhir masa jabatan', 'type' => 'date', 'rules' => ['nullable', 'date', 'after_or_equal:period_start']], ['name' => 'is_active', 'label' => 'Sedang menjabat', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'whatsapp', 'label' => 'WhatsApp', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']]],
        ],
        'dusun' => [
            'title' => 'Dusun', 'singular' => 'dusun', 'permission' => 'hamlets', 'model' => Hamlet::class, 'search' => ['name', 'head_name'], 'title_column' => 'name', 'slug' => 'name', 'trash' => false, 'columns' => ['name' => 'Nama dusun', 'head_name' => 'Kepala dusun', 'rt_count' => 'Jumlah RT', 'rw_count' => 'Jumlah RW'],
            'fields' => [['name' => 'name', 'label' => 'Nama dusun', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'head_name', 'label' => 'Nama kepala dusun', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'rt_count', 'label' => 'Jumlah RT', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'rw_count', 'label' => 'Jumlah RW', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'string']], ['name' => 'cover_media_id', 'label' => 'Foto sampul', 'type' => 'media', 'rules' => ['nullable', 'integer']]],
        ],
        'statistik' => [
            'title' => 'Kategori Statistik', 'singular' => 'kategori statistik', 'permission' => 'statistics', 'model' => StatisticCategory::class, 'search' => ['name', 'description'], 'title_column' => 'name', 'trash' => false, 'slug' => 'name', 'columns' => ['name' => 'Nama kategori', 'chart_type' => 'Jenis grafik', 'sort_order' => 'Urutan', 'is_active' => 'Aktif'],
            'fields' => [['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'chart_type', 'label' => 'Jenis grafik', 'type' => 'select', 'required' => true, 'options' => ['bar' => 'Batang', 'pie' => 'Lingkaran', 'line' => 'Garis', 'number' => 'Angka'], 'rules' => ['required', 'in:bar,pie,line,number']], ['name' => 'description', 'label' => 'Keterangan sumber data', 'type' => 'textarea', 'rules' => ['nullable', 'string']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'is_active', 'label' => 'Tampilkan ke publik', 'type' => 'checkbox', 'rules' => ['boolean']]],
        ],
        'angka-ringkas' => [
            'title' => 'Angka Ringkas Beranda', 'singular' => 'angka ringkas', 'permission' => 'highlights', 'model' => HighlightStat::class, 'search' => ['label', 'value'], 'title_column' => 'label', 'trash' => false, 'columns' => ['label' => 'Label', 'value' => 'Nilai', 'unit' => 'Satuan', 'is_active' => 'Aktif'],
            'fields' => [['name' => 'label', 'label' => 'Label', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'value', 'label' => 'Nilai', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:100']], ['name' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']], ['name' => 'icon', 'label' => 'Nama ikon Lucide', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'is_active', 'label' => 'Tampilkan ke publik', 'type' => 'checkbox', 'rules' => ['boolean']]],
        ],
        'banner' => [
            'title' => 'Banner Beranda', 'singular' => 'banner', 'permission' => 'banners', 'model' => Banner::class, 'search' => ['title', 'subtitle'], 'title_column' => 'title', 'trash' => false, 'columns' => ['title' => 'Judul banner', 'sort_order' => 'Urutan', 'is_active' => 'Aktif', 'start_at' => 'Mulai tayang'],
            'fields' => [['name' => 'title', 'label' => 'Judul banner', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'subtitle', 'label' => 'Subjudul', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500']], ['name' => 'media_id', 'label' => 'Gambar banner', 'type' => 'media', 'required' => true, 'rules' => ['integer']], ['name' => 'link_url', 'label' => 'Alamat tautan tombol', 'type' => 'url', 'rules' => ['nullable', 'url', 'max:2048']], ['name' => 'button_text', 'label' => 'Teks tombol', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']], ['name' => 'start_at', 'label' => 'Mulai tayang', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']], ['name' => 'end_at', 'label' => 'Akhir tayang', 'type' => 'datetime-local', 'rules' => ['nullable', 'date', 'after_or_equal:start_at']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'rules' => ['boolean']]],
        ],
        'layanan-cepat' => [
            'title' => 'Layanan Cepat', 'singular' => 'layanan cepat', 'permission' => 'quick_links', 'model' => QuickLink::class, 'search' => ['label', 'url'], 'title_column' => 'label', 'trash' => false, 'columns' => ['label' => 'Label', 'url' => 'Alamat tautan', 'sort_order' => 'Urutan', 'is_active' => 'Aktif'],
            'fields' => [['name' => 'label', 'label' => 'Label', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'icon', 'label' => 'Nama ikon Lucide', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:50']], ['name' => 'url', 'label' => 'Alamat tautan', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:2048']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'is_active', 'label' => 'Tampilkan di beranda', 'type' => 'checkbox', 'rules' => ['boolean']]],
        ],
        'kategori' => [
            'title' => 'Kategori', 'singular' => 'kategori', 'permission' => 'categories', 'model' => Category::class, 'search' => ['name', 'description'], 'title_column' => 'name', 'trash' => false, 'columns' => ['name' => 'Nama kategori', 'type' => 'type', 'slug' => 'Alamat tautan', 'is_active' => 'Aktif'],
            'fields' => [['name' => 'type', 'label' => 'Untuk bagian', 'type' => 'select', 'required' => true, 'options' => ['post' => 'Berita', 'announcement' => 'Pengumuman', 'gallery' => 'Galeri', 'potential' => 'Potensi', 'document' => 'Dokumen', 'service' => 'Layanan'], 'rules' => ['required', 'in:post,announcement,gallery,potential,document,service']], ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']], ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'rules' => ['nullable', 'string']], ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['integer', 'min:0']], ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'rules' => ['boolean']]],
        ],
        'tag' => [
            'title' => 'Tag', 'singular' => 'tag', 'permission' => 'tags', 'model' => Tag::class, 'search' => ['name'], 'title_column' => 'name', 'trash' => false, 'columns' => ['name' => 'Nama tag', 'slug' => 'Alamat tautan'],
            'fields' => [['name' => 'name', 'label' => 'Nama tag', 'type' => 'text', 'required' => true, 'rules' => ['string', 'max:255']], ['name' => 'slug', 'label' => 'Alamat tautan', 'type' => 'slug', 'rules' => ['nullable', 'string', 'max:255']]],
        ],
    ],
    'navigation' => [
        ['group' => 'Utama', 'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'permission' => 'dashboard.view', 'icon' => 'home'],
        ]],
        ['group' => 'Konten', 'items' => [
            ['label' => 'Berita', 'module' => 'berita', 'icon' => 'file-text'],
            ['label' => 'Pengumuman', 'module' => 'pengumuman', 'icon' => 'megaphone'],
            ['label' => 'Agenda', 'module' => 'agenda', 'icon' => 'calendar'],
            ['label' => 'Galeri', 'module' => 'galeri', 'icon' => 'image'],
            ['label' => 'Halaman Statis', 'module' => 'halaman', 'icon' => 'book-open'],
            ['label' => 'Kategori', 'module' => 'kategori', 'icon' => 'tag'],
            ['label' => 'Tag', 'module' => 'tag', 'icon' => 'tag'],
        ]],
        ['group' => 'Transparansi', 'items' => [
            ['label' => 'APBDes', 'module' => 'apbdes', 'icon' => 'chart'],
            ['label' => 'Dokumen Publik', 'module' => 'dokumen', 'icon' => 'file-text'],
        ]],
        ['group' => 'Layanan & Potensi', 'items' => [
            ['label' => 'Informasi Layanan', 'module' => 'layanan', 'icon' => 'store'],
            ['label' => 'Potensi Desa', 'module' => 'potensi', 'icon' => 'leaf'],
        ]],
        ['group' => 'Profil & Data', 'items' => [
            ['label' => 'Profil Desa', 'route' => 'admin.village-profile.edit', 'permission' => 'profile.view', 'icon' => 'building'],
            ['label' => 'Perangkat Desa', 'module' => 'perangkat-desa', 'icon' => 'users'],
            ['label' => 'Dusun', 'module' => 'dusun', 'icon' => 'map'],
            ['label' => 'Statistik Desa', 'module' => 'statistik', 'icon' => 'chart'],
            ['label' => 'Angka Ringkas Beranda', 'module' => 'angka-ringkas', 'icon' => 'sparkles'],
        ]],
        ['group' => 'Tampilan', 'items' => [
            ['label' => 'Banner Beranda', 'module' => 'banner', 'icon' => 'image'],
            ['label' => 'Layanan Cepat', 'module' => 'layanan-cepat', 'icon' => 'sparkles'],
            ['label' => 'Menu Navigasi', 'route' => 'admin.menu.index', 'permission' => 'menus.manage', 'icon' => 'menu'],
        ]],
        ['group' => 'Media', 'items' => [
            ['label' => 'Pustaka Media', 'route' => 'admin.media.index', 'permission' => 'media.view', 'icon' => 'image'],
        ]],
        ['group' => 'Kotak Masuk', 'items' => [
            ['label' => 'Pesan Masuk', 'route' => 'admin.messages.index', 'permission' => 'messages.view', 'icon' => 'message-circle'],
        ]],
        ['group' => 'Sistem', 'permission' => 'settings.manage', 'items' => [
            ['label' => 'Pengguna', 'route' => 'admin.users.index', 'permission' => 'users.manage', 'icon' => 'users'],
            ['label' => 'Pengaturan Situs', 'route' => 'admin.settings.edit', 'permission' => 'settings.manage', 'icon' => 'settings'],
            ['label' => 'Log Aktivitas', 'route' => 'admin.audit.index', 'permission' => 'audit.view', 'icon' => 'clock'],
            ['label' => 'Backup & Pemeliharaan', 'route' => 'admin.system.index', 'permission' => 'backup.manage', 'icon' => 'download'],
        ]],
        ['group' => 'Bantuan', 'items' => [
            ['label' => 'Panduan', 'route' => 'admin.guide', 'permission' => 'guide.view', 'icon' => 'book-open'],
        ]],
    ],
];
