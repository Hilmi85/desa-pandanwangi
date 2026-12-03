<?php

namespace App;

use App\Models\Media;
use App\Models\MenuItem;
use App\Models\QuickLink;
use App\Models\SiteSetting;

class PublicSiteData
{
    /**
     * @return array<string, mixed>
     */
    public function layoutData(): array
    {
        return PublicPageCache::remember('layout-data', 600, static function (): array {
            $settings = [];

            foreach (SiteSetting::query()->get() as $setting) {
                $type = $setting->type instanceof SettingType ? $setting->type : SettingType::from((string) $setting->type);
                $value = $setting->value;

                if ($type === SettingType::Json) {
                    $value = json_decode((string) $value, true) ?? [];
                } elseif ($type === SettingType::Bool) {
                    $value = filter_var($value, FILTER_VALIDATE_BOOL);
                } elseif ($type === SettingType::Image && is_numeric($value)) {
                    $value = (int) $value;
                }

                $settings[$setting->key] = $value;
            }

            $mediaIds = collect([
                $settings['logo_media_id'] ?? null,
                $settings['favicon_media_id'] ?? null,
                $settings['og_image_media_id'] ?? null,
                $settings['head_photo_media_id'] ?? null,
            ])->filter()->map(static fn ($id): int => (int) $id)->unique();

            $headerMenu = MenuItem::query()
                ->whereNull('parent_id')
                ->where('location', 'header')
                ->where('is_active', true)
                ->with(['children' => static fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get();

            $footerMenu = MenuItem::query()
                ->whereNull('parent_id')
                ->where('location', 'footer')
                ->where('is_active', true)
                ->with(['children' => static fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get();

            return [
                'settings' => $settings,
                'media' => $mediaIds->isEmpty() ? [] : Media::query()->whereKey($mediaIds)->get()->keyBy('id')->all(),
                'header_menu' => $headerMenu,
                'footer_menu' => $footerMenu,
                'quick_links' => QuickLink::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ];
        });
    }

    public static function whatsappNumber(?string $number): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
