<?php

namespace App\Admin;

use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Models\VillageOfficial;
use Illuminate\Support\Facades\Route;

class AdminModuleRegistry
{
    public function get(string $key): array
    {
        $module = config("admin.modules.{$key}");
        abort_unless(is_array($module), 404);

        return $module + ['key' => $key];
    }

    public function navigationFor(User $user): array
    {
        $result = [];

        foreach (config('admin.navigation', []) as $group) {
            if (isset($group['permission']) && ! $user->hasPermission($group['permission'])) {
                continue;
            }

            $items = [];
            foreach ($group['items'] as $item) {
                if (isset($item['module'])) {
                    $module = config("admin.modules.{$item['module']}");
                    $permission = ($module['permission'] ?? '').'.view';
                    if (! $module || ! $user->hasPermission($permission)) {
                        continue;
                    }
                    $item['url'] = Route::has('admin.modules.index')
                        ? route('admin.modules.index', ['module' => $item['module']]) : '#';
                } else {
                    if (! $user->hasPermission($item['permission'] ?? '')) {
                        continue;
                    }
                    if (! Route::has($item['route'])) {
                        continue;
                    }
                    $item['url'] = route($item['route']);
                }

                $items[] = $item;
            }

            if ($items !== []) {
                $result[] = ['group' => $group['group'], 'items' => $items];
            }
        }

        return $result;
    }

    public function choices(array $field): array
    {
        return match ($field['type'] ?? '') {
            'category' => Category::query()
                ->where('type', $field['category_type'] ?? 'post')
                ->where('is_active', true)->orderBy('sort_order')->orderBy('name')
                ->pluck('name', 'id')->all(),
            'media' => Media::query()->latest()->limit(200)->get()
                ->mapWithKeys(fn (Media $media): array => [$media->id => $media->original_name])->all(),
            'tags' => Tag::query()->orderBy('name')->pluck('name', 'id')->all(),
            'official' => VillageOfficial::query()->orderByDesc('is_active')->orderBy('sort_order')->orderBy('name')
                ->get()->mapWithKeys(fn (VillageOfficial $official): array => [
                    $official->id => $official->name.' — '.$official->position,
                ])->all(),
            default => $field['options'] ?? [],
        };
    }
}
