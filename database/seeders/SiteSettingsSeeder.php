<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\QuickLink;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Database\Seeder;

class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [SettingGroup::Identity, 'village_name', 'Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Identity, 'tagline', 'Informasi resmi dan potensi Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Identity, 'logo_media_id', null, SettingType::Image],
            [SettingGroup::Identity, 'favicon_media_id', null, SettingType::Image],
            [SettingGroup::Contact, 'address', '', SettingType::Text],
            [SettingGroup::Contact, 'whatsapp', '', SettingType::Text],
            [SettingGroup::Contact, 'phone', '', SettingType::Text],
            [SettingGroup::Contact, 'email', '', SettingType::Text],
            [SettingGroup::Contact, 'service_hours', '{}', SettingType::Json],
            [SettingGroup::Contact, 'map_lat', '', SettingType::Text],
            [SettingGroup::Contact, 'map_lng', '', SettingType::Text],
            [SettingGroup::Contact, 'map_embed_url', '', SettingType::Text],
            [SettingGroup::Social, 'facebook_url', '', SettingType::Text],
            [SettingGroup::Social, 'instagram_url', '', SettingType::Text],
            [SettingGroup::Social, 'youtube_url', '', SettingType::Text],
            [SettingGroup::Social, 'tiktok_url', '', SettingType::Text],
            [SettingGroup::Seo, 'seo_title', 'Website Resmi Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Seo, 'seo_description', 'Informasi resmi Desa Pandanwangi.', SettingType::Text],
            [SettingGroup::Seo, 'og_image_media_id', null, SettingType::Image],
            [SettingGroup::Appearance, 'welcome_title', 'Selamat Datang di Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Appearance, 'welcome_text', '', SettingType::Text],
            [SettingGroup::Appearance, 'head_name', '', SettingType::Text],
            [SettingGroup::Appearance, 'head_photo_media_id', null, SettingType::Image],
            [SettingGroup::Appearance, 'primary_color', null, SettingType::Text],
            [SettingGroup::Appearance, 'maintenance_mode', 'false', SettingType::Bool],
            [SettingGroup::Appearance, 'footer_text', 'Website Resmi Desa Pandanwangi', SettingType::Text],
            [SettingGroup::Appearance, 'whatsapp_float_enabled', 'true', SettingType::Bool],
            [SettingGroup::Appearance, 'whatsapp_default_message', 'Halo, saya ingin bertanya tentang informasi Desa Pandanwangi.', SettingType::Text],
        ];

        foreach ($settings as [$group, $key, $value, $type]) {
            SiteSetting::query()->updateOrCreate(
                ['group' => $group->value, 'key' => $key],
                ['value' => $value, 'type' => $type->value],
            );
        }

        VillageProfile::query()->firstOrCreate(['singleton_key' => 'main']);

        $this->seedMenus();
        $this->seedQuickLinks();
    }

    public function seedNavigation(): void
    {
        $this->seedMenus();
    }

    private function seedMenus(): void
    {
        $header = [
            ['Beranda', '/', []],
            ['Profil Desa', '/profil', [
                ['Ringkasan Profil', '/profil'],
                ['Sejarah', '/profil/sejarah'],
                ['Visi dan Misi', '/profil/visi-misi'],
                ['Geografis', '/profil/geografis'],
                ['Demografi', '/profil/demografi'],
                ['Pemerintahan', '/profil/pemerintahan'],
                ['Dusun', '/profil/dusun'],
            ]],
            ['Informasi', '/berita', [
                ['Berita', '/berita'],
                ['Pengumuman', '/pengumuman'],
                ['Agenda', '/agenda'],
                ['Galeri', '/galeri'],
            ]],
            ['Transparansi', '/transparansi', [
                ['Ikhtisar Transparansi', '/transparansi'],
                ['APBDes', '/transparansi/apbdes'],
                ['Dokumen Publik', '/transparansi/dokumen'],
                ['Statistik', '/statistik'],
            ]],
            ['Layanan', '/layanan', [
                ['Informasi Layanan', '/layanan'],
                ['Potensi Desa', '/potensi'],
            ]],
            ['Kontak', '/kontak', []],
        ];

        foreach ($header as $order => [$label, $url, $children]) {
            $parent = MenuItem::query()->updateOrCreate(
                ['location' => 'header', 'parent_id' => null, 'label' => $label],
                ['url' => $url, 'route_name' => null, 'target' => '_self', 'sort_order' => $order + 1, 'is_active' => true],
            );

            foreach ($children as $childOrder => [$childLabel, $childUrl]) {
                // Pindahkan menu utama lama dengan tujuan yang sama ke dalam dropdown
                // agar struktur baru tidak menghasilkan menu ganda.
                $legacyIds = MenuItem::query()
                    ->where('location', 'header')
                    ->whereNull('parent_id')
                    ->where('label', $childLabel)
                    ->where('url', $childUrl)
                    ->whereKeyNot($parent->getKey())
                    ->doesntHave('children')
                    ->pluck('id');

                if ($legacyIds->isNotEmpty()) {
                    MenuItem::query()->whereKey($legacyIds)->update([
                        'parent_id' => $parent->getKey(),
                        'sort_order' => $childOrder + 1,
                        'is_active' => true,
                    ]);
                }

                MenuItem::query()->updateOrCreate(
                    ['location' => 'header', 'parent_id' => $parent->id, 'label' => $childLabel],
                    ['url' => $childUrl, 'route_name' => null, 'target' => '_self', 'sort_order' => $childOrder + 1, 'is_active' => true],
                );
            }
        }

        foreach ([['Kebijakan Privasi', '/kebijakan-privasi'], ['Peta Situs', '/peta-situs'], ['Kontak', '/kontak']] as $order => [$label, $url]) {
            MenuItem::query()->updateOrCreate(
                ['location' => 'footer', 'parent_id' => null, 'label' => $label],
                ['url' => $url, 'route_name' => null, 'target' => '_self', 'sort_order' => $order + 1, 'is_active' => true],
            );
        }
    }

    private function seedQuickLinks(): void
    {
        foreach ([
            ['APBDes', 'landmark', '/transparansi/apbdes'],
            ['Dokumen Publik', 'file-text', '/transparansi/dokumen'],
            ['Statistik Desa', 'chart', '/statistik'],
            ['Potensi Desa', 'leaf', '/potensi'],
        ] as $order => [$label, $icon, $url]) {
            QuickLink::query()->updateOrCreate(
                ['label' => $label],
                ['icon' => $icon, 'url' => $url, 'sort_order' => $order + 1, 'is_active' => true],
            );
        }
    }
}
