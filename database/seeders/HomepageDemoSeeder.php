<?php

namespace Database\Seeders;

use App\BudgetYearStatus;
use App\ContentStatus;
use App\GalleryItemType;
use App\Models\Banner;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DailyVisit;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\Media;
use App\Models\PageVisit;
use App\Models\Post;
use App\Models\Potential;
use App\Models\QuickLink;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\VillageOfficial;
use App\PostType;
use App\PotentialType;
use App\PublicPageCache;
use App\SettingGroup;
use App\SettingType;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Mengisi data contoh yang realistis untuk halaman beranda dan dasbor admin.
 *
 * Semua nama, nomor telepon, dan alamat di bawah adalah data fiktif untuk
 * keperluan demonstrasi. Ganti dengan data resmi sebelum dipublikasikan.
 */
class HomepageDemoSeeder extends Seeder
{
    private User $author;

    private int $year;

    /** @var list<int> */
    private array $imageIds = [];

    private ?Media $documentMedia = null;

    public function run(): void
    {
        if (! config('desa.seed_demo', false)) {
            return;
        }

        $this->author = User::query()->where('role', UserRole::SuperAdmin->value)->first()
            ?? User::query()->firstOrFail();
        $this->year = (int) now()->year;

        $this->prepareImages();
        $this->seedSettings();
        $this->seedBanners();
        $this->seedPosts();
        $this->seedEvents();
        $this->seedGalleries();
        $this->seedDocuments();
        $this->seedServices();
        $this->seedPotentials();
        $this->seedBudget();
        $this->seedOfficials();
        $this->seedHamlets();
        $this->seedHighlights();
        $this->seedQuickLinks();
        $this->seedContactMessages();
        $this->seedVisits();

        PublicPageCache::flush();
    }

    /**
     * Gandakan media gambar yang sudah ada agar banner dan kartu memiliki
     * berkas gambar yang berbeda tanpa perlu mengunggah berkas baru.
     */
    private function prepareImages(): void
    {
        $sources = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->where('original_name', 'not like', 'demo-%')
            ->orderBy('id')
            ->get();

        if ($sources->isEmpty()) {
            return;
        }

        $this->imageIds = $sources->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $captions = [
            'Kegiatan warga Desa Pandanwangi',
            'Musyawarah desa di balai desa',
            'Kegiatan posyandu balita',
            'Panen raya kelompok tani',
            'Festival UMKM desa',
            'Kerja bakti lingkungan dusun',
            'Sosialisasi program desa',
            'Sedekah bumi Dusun Butuh',
        ];

        foreach ($captions as $index => $caption) {
            $originalName = 'demo-'.Str::slug($caption).'.'.$sources[0]->extension;
            $existing = Media::query()->where('original_name', $originalName)->first();

            if ($existing) {
                $this->imageIds[] = (int) $existing->getKey();

                continue;
            }

            $source = $sources[$index % $sources->count()];
            $copy = $this->duplicateMedia($source, $caption, $originalName);
            $this->imageIds[] = (int) $copy->getKey();
        }
    }

    private function duplicateMedia(Media $source, string $altText, string $originalName): Media
    {
        $copy = Media::query()->create([
            'original_name' => $originalName,
            'file_name' => 'pending',
            'path' => 'pending',
            'disk' => $source->disk,
            'mime_type' => $source->mime_type,
            'extension' => $source->extension,
            'size_bytes' => (int) $source->size_bytes,
            'width' => $source->width,
            'height' => $source->height,
            'alt_text' => $altText,
            'uploaded_by' => $this->author->getKey(),
        ]);

        $disk = Storage::disk($copy->disk);
        $disk->copy($source->path, $copy->path);

        $variants = [];
        foreach (['webp', 'medium', 'thumbnail'] as $variant) {
            $sourcePath = data_get($source->variants, $variant);
            if (! is_string($sourcePath) || $sourcePath === '') {
                continue;
            }

            $targetPath = 'media/variants/'.$copy->getKey().'-'.$variant.'.'.$source->extension;
            $disk->copy($sourcePath, $targetPath);
            $variants[$variant] = $targetPath;
        }

        $copy->forceFill(['variants' => $variants])->save();

        return $copy;
    }

    private function image(int $index): ?int
    {
        if ($this->imageIds === []) {
            return null;
        }

        return $this->imageIds[$index % count($this->imageIds)];
    }

    private function imageSetting(int $index): ?string
    {
        $id = $this->image($index);

        return $id === null ? null : (string) $id;
    }

    private function seedSettings(): void
    {
        $settings = [
            [SettingGroup::Identity, 'village_name', 'Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Identity, 'tagline', 'Bersama membangun desa yang maju, mandiri, dan sejahtera', SettingType::Text],
            [SettingGroup::Identity, 'logo_media_id', $this->imageSetting(0), SettingType::Image],
            [SettingGroup::Identity, 'favicon_media_id', $this->imageSetting(0), SettingType::Image],
            [SettingGroup::Contact, 'address', 'Jl. Raya Diwek No. 12, Dusun Pandanwangi, Kecamatan Diwek, Kabupaten Jombang, Jawa Timur 61471', SettingType::Text],
            [SettingGroup::Contact, 'whatsapp', '6281234567890', SettingType::Text],
            [SettingGroup::Contact, 'phone', '(0321) 861234', SettingType::Text],
            [SettingGroup::Contact, 'email', 'pemdes@pandanwangi.desa.id', SettingType::Text],
            [SettingGroup::Contact, 'map_lat', '-7.5862', SettingType::Text],
            [SettingGroup::Contact, 'map_lng', '112.2615', SettingType::Text],
            [SettingGroup::Contact, 'map_embed_url', 'https://www.google.com/maps?q=Desa+Pandanwangi+Diwek+Jombang&output=embed', SettingType::Text],
            [SettingGroup::Contact, 'service_hours', json_encode([
                'monday' => ['closed' => false, 'open' => '08:00', 'close' => '15:00'],
                'tuesday' => ['closed' => false, 'open' => '08:00', 'close' => '15:00'],
                'wednesday' => ['closed' => false, 'open' => '08:00', 'close' => '15:00'],
                'thursday' => ['closed' => false, 'open' => '08:00', 'close' => '15:00'],
                'friday' => ['closed' => false, 'open' => '08:00', 'close' => '11:00'],
                'saturday' => ['closed' => true, 'open' => null, 'close' => null],
                'sunday' => ['closed' => true, 'open' => null, 'close' => null],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), SettingType::Json],
            [SettingGroup::Social, 'facebook_url', 'https://www.facebook.com/pemdes.pandanwangi', SettingType::Text],
            [SettingGroup::Social, 'instagram_url', 'https://www.instagram.com/pemdes.pandanwangi', SettingType::Text],
            [SettingGroup::Social, 'youtube_url', 'https://www.youtube.com/@pemdespandanwangi', SettingType::Text],
            [SettingGroup::Social, 'tiktok_url', '', SettingType::Text],
            [SettingGroup::Seo, 'seo_title', 'Website Resmi Desa Pandanwangi, Diwek, Jombang', SettingType::Text],
            [SettingGroup::Seo, 'seo_description', 'Informasi resmi pemerintahan, layanan, kegiatan, dan potensi Desa Pandanwangi, Kecamatan Diwek, Kabupaten Jombang.', SettingType::Text],
            [SettingGroup::Seo, 'og_image_media_id', $this->imageSetting(1), SettingType::Image],
            [SettingGroup::Appearance, 'welcome_title', 'Selamat Datang di Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Appearance, 'welcome_text', 'Assalamualaikum warahmatullahi wabarakatuh. Selamat datang di website resmi Desa Pandanwangi. Melalui website ini kami menyajikan informasi pemerintahan, layanan administrasi, kegiatan masyarakat, serta potensi desa. Kami mengajak seluruh warga untuk bersama-sama membangun desa yang maju, mandiri, dan sejahtera.', SettingType::Text],
            [SettingGroup::Appearance, 'head_name', 'H. Ahmad Fauzi, S.Sos.', SettingType::Text],
            [SettingGroup::Appearance, 'head_photo_media_id', $this->imageSetting(2), SettingType::Image],
            [SettingGroup::Appearance, 'primary_color', '#1F7A45', SettingType::Text],
            [SettingGroup::Appearance, 'maintenance_mode', 'false', SettingType::Bool],
            [SettingGroup::Appearance, 'footer_text', 'Website Resmi Desa Pandanwangi, Kecamatan Diwek, Kabupaten Jombang', SettingType::Text],
            [SettingGroup::Appearance, 'whatsapp_float_enabled', 'true', SettingType::Bool],
            [SettingGroup::Appearance, 'whatsapp_default_message', 'Halo, saya ingin bertanya tentang layanan Desa Pandanwangi.', SettingType::Text],
        ];

        foreach ($settings as [$group, $key, $value, $type]) {
            SiteSetting::query()->updateOrCreate(
                ['group' => $group->value, 'key' => $key],
                ['value' => $value, 'type' => $type->value],
            );
        }
    }

    private function seedBanners(): void
    {
        if ($this->imageIds === []) {
            return;
        }

        $banners = [
            [
                'title' => 'Selamat Datang di Desa Pandanwangi',
                'subtitle' => 'Bersama membangun desa yang maju, mandiri, dan sejahtera.',
                'link_url' => '/profil',
                'button_text' => 'Mengenal Desa',
            ],
            [
                'title' => 'Layanan Administrasi Lebih Mudah',
                'subtitle' => 'Cek persyaratan dan alur layanan sebelum berkunjung ke kantor desa.',
                'link_url' => '/layanan',
                'button_text' => 'Lihat Layanan',
            ],
            [
                'title' => 'Transparansi Anggaran Desa',
                'subtitle' => 'Telusuri APBDes, realisasi anggaran, dan dokumen publik desa.',
                'link_url' => '/transparansi',
                'button_text' => 'Buka Transparansi',
            ],
        ];

        foreach ($banners as $index => $banner) {
            Banner::query()->updateOrCreate(
                ['title' => $banner['title']],
                [
                    'subtitle' => $banner['subtitle'],
                    'media_id' => $this->image($index),
                    'link_url' => $banner['link_url'],
                    'button_text' => $banner['button_text'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'start_at' => null,
                    'end_at' => null,
                ],
            );
        }
    }

    private function seedPosts(): void
    {
        $news = [
            [
                'title' => 'Pemdes Pandanwangi Gelar Musyawarah Perencanaan Pembangunan Desa',
                'category' => 'pembangunan',
                'excerpt' => 'Musrenbangdes membahas prioritas pembangunan infrastruktur, pendidikan, dan pemberdayaan ekonomi masyarakat untuk tahun mendatang.',
                'days_ago' => 2,
                'is_featured' => true,
                'views' => 248,
            ],
            [
                'title' => 'Posyandu Melati Gelar Pemeriksaan Kesehatan Balita dan Ibu Hamil',
                'category' => 'kesehatan',
                'excerpt' => 'Kegiatan rutin bulanan ini melayani penimbangan balita, imunisasi, serta penyuluhan gizi untuk ibu hamil dan menyusui.',
                'days_ago' => 5,
                'is_featured' => false,
                'views' => 164,
            ],
            [
                'title' => 'Kelompok Tani Sumber Rejeki Panen Raya Padi di Dusun Butuh',
                'category' => 'kegiatan',
                'excerpt' => 'Panen raya menjadi bukti semangat gotong royong petani dalam mengembangkan pertanian padi di Desa Pandanwangi.',
                'days_ago' => 8,
                'is_featured' => false,
                'views' => 132,
            ],
            [
                'title' => 'Pelatihan UMKM Digital untuk Pelaku Usaha Desa Pandanwangi',
                'category' => 'umum',
                'excerpt' => 'Pelaku UMKM dilatih memasarkan produk melalui media sosial dan marketplace agar mampu bersaing di pasar digital.',
                'days_ago' => 12,
                'is_featured' => false,
                'views' => 97,
            ],
            [
                'title' => 'Kerja Bakti Bersih Lingkungan Jelang Musim Hujan',
                'category' => 'kegiatan',
                'excerpt' => 'Warga bersama perangkat desa membersihkan saluran air dan fasilitas umum untuk mencegah genangan saat musim hujan.',
                'days_ago' => 15,
                'is_featured' => false,
                'views' => 86,
            ],
            [
                'title' => 'Pemdes Salurkan Bantuan Bibit untuk Kelompok Tani',
                'category' => 'pembangunan',
                'excerpt' => 'Bantuan bibit padi dan sayuran diharapkan meningkatkan produktivitas pertanian serta pendapatan keluarga petani.',
                'days_ago' => 20,
                'is_featured' => false,
                'views' => 73,
            ],
        ];

        foreach ($news as $index => $item) {
            Post::query()->updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                [
                    'type' => PostType::News->value,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => '<p>'.$item['excerpt'].'</p><p>Kegiatan ini merupakan bagian dari komitmen Pemerintah Desa Pandanwangi bersama seluruh elemen masyarakat untuk meningkatkan kualitas pelayanan dan kesejahteraan warga. Dokumentasi kegiatan dapat dilihat pada galeri desa.</p><p>Masyarakat diharapkan terus berpartisipasi aktif dalam setiap program pembangunan desa.</p>',
                    'category_id' => $this->categoryId('post', $item['category']),
                    'thumbnail_media_id' => $this->image($index),
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDays($item['days_ago'])->setTime(9, 0),
                    'is_featured' => $item['is_featured'],
                    'is_pinned' => false,
                    'expired_at' => null,
                    'views_count' => $item['views'],
                    'author_id' => $this->author->getKey(),
                ],
            );
        }

        $announcements = [
            [
                'title' => 'Pengumuman Libur Pelayanan Kantor Desa',
                'excerpt' => 'Pelayanan kantor desa diliburkan pada hari libur nasional. Pelayanan kembali dibuka pada hari kerja berikutnya.',
                'days_ago' => 1,
                'is_pinned' => true,
            ],
            [
                'title' => 'Pemberitahuan Pemutakhiran Data Penduduk Desa',
                'excerpt' => 'Warga dimohon memperbarui data kependudukan di kantor desa dengan membawa Kartu Keluarga dan KTP.',
                'days_ago' => 6,
                'is_pinned' => true,
            ],
        ];

        foreach ($announcements as $index => $item) {
            Post::query()->updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                [
                    'type' => PostType::Announcement->value,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => '<p>'.$item['excerpt'].'</p><p>Untuk informasi lebih lanjut, silakan menghubungi kantor Desa Pandanwangi pada jam pelayanan.</p>',
                    'category_id' => $this->categoryId('announcement', 'pengumuman'),
                    'thumbnail_media_id' => $this->image($index + 2),
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDays($item['days_ago'])->setTime(8, 30),
                    'is_featured' => false,
                    'is_pinned' => $item['is_pinned'],
                    'expired_at' => null,
                    'views_count' => 54 + $index * 7,
                    'author_id' => $this->author->getKey(),
                ],
            );
        }

        Post::query()->updateOrCreate(
            ['slug' => Str::slug('Sosialisasi Program Desa Digital')],
            [
                'type' => PostType::News->value,
                'title' => 'Sosialisasi Program Desa Digital',
                'excerpt' => 'Sosialisasi penggunaan layanan digital desa dijadwalkan berlangsung bulan depan.',
                'content' => '<p>Program desa digital akan memperkenalkan layanan administrasi berbasis daring kepada masyarakat.</p>',
                'category_id' => $this->categoryId('post', 'umum'),
                'thumbnail_media_id' => $this->image(5),
                'status' => ContentStatus::Scheduled->value,
                'published_at' => now()->addDays(3)->setTime(9, 0),
                'is_featured' => false,
                'is_pinned' => false,
                'expired_at' => null,
                'views_count' => 0,
                'author_id' => $this->author->getKey(),
            ],
        );

        Post::query()->updateOrCreate(
            ['slug' => Str::slug('Rencana Pembangunan Embung Desa')],
            [
                'type' => PostType::News->value,
                'title' => 'Rencana Pembangunan Embung Desa',
                'excerpt' => 'Draf rencana pembangunan embung untuk mendukung irigasi pertanian.',
                'content' => '<p>Draf ini masih dalam pembahasan internal perangkat desa.</p>',
                'category_id' => $this->categoryId('post', 'pembangunan'),
                'thumbnail_media_id' => $this->image(6),
                'status' => ContentStatus::Draft->value,
                'published_at' => null,
                'is_featured' => false,
                'is_pinned' => false,
                'expired_at' => null,
                'views_count' => 0,
                'author_id' => $this->author->getKey(),
            ],
        );
    }

    private function seedEvents(): void
    {
        $events = [
            ['title' => 'Musyawarah Desa Penyusunan RKPDes '.($this->year + 1), 'days' => 3, 'start' => '09:00', 'end' => '12:00', 'location' => 'Balai Desa Pandanwangi', 'organizer' => 'Pemerintah Desa Pandanwangi'],
            ['title' => 'Posyandu Balita dan Lansia', 'days' => 7, 'start' => '08:00', 'end' => '11:00', 'location' => 'Posyandu Melati, Dusun Gading', 'organizer' => 'Kader Posyandu Desa'],
            ['title' => 'Festival Kuliner dan UMKM Desa', 'days' => 14, 'start' => '08:00', 'end' => '15:00', 'location' => 'Lapangan Desa Pandanwangi', 'organizer' => 'Karang Taruna Desa'],
            ['title' => 'Sedekah Bumi Dusun Butuh', 'days' => 21, 'start' => '07:00', 'end' => '13:00', 'location' => 'Dusun Butuh', 'organizer' => 'Paguyuban Warga Dusun Butuh'],
            ['title' => 'Kerja Bakti Bersih Lingkungan', 'days' => 5, 'start' => '06:30', 'end' => '10:00', 'location' => 'Seluruh dusun Desa Pandanwangi', 'organizer' => 'Pemerintah Desa Pandanwangi'],
        ];

        foreach ($events as $index => $event) {
            Event::query()->updateOrCreate(
                ['slug' => Str::slug($event['title'])],
                [
                    'title' => $event['title'],
                    'description' => '<p>Agenda kegiatan masyarakat Desa Pandanwangi. Mari hadir dan berpartisipasi untuk kemajuan bersama.</p>',
                    'location_name' => $event['location'],
                    'start_at' => now()->addDays($event['days'])->setTimeFromTimeString($event['start']),
                    'end_at' => now()->addDays($event['days'])->setTimeFromTimeString($event['end']),
                    'is_all_day' => false,
                    'thumbnail_media_id' => $this->image($index + 1),
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDay(),
                    'organizer' => $event['organizer'],
                    'contact_person' => 'Kantor Desa Pandanwangi',
                    'views_count' => 20 + $index * 4,
                    'author_id' => $this->author->getKey(),
                ],
            );
        }
    }

    private function seedGalleries(): void
    {
        $galleries = [
            ['title' => 'Musyawarah Desa Penyusunan RKPDes', 'days_ago' => 2, 'items' => 5],
            ['title' => 'Festival Kuliner dan UMKM Pandanwangi', 'days_ago' => 30, 'items' => 4],
            ['title' => 'Kerja Bakti Bersih Lingkungan Dusun', 'days_ago' => 10, 'items' => 4],
        ];

        foreach ($galleries as $index => $data) {
            $gallery = Gallery::query()->updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                [
                    'title' => $data['title'],
                    'description' => 'Dokumentasi kegiatan '.$data['title'].' di Desa Pandanwangi.',
                    'category_id' => $this->categoryId('gallery', 'kegiatan-desa'),
                    'cover_media_id' => $this->image($index),
                    'event_date' => now()->subDays($data['days_ago'])->toDateString(),
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDays($data['days_ago'])->setTime(10, 0),
                    'views_count' => 40 + $index * 10,
                    'author_id' => $this->author->getKey(),
                ],
            );

            $this->seedGalleryItems($gallery, $data['items'], $index);
        }

        $existingGallery = Gallery::query()->where('slug', 'kegiatan-sedekah-dusun-butuh')->first();
        if ($existingGallery) {
            $this->seedGalleryItems($existingGallery, 4, 4);
        }
    }

    private function seedGalleryItems(Gallery $gallery, int $count, int $offset): void
    {
        if ($this->imageIds === []) {
            return;
        }

        if ($gallery->items()->count() >= $count) {
            return;
        }

        for ($position = 1; $position <= $count; $position++) {
            GalleryItem::query()->updateOrCreate(
                ['gallery_id' => $gallery->getKey(), 'sort_order' => $position],
                [
                    'type' => GalleryItemType::Photo->value,
                    'media_id' => $this->image($offset + $position),
                    'video_url' => null,
                    'caption' => $gallery->title.' — foto '.$position,
                ],
            );
        }
    }

    private function seedDocuments(): void
    {
        $documents = [
            ['title' => 'Peraturan Desa tentang APBDes '.$this->year, 'category' => 'apbdes', 'number' => 'PERDES/01/'.$this->year],
            ['title' => 'Laporan Realisasi APBDes Semester I '.$this->year, 'category' => 'laporan', 'number' => 'LAP/02/'.$this->year],
            ['title' => 'Peraturan Desa tentang RKPDes '.$this->year, 'category' => 'perdes', 'number' => 'PERDES/03/'.$this->year],
            ['title' => 'Laporan Keuangan Desa Tahun '.($this->year - 1), 'category' => 'laporan', 'number' => 'LAP/04/'.($this->year - 1)],
            ['title' => 'Peraturan Desa tentang Pungutan dan Retribusi Desa', 'category' => 'perdes', 'number' => 'PERDES/05/'.$this->year],
        ];

        foreach ($documents as $index => $document) {
            Document::query()->updateOrCreate(
                ['slug' => Str::slug($document['title'])],
                [
                    'title' => $document['title'],
                    'description' => 'Dokumen '.$document['title'].' untuk keperluan transparansi informasi publik Desa Pandanwangi.',
                    'category_id' => $this->categoryId('document', $document['category']),
                    'document_number' => $document['number'],
                    'year' => $document['category'] === 'laporan' && str_contains($document['title'], (string) ($this->year - 1)) ? $this->year - 1 : $this->year,
                    'file_media_id' => $this->documentMedia()->getKey(),
                    'is_public' => true,
                    'status' => ContentStatus::Published->value,
                    'download_count' => 12 + $index * 9,
                    'published_at' => now()->subDays(10 - $index)->setTime(9, 0),
                ],
            );
        }
    }

    private function documentMedia(): Media
    {
        if ($this->documentMedia instanceof Media) {
            return $this->documentMedia;
        }

        $existing = Media::query()
            ->where('original_name', 'dokumen-contoh-desa-pandanwangi.pdf')
            ->first();

        if ($existing) {
            return $this->documentMedia = $existing;
        }

        $pdf = "%PDF-1.4\n"
            ."1 0 obj<</Type /Catalog /Pages 2 0 R>>endobj\n"
            ."2 0 obj<</Type /Pages /Kids [3 0 R] /Count 1>>endobj\n"
            ."3 0 obj<</Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources <</Font <</F1 5 0 R>>>>>>endobj\n"
            ."4 0 obj<</Length 68>>stream\nBT /F1 16 Tf 60 780 Td (Dokumen contoh Desa Pandanwangi) Tj ET\nendstream\nendobj\n"
            ."5 0 obj<</Type /Font /Subtype /Type1 /BaseFont /Helvetica>>endobj\n"
            ."trailer<</Root 1 0 R>>\n%%EOF";

        $media = Media::query()->create([
            'original_name' => 'dokumen-contoh-desa-pandanwangi.pdf',
            'file_name' => 'pending',
            'path' => 'pending',
            'disk' => 'public',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => strlen($pdf),
            'alt_text' => 'Dokumen contoh Desa Pandanwangi',
            'uploaded_by' => $this->author->getKey(),
        ]);

        Storage::disk($media->disk)->put($media->path, $pdf);

        return $this->documentMedia = $media;
    }

    private function seedServices(): void
    {
        $services = [
            [
                'name' => 'Surat Keterangan Domisili',
                'category' => 'kependudukan',
                'icon' => 'home',
                'time' => '1 hari kerja',
                'cost' => 'Gratis',
                'summary' => 'Surat keterangan tempat tinggal untuk keperluan administrasi kependudukan.',
                'requirements' => ['Fotokopi KTP pemohon', 'Fotokopi Kartu Keluarga', 'Surat pengantar dari RT/RW', 'Mengisi formulir permohonan'],
                'steps' => ['Serahkan berkas persyaratan ke kantor desa', 'Petugas memverifikasi data kependudukan', 'Surat keterangan ditandatangani kepala desa', 'Surat dapat diambil di kantor desa'],
            ],
            [
                'name' => 'Surat Keterangan Tidak Mampu',
                'category' => 'kependudukan',
                'icon' => 'file-text',
                'time' => '1 hari kerja',
                'cost' => 'Gratis',
                'summary' => 'Keterangan tidak mampu untuk keperluan bantuan sosial, pendidikan, atau kesehatan.',
                'requirements' => ['Fotokopi KTP dan Kartu Keluarga', 'Surat pengantar RT/RW', 'Bukti pendukung kondisi ekonomi', 'Mengisi formulir permohonan'],
                'steps' => ['Ajukan permohonan dengan membawa berkas', 'Petugas melakukan verifikasi lapangan bila diperlukan', 'Surat keterangan diproses dan ditandatangani', 'Pemohon menerima surat keterangan'],
            ],
            [
                'name' => 'Surat Keterangan Usaha',
                'category' => 'perizinan',
                'icon' => 'store',
                'time' => '2 hari kerja',
                'cost' => 'Gratis',
                'summary' => 'Keterangan domisili usaha untuk pengajuan izin usaha mikro dan kecil.',
                'requirements' => ['Fotokopi KTP pemilik usaha', 'Fotokopi Kartu Keluarga', 'Surat pengantar RT/RW', 'Foto lokasi atau keterangan usaha'],
                'steps' => ['Pemohon menyerahkan berkas usaha', 'Petugas memeriksa kelengkapan dan lokasi usaha', 'Surat keterangan usaha diterbitkan', 'Pemohon mengambil surat di kantor desa'],
            ],
            [
                'name' => 'Surat Pengantar Nikah',
                'category' => 'surat-menyurat',
                'icon' => 'book-open',
                'time' => '2 hari kerja',
                'cost' => 'Gratis',
                'summary' => 'Surat pengantar untuk pengurusan administrasi pernikahan di KUA.',
                'requirements' => ['Fotokopi KTP calon pengantin', 'Fotokopi Kartu Keluarga', 'Fotokopi akta kelahiran', 'Surat pengantar RT/RW'],
                'steps' => ['Serahkan berkas ke kantor desa', 'Petugas memeriksa kelengkapan dokumen', 'Surat pengantar nikah ditandatangani', 'Berkas dibawa ke KUA setempat'],
            ],
            [
                'name' => 'Izin Keramaian',
                'category' => 'perizinan',
                'icon' => 'megaphone',
                'time' => '3 hari kerja',
                'cost' => 'Gratis',
                'summary' => 'Izin penyelenggaraan kegiatan atau keramaian di lingkungan desa.',
                'requirements' => ['Fotokopi KTP penanggung jawab', 'Surat permohonan kegiatan', 'Rundown atau gambaran acara', 'Surat pengantar RT/RW'],
                'steps' => ['Ajukan permohonan izin kegiatan', 'Petugas meninjau rencana kegiatan', 'Izin diterbitkan oleh kepala desa', 'Penyelenggara menerima surat izin'],
            ],
        ];

        foreach ($services as $index => $data) {
            $service = Service::query()->updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'short_description' => $data['summary'],
                    'description' => '<p>'.$data['summary'].' Proses pelayanan dilakukan pada hari kerja di Kantor Desa Pandanwangi.</p>',
                    'category_id' => $this->categoryId('service', $data['category']),
                    'icon' => $data['icon'],
                    'estimated_time' => $data['time'],
                    'cost_info' => $data['cost'],
                    'whatsapp_template' => 'Halo, saya ingin bertanya tentang layanan '.$data['name'].'.',
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDays(20)->setTime(8, 0),
                    'sort_order' => $index + 1,
                    'views_count' => 30 + $index * 11,
                ],
            );

            $service->requirements()->delete();
            foreach ($data['requirements'] as $order => $requirement) {
                $service->requirements()->create([
                    'requirement' => $requirement,
                    'is_required' => true,
                    'sort_order' => $order + 1,
                ]);
            }

            $service->steps()->delete();
            foreach ($data['steps'] as $order => $step) {
                $service->steps()->create([
                    'step_number' => $order + 1,
                    'title' => $step,
                    'description' => 'Langkah '.($order + 1).' pelayanan '.$data['name'].'.',
                ]);
            }
        }
    }

    private function seedPotentials(): void
    {
        $potentials = [
            [
                'name' => 'Keripik Tempe Sagu Pandanwangi',
                'type' => PotentialType::Umkm,
                'category' => 'kuliner',
                'owner' => 'Ibu Siti Aminah',
                'summary' => 'Keripik tempe sagu renyah dengan cita rasa gurih, diproduksi oleh UMKM warga Dusun Gading.',
                'price_min' => 10000,
                'price_max' => 25000,
            ],
            [
                'name' => 'Batik Tulis Motif Pandan',
                'type' => PotentialType::Product,
                'category' => 'kerajinan',
                'owner' => 'Kelompok Perajin Batik Pandanwangi',
                'summary' => 'Batik tulis dengan motif daun pandan khas Desa Pandanwangi, dikerjakan secara tradisional.',
                'price_min' => 150000,
                'price_max' => 450000,
            ],
            [
                'name' => 'Agrowisata Kebun Jeruk Pandanwangi',
                'type' => PotentialType::Tourism,
                'category' => 'wisata-alam',
                'owner' => 'Kelompok Tani Sumber Rejeki',
                'summary' => 'Kebun jeruk yang terbuka untuk kunjungan edukasi dan petik buah bersama keluarga.',
                'price_min' => 5000,
                'price_max' => 20000,
            ],
            [
                'name' => 'Beras Organik Kelompok Tani Sumber Rejeki',
                'type' => PotentialType::Product,
                'category' => 'pertanian',
                'owner' => 'Kelompok Tani Sumber Rejeki',
                'summary' => 'Beras organik hasil pertanian warga Dusun Butuh dengan proses tanam ramah lingkungan.',
                'price_min' => 15000,
                'price_max' => 70000,
            ],
            [
                'name' => 'Katering Masakan Rumahan Bu Sri',
                'type' => PotentialType::Umkm,
                'category' => 'kuliner',
                'owner' => 'Ibu Sri Wahyuni',
                'summary' => 'Katering masakan rumahan untuk acara keluarga, hajatan, dan kegiatan kantor.',
                'price_min' => 15000,
                'price_max' => 35000,
            ],
        ];

        foreach ($potentials as $index => $data) {
            Potential::query()->updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'type' => $data['type']->value,
                    'name' => $data['name'],
                    'description' => '<p>'.$data['summary'].'</p><p>Produk dan usaha ini dikelola oleh warga Desa Pandanwangi. Hubungi pelaku usaha untuk informasi harga dan ketersediaan.</p>',
                    'category_id' => $this->categoryId('potential', $data['category']),
                    'price_min' => $data['price_min'],
                    'price_max' => $data['price_max'],
                    'price_note' => 'Harga dapat berubah sewaktu-waktu.',
                    'address' => 'Desa Pandanwangi, Kecamatan Diwek, Kabupaten Jombang',
                    'owner_name' => $data['owner'],
                    'whatsapp' => '628123456789'.($index % 10),
                    'cover_media_id' => $this->image($index + 2),
                    'status' => ContentStatus::Published->value,
                    'published_at' => now()->subDays(18 - $index)->setTime(9, 0),
                    'is_featured' => $index < 3,
                    'views_count' => 45 + $index * 13,
                ],
            );
        }
    }

    private function seedBudget(): void
    {
        $budgetYear = BudgetYear::query()->updateOrCreate(
            ['year' => $this->year],
            [
                'title' => 'APBDes '.$this->year,
                'status' => BudgetYearStatus::Published->value,
                'notes' => 'Data APBDes contoh untuk keperluan demonstrasi website.',
                'published_at' => now()->startOfYear(),
            ],
        );

        $budgetYear->items()->delete();

        $items = [
            ['income', '4', 'Pendapatan Desa', 1850000000, 1250000000, 1, null],
            ['income', '4.1', 'Pendapatan Asli Desa', 150000000, 95000000, 1, '4'],
            ['income', '4.2', 'Dana Desa', 900000000, 675000000, 2, '4'],
            ['income', '4.3', 'Alokasi Dana Desa', 450000000, 300000000, 3, '4'],
            ['income', '4.4', 'Bagi Hasil Pajak dan Retribusi', 350000000, 180000000, 4, '4'],
            ['expense', '5', 'Belanja Desa', 1750000000, 1050000000, 2, null],
            ['expense', '5.1', 'Penyelenggaraan Pemerintahan Desa', 420000000, 260000000, 1, '5'],
            ['expense', '5.2', 'Pelaksanaan Pembangunan Desa', 760000000, 430000000, 2, '5'],
            ['expense', '5.3', 'Pembinaan Kemasyarakatan', 210000000, 120000000, 3, '5'],
            ['expense', '5.4', 'Pemberdayaan Masyarakat', 240000000, 145000000, 4, '5'],
            ['expense', '5.5', 'Penanggulangan Bencana dan Darurat', 120000000, 95000000, 5, '5'],
            ['financing', '6', 'Pembiayaan Desa', 100000000, 70000000, 3, null],
            ['financing', '6.1', 'Penerimaan Pembiayaan', 100000000, 70000000, 1, '6'],
        ];

        $ids = [];
        foreach ($items as [$type, $code, $name, $budget, $realization, $order, $parentCode]) {
            $item = BudgetItem::query()->create([
                'budget_year_id' => $budgetYear->getKey(),
                'type' => $type,
                'parent_id' => $parentCode === null ? null : ($ids[$parentCode] ?? null),
                'code' => $code,
                'name' => $name,
                'budget_amount' => $budget,
                'realization_amount' => $realization,
                'sort_order' => $order,
            ]);

            $ids[$code] = $item->getKey();
        }
    }

    private function seedOfficials(): void
    {
        $officials = [
            ['name' => 'H. Ahmad Fauzi, S.Sos.', 'position' => 'Kepala Desa', 'period_start' => '2019-01-01'],
            ['name' => 'Muhammad Rizal, S.E.', 'position' => 'Sekretaris Desa', 'period_start' => '2021-01-01'],
            ['name' => 'Nur Hidayah, S.Pd.', 'position' => 'Kaur Pemerintahan', 'period_start' => '2021-01-01'],
            ['name' => 'Slamet Riyadi', 'position' => 'Kaur Keuangan', 'period_start' => '2021-01-01'],
            ['name' => 'Dwi Astuti', 'position' => 'Kasi Kesejahteraan', 'period_start' => '2022-01-01'],
            ['name' => 'Agus Setiawan', 'position' => 'Kasi Pelayanan', 'period_start' => '2022-01-01'],
            ['name' => 'Sutrisno', 'position' => 'Kepala Dusun Pandanwangi', 'period_start' => '2021-01-01'],
            ['name' => 'Bambang Waluyo', 'position' => 'Kepala Dusun Butuh', 'period_start' => '2021-01-01'],
        ];

        foreach ($officials as $index => $official) {
            VillageOfficial::query()->updateOrCreate(
                ['name' => $official['name'], 'position' => $official['position']],
                [
                    'photo_media_id' => $this->image($index),
                    'parent_id' => null,
                    'sort_order' => $index + 1,
                    'period_start' => $official['period_start'],
                    'period_end' => null,
                    'is_active' => true,
                    'whatsapp' => '62812345678'.($index % 10),
                ],
            );
        }
    }

    private function seedHamlets(): void
    {
        Hamlet::query()->where('name', 'like', '[CONTOH]%')->delete();

        $hamlets = [
            ['name' => 'Dusun Pandanwangi', 'head' => 'Sutrisno', 'rt' => 6, 'rw' => 2],
            ['name' => 'Dusun Gading', 'head' => 'Sumarno', 'rt' => 5, 'rw' => 2],
            ['name' => 'Dusun Jatisari', 'head' => 'Suparman', 'rt' => 4, 'rw' => 1],
            ['name' => 'Dusun Beyan', 'head' => 'Sugeng Riyadi', 'rt' => 4, 'rw' => 1],
            ['name' => 'Dusun Bencal', 'head' => 'Moch. Yasin', 'rt' => 5, 'rw' => 2],
            ['name' => 'Dusun Butuh', 'head' => 'Bambang Waluyo', 'rt' => 6, 'rw' => 2],
        ];

        foreach ($hamlets as $index => $hamlet) {
            Hamlet::query()->updateOrCreate(
                ['slug' => Str::slug($hamlet['name'])],
                [
                    'name' => $hamlet['name'],
                    'head_name' => $hamlet['head'],
                    'rt_count' => $hamlet['rt'],
                    'rw_count' => $hamlet['rw'],
                    'description' => $hamlet['name'].' merupakan salah satu dusun di Desa Pandanwangi, Kecamatan Diwek, Kabupaten Jombang.',
                    'cover_media_id' => $this->image($index + 3),
                ],
            );
        }
    }

    private function seedHighlights(): void
    {
        HighlightStat::query()->where('label', 'like', '[CONTOH]%')->delete();

        $highlights = [
            ['label' => 'Penduduk', 'value' => '2.540', 'unit' => 'jiwa', 'icon' => 'users'],
            ['label' => 'Kepala Keluarga', 'value' => '864', 'unit' => 'KK', 'icon' => 'home'],
            ['label' => 'Luas Wilayah', 'value' => '123,45', 'unit' => 'ha', 'icon' => 'map'],
            ['label' => 'UMKM Aktif', 'value' => '24', 'unit' => 'unit', 'icon' => 'store'],
        ];

        foreach ($highlights as $index => $highlight) {
            HighlightStat::query()->updateOrCreate(
                ['label' => $highlight['label']],
                [
                    'value' => $highlight['value'],
                    'unit' => $highlight['unit'],
                    'icon' => $highlight['icon'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedQuickLinks(): void
    {
        $links = [
            ['Berita Desa', 'book-open', '/berita'],
            ['Layanan Administrasi', 'building', '/layanan'],
            ['Agenda Kegiatan', 'calendar', '/agenda'],
            ['Transparansi Anggaran', 'landmark', '/transparansi/apbdes'],
        ];

        QuickLink::query()->whereNotIn('label', array_column($links, 0))->update(['is_active' => false]);

        foreach ($links as $order => [$label, $icon, $url]) {
            QuickLink::query()->updateOrCreate(
                ['label' => $label],
                ['icon' => $icon, 'url' => $url, 'sort_order' => $order + 1, 'is_active' => true],
            );
        }
    }

    private function seedContactMessages(): void
    {
        $messages = [
            ['name' => 'Rina Wulandari', 'contact' => '081234567891', 'message' => 'Selamat pagi, saya ingin menanyakan persyaratan pembuatan surat keterangan usaha. Terima kasih.', 'is_read' => false, 'days_ago' => 0],
            ['name' => 'Bagus Prakoso', 'contact' => 'bagus@example.com', 'message' => 'Apakah pelayanan surat keterangan domisili bisa dilakukan pada hari Sabtu?', 'is_read' => false, 'days_ago' => 1],
            ['name' => 'Siti Mariyam', 'contact' => '081234567892', 'message' => 'Mohon informasi jadwal posyandu bulan ini untuk balita.', 'is_read' => true, 'days_ago' => 2],
            ['name' => 'Hadi Santoso', 'contact' => 'hadi@example.com', 'message' => 'Saya ingin menanyakan lokasi kantor desa dan jam pelayanan.', 'is_read' => true, 'days_ago' => 4],
        ];

        foreach ($messages as $message) {
            ContactMessage::query()->updateOrCreate(
                ['contact' => $message['contact'], 'message' => $message['message']],
                [
                    'name' => $message['name'],
                    'is_read' => $message['is_read'],
                    'read_at' => $message['is_read'] ? now()->subDays($message['days_ago'])->addHour() : null,
                    'read_by' => $message['is_read'] ? $this->author->getKey() : null,
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Seeder Demo',
                    'created_at' => now()->subDays($message['days_ago']),
                    'updated_at' => now()->subDays($message['days_ago']),
                ],
            );
        }
    }

    private function seedVisits(): void
    {
        for ($day = 29; $day >= 0; $day--) {
            $date = now()->subDays($day);
            $visits = 45 + (int) (sin($day / 3) * 18) + (29 - $day) * 2;

            DailyVisit::query()->updateOrCreate(
                ['date' => $date->toDateString()],
                [
                    'visits_count' => max($visits, 10),
                    'unique_visitors_count' => max((int) ($visits * 0.72), 8),
                ],
            );
        }

        $paths = [
            '/' => null,
            '/berita' => 'news',
            '/profil' => 'page',
            '/layanan' => 'service',
            '/galeri' => 'gallery',
            '/potensi' => 'potential',
            '/transparansi/apbdes' => 'budget',
            '/statistik' => 'statistic',
        ];

        for ($day = 29; $day >= 0; $day--) {
            $date = now()->subDays($day)->toDateString();
            $index = 0;
            foreach ($paths as $path => $contentType) {
                PageVisit::query()->updateOrCreate(
                    ['date' => $date, 'path' => $path],
                    [
                        'content_type' => $contentType,
                        'content_id' => null,
                        'visits_count' => max(5, (int) (30 - $day) + $index * 3 + ($day % 5)),
                    ],
                );
                $index++;
            }
        }
    }

    private function categoryId(string $type, string $slug): ?int
    {
        return Category::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->value('id');
    }
}
