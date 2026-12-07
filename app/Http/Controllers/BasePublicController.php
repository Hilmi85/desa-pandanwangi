<?php

namespace App\Http\Controllers;

use App\Models\VillageOfficial;
use Illuminate\Support\Collection;

abstract class BasePublicController extends Controller
{
    protected function officialTree(): Collection
    {
        $groups = VillageOfficial::query()
            ->where('is_active', true)
            ->with('photoMedia')
            ->get()
            ->sortBy(fn (VillageOfficial $official): array => [
                $this->officialPositionRank($official->position),
                $official->sort_order,
                mb_strtolower($official->name),
            ])
            ->values()
            ->groupBy('parent_id');

        $build = function ($parentId) use (&$build, $groups): Collection {
            return ($groups->get($parentId) ?? collect())->map(function (VillageOfficial $official) use (&$build): array {
                return [
                    'official' => $official,
                    'children' => $build($official->id),
                ];
            })->values();
        };

        return $build(null);
    }

    protected function officialPositionRank(string $position): int
    {
        $position = mb_strtolower($position);

        return match (true) {
            str_contains($position, 'kepala desa') => 0,
            str_contains($position, 'sekdes'), str_contains($position, 'sekretaris desa') => 1,
            str_contains($position, 'kaur') => 2,
            str_contains($position, 'kasi') => 3,
            str_contains($position, 'kepala dusun') => 4,
            default => 5,
        };
    }

    protected function serviceHoursForDay(array $hours, string $day): array
    {
        $mapping = [
            'senin' => ['monday', 'senin'], 'selasa' => ['tuesday', 'selasa'],
            'rabu' => ['wednesday', 'rabu'], 'kamis' => ['thursday', 'kamis'],
            'jumat' => ['friday', 'jumat'], 'sabtu' => ['saturday', 'sabtu'],
            'minggu' => ['sunday', 'minggu'],
        ];
        $keys = $mapping[$day] ?? ['monday', 'senin'];

        foreach ($keys as $key) {
            if (isset($hours[$key]) && is_array($hours[$key])) {
                return $hours[$key];
            }
        }

        return [];
    }

    protected function isOfficeOpen(array $hours): bool
    {
        $open = $hours['open'] ?? $hours['start'] ?? null;
        $close = $hours['close'] ?? $hours['end'] ?? null;

        if (($hours['closed'] ?? false) || ! is_string($open) || ! is_string($close)) {
            return false;
        }

        $now = now()->format('H:i');

        return $now >= $open && $now <= $close;
    }

    protected function safeEmbedUrl(mixed $url): ?string
    {
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, ['www.google.com', 'maps.google.com', 'maps.app.goo.gl'], true) ? $url : null;
    }
}
