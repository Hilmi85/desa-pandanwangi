<?php

namespace Database\Seeders;

use App\CategoryType;
use App\ContentStatus;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use App\Models\Tag;
use App\Models\User;
use App\PostType;
use App\PotentialType;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleContentSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('desa.seed_demo', false)) {
            return;
        }

        $author = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $draft = ContentStatus::Draft->value;
        $postCategory = $this->category(CategoryType::Post->value, 'umum');
        $tag = Tag::query()->firstOrCreate(
            ['slug' => 'contoh'],
            ['name' => 'Contoh'],
        );

        $posts = [
            '[CONTOH] Kegiatan Kerja Bakti Lingkungan',
            '[CONTOH] Informasi Pembangunan Desa',
            '[CONTOH] Kegiatan Posyandu Bulanan',
        ];

        foreach ($posts as $title) {
            $post = Post::query()->firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'type' => PostType::News->value,
                    'title' => $title,
                    'excerpt' => 'Konten contoh untuk pengembangan website; bukan informasi resmi.',
                    'content' => 'Konten dummy. Ganti dengan informasi yang sudah diverifikasi sebelum diterbitkan.',
                    'category_id' => $postCategory->id,
                    'status' => $draft,
                    'is_featured' => false,
                    'is_pinned' => false,
                    'views_count' => 0,
                    'author_id' => $author->id,
                ],
            );

            $post->tags()->syncWithoutDetaching([$tag->id]);
        }

        $eventTitles = [
            '[CONTOH] Pertemuan Warga',
            '[CONTOH] Kegiatan Bersih Desa',
        ];

        foreach ($eventTitles as $index => $title) {
            $eventDate = now()->addDays(7 + $index * 7);

            Event::query()->firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'description' => 'Agenda dummy untuk pengembangan; konfirmasi jadwal sebelum diterbitkan.',
                    'location_name' => 'Lokasi akan dikonfirmasi',
                    'start_at' => $eventDate->copy()->setTime(9, 0),
                    'end_at' => $eventDate->copy()->setTime(11, 0),
                    'is_all_day' => false,
                    'status' => $draft,
                    'organizer' => 'Pemerintah Desa Pandanwangi',
                    'views_count' => 0,
                    'author_id' => $author->id,
                ],
            );
        }

        $galleryCategory = $this->category(CategoryType::Gallery->value, 'kegiatan-desa');
        Gallery::query()->firstOrCreate(
            ['slug' => 'album-contoh-kegiatan-desa'],
            [
                'title' => '[CONTOH] Album Kegiatan Desa',
                'description' => 'Album contoh untuk pengembangan; bukan dokumentasi kegiatan resmi.',
                'category_id' => $galleryCategory->id,
                'event_date' => now()->toDateString(),
                'status' => $draft,
                'views_count' => 0,
                'author_id' => $author->id,
            ],
        );

        $serviceExamples = [
            ['name' => '[CONTOH] Surat Keterangan Domisili', 'category' => 'surat-menyurat'],
            ['name' => '[CONTOH] Surat Keterangan Tidak Mampu', 'category' => 'kependudukan'],
            ['name' => '[CONTOH] Surat Keterangan Usaha', 'category' => 'perizinan'],
        ];

        foreach ($serviceExamples as $serviceExample) {
            $service = Service::query()->firstOrCreate(
                ['slug' => Str::slug($serviceExample['name'])],
                [
                    'name' => $serviceExample['name'],
                    'short_description' => 'Informasi contoh; persyaratan dan biaya harus diverifikasi oleh perangkat desa.',
                    'description' => 'Konten dummy. Warga diarahkan ke kontak kantor desa untuk informasi resmi.',
                    'category_id' => $this->category(CategoryType::Service->value, $serviceExample['category'])->id,
                    'estimated_time' => 'Belum ditentukan',
                    'cost_info' => 'Belum dikonfirmasi',
                    'whatsapp_template' => 'Halo, saya ingin bertanya tentang layanan {service_name}.',
                    'status' => $draft,
                    'sort_order' => 0,
                    'views_count' => 0,
                ],
            );

            $service->requirements()->firstOrCreate(
                ['requirement' => 'Persyaratan resmi akan diisi setelah diverifikasi.'],
                ['is_required' => true, 'sort_order' => 1],
            );
            $service->steps()->firstOrCreate(
                ['step_number' => 1],
                ['title' => 'Prosedur akan dilengkapi', 'description' => 'Lengkapi berdasarkan prosedur resmi kantor desa.'],
            );
        }

        $potentialExamples = [
            ['name' => '[CONTOH] UMKM Kuliner Desa', 'type' => PotentialType::Umkm, 'category' => 'kuliner'],
            ['name' => '[CONTOH] Wisata Desa', 'type' => PotentialType::Tourism, 'category' => 'wisata-alam'],
            ['name' => '[CONTOH] Produk Pertanian', 'type' => PotentialType::Product, 'category' => 'pertanian'],
        ];

        foreach ($potentialExamples as $potentialExample) {
            Potential::query()->firstOrCreate(
                ['slug' => Str::slug($potentialExample['name'])],
                [
                    'type' => $potentialExample['type']->value,
                    'name' => $potentialExample['name'],
                    'description' => 'Data dummy untuk pengembangan; informasi pelaku dan lokasi perlu diverifikasi.',
                    'category_id' => $this->category(CategoryType::Potential->value, $potentialExample['category'])->id,
                    'price_note' => 'Belum dikonfirmasi',
                    'status' => $draft,
                    'published_at' => null,
                    'is_featured' => false,
                    'views_count' => 0,
                ],
            );
        }

        $year = now()->year;

        BudgetYear::query()->firstOrCreate(
            ['year' => $year],
            [
                'title' => "APBDes {$year}",
                'status' => $draft,
                'notes' => 'Data tahun anggaran contoh; belum berisi angka resmi.',
            ],
        );
    }

    private function category(string $type, string $slug): Category
    {
        return Category::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
