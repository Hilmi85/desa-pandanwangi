<?php

namespace Tests\Feature;

use App\Models\BudgetYear;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_scheduled_archived_and_deleted_content_cannot_be_opened_or_searched(): void
    {
        $post = Post::query()->create([
            'type' => 'news', 'title' => 'Rahasia publikasi tertunda', 'slug' => 'rahasia-publikasi-tertunda',
            'content' => 'Konten internal.', 'status' => 'draft',
        ]);
        Post::query()->create([
            'type' => 'announcement', 'title' => 'Rahasia pengumuman', 'slug' => 'rahasia-pengumuman',
            'content' => 'Konten internal.', 'status' => 'scheduled', 'published_at' => now()->addDay(),
        ]);
        Post::query()->create([
            'type' => 'news', 'title' => 'Rahasia arsip', 'slug' => 'rahasia-arsip',
            'content' => 'Konten internal.', 'status' => 'archived',
        ]);
        $post->delete();

        Event::query()->create([
            'title' => 'Agenda internal', 'slug' => 'agenda-internal', 'description' => 'Konten internal.',
            'start_at' => now()->addDay(), 'status' => 'draft',
        ]);
        Gallery::query()->create([
            'title' => 'Album internal', 'slug' => 'album-internal', 'description' => 'Konten internal.', 'status' => 'draft',
        ]);
        Page::query()->create([
            'title' => 'Halaman internal', 'slug' => 'halaman-internal', 'content' => 'Konten internal.', 'status' => 'draft',
        ]);
        $media = Media::query()->create([
            'original_name' => 'dokumen-internal.pdf', 'extension' => 'pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 100,
        ]);
        Document::query()->create([
            'title' => 'Dokumen internal', 'slug' => 'dokumen-internal', 'year' => 2026, 'file_media_id' => $media->id,
            'is_public' => true, 'status' => 'draft',
        ]);
        Service::query()->create([
            'name' => 'Layanan internal', 'slug' => 'layanan-internal', 'short_description' => 'Layanan internal.',
            'description' => 'Konten internal.', 'status' => 'draft',
        ]);
        Potential::query()->create([
            'name' => 'Potensi internal', 'slug' => 'potensi-internal', 'type' => 'umkm',
            'description' => 'Konten internal.', 'status' => 'draft',
        ]);
        BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes internal', 'status' => 'draft']);

        foreach ([
            '/berita/rahasia-publikasi-tertunda',
            '/pengumuman/rahasia-pengumuman',
            '/agenda/agenda-internal',
            '/galeri/album-internal',
            '/halaman/halaman-internal',
            '/transparansi/dokumen/dokumen-internal',
            '/transparansi/dokumen/dokumen-internal/unduh',
            '/transparansi/dokumen/dokumen-internal/lihat',
            '/layanan/layanan-internal',
            '/potensi/potensi-internal',
            '/transparansi/apbdes/2026',
        ] as $uri) {
            $this->get($uri)->assertNotFound();
        }

        $this->get('/cari?q=internal')->assertOk()->assertDontSee('Rahasia publikasi tertunda');
        $this->getJson('/cari/saran?q=internal')->assertOk()->assertJsonCount(0);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('rahasia-publikasi-tertunda');
    }

    public function test_announcements_can_be_filtered_by_tag(): void
    {
        $tag = Tag::query()->create(['name' => 'Bantuan Sosial', 'slug' => 'bantuan-sosial']);
        $matching = Post::query()->create([
            'type' => 'announcement', 'title' => 'Penerima bantuan sosial', 'slug' => 'penerima-bantuan-sosial',
            'content' => 'Daftar penerima bantuan sosial.', 'status' => 'published', 'published_at' => now()->subHour(),
        ]);
        $matching->tags()->attach($tag);
        Post::query()->create([
            'type' => 'announcement', 'title' => 'Kerja bakti desa', 'slug' => 'kerja-bakti-desa',
            'content' => 'Kegiatan kerja bakti desa.', 'status' => 'published', 'published_at' => now()->subHour(),
        ]);

        $this->get('/pengumuman?tag=bantuan-sosial')
            ->assertOk()
            ->assertSee('Penerima bantuan sosial')
            ->assertDontSee('Kerja bakti desa');
    }
}
