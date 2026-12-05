<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\PublicSiteData;
use Database\Seeders\SiteSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_default_navigation_collapses_secondary_links_into_dropdowns(): void
    {
        $this->seed(SiteSettingsSeeder::class);

        $menus = app(PublicSiteData::class)->layoutData()['header_menu'];

        $this->assertSame(
            ['Beranda', 'Profil Desa', 'Informasi', 'Transparansi', 'Layanan', 'Kontak'],
            $menus->pluck('label')->all(),
        );
        $this->assertSame(
            ['Berita', 'Pengumuman', 'Agenda', 'Galeri'],
            $menus->firstWhere('label', 'Informasi')->children->pluck('label')->all(),
        );
        $this->assertSame(
            ['Ikhtisar Transparansi', 'APBDes', 'Dokumen Publik', 'Statistik'],
            $menus->firstWhere('label', 'Transparansi')->children->pluck('label')->all(),
        );
        $this->assertSame(
            ['Informasi Layanan', 'Potensi Desa'],
            $menus->firstWhere('label', 'Layanan')->children->pluck('label')->all(),
        );
    }

    public function test_seeding_navigation_moves_legacy_top_level_items_into_dropdowns(): void
    {
        $berita = MenuItem::query()->create([
            'label' => 'Berita',
            'url' => '/berita',
            'location' => 'header',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->seed(SiteSettingsSeeder::class);

        $berita = $berita->fresh();

        $this->assertNotNull($berita->parent_id);
        $this->assertSame('Informasi', $berita->parent->label);
        $this->assertSame(1, MenuItem::query()->where('location', 'header')->where('label', 'Berita')->count());
    }

    public function test_seeding_navigation_twice_keeps_a_single_menu_tree(): void
    {
        $this->seed(SiteSettingsSeeder::class);
        $before = MenuItem::query()->where('location', 'header')->count();

        app(SiteSettingsSeeder::class)->seedNavigation();

        $this->assertSame($before, MenuItem::query()->where('location', 'header')->count());
    }

    public function test_dropdown_parent_is_marked_current_on_child_page(): void
    {
        $this->seed(SiteSettingsSeeder::class);

        $response = $this->get('/berita');

        $response->assertOk()
            ->assertSee('aria-current="true"', false)
            ->assertSee('aria-current="page"', false);
    }
}
