<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicHomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_multiple_banners_render_a_single_h1_and_unique_hero_id(): void
    {
        foreach ([1 => 'Banner pertama', 2 => 'Banner kedua'] as $index => $title) {
            $media = Media::query()->create([
                'original_name' => "banner-{$index}.jpg",
                'file_name' => "banner-{$index}.jpg",
                'path' => "media/banner-{$index}.jpg",
                'mime_type' => 'image/jpeg',
                'extension' => 'jpg',
                'size_bytes' => 1000,
                'width' => 1600,
                'height' => 900,
                'alt_text' => $title,
            ]);
            Banner::query()->create([
                'title' => $title,
                'media_id' => $media->id,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(1, substr_count($html, 'id="hero-title"'));
        $this->assertStringContainsString('Banner pertama', $html);
        $this->assertStringContainsString('Banner kedua', $html);
    }
}
