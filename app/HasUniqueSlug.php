<?php

namespace App;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUniqueSlug
{
    private const MAX_SLUG_LENGTH = 255;

    protected static function bootHasUniqueSlug(): void
    {
        static::creating(static function (Model $model): void {
            $attributes = $model->getAttributes();
            $sourceAttribute = array_key_exists('title', $attributes) ? 'title' : 'name';
            $source = $model->getAttribute('slug') ?: $model->getAttribute($sourceAttribute);
            $model->setAttribute(
                'slug',
                self::makeUniqueSlug($model, Str::slug((string) $source) ?: 'item'),
            );
        });

        static::deleted(static function (Model $model): void {
            if (! $model->exists || ! method_exists($model, 'trashed') || ! $model->trashed()) {
                return;
            }

            if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                return;
            }

            $slug = (string) $model->getAttribute('slug');

            if ($slug === '') {
                return;
            }

            $suffix = '--deleted-'.$model->getKey().'-'.Str::lower(Str::random(8));
            if (mb_strlen($slug) + mb_strlen($suffix) > self::MAX_SLUG_LENGTH) {
                return;
            }

            $model->setAttribute('slug', $slug.$suffix);
            $model->saveQuietly();
        });

        if (method_exists(static::class, 'restore')) {
            static::restoring(static function (Model $model): void {
                $slug = (string) $model->getAttribute('slug');
                $marker = '/--deleted-'.preg_quote((string) $model->getKey(), '/').'-[a-z0-9]{8}$/';
                $originalSlug = preg_replace($marker, '', $slug) ?? $slug;

                $model->setAttribute('slug', self::makeUniqueSlug($model, $originalSlug));
            });
        }
    }

    private static function makeUniqueSlug(Model $model, string $baseSlug): string
    {
        $baseSlug = mb_substr(Str::slug($baseSlug) ?: 'item', 0, self::MAX_SLUG_LENGTH);
        $query = $model->newQueryWithoutScopes();

        foreach ($model->slugUniquenessScope() as $column => $value) {
            $query->where($column, $value instanceof BackedEnum ? $value->value : $value);
        }

        if ($model->exists) {
            $query->where($model->getKeyName(), '!=', $model->getKey());
        }

        $slug = $baseSlug;
        $suffix = 2;

        while ((clone $query)->where('slug', $slug)->exists()) {
            $suffixText = '-'.$suffix;
            $slug = mb_substr($baseSlug, 0, self::MAX_SLUG_LENGTH - mb_strlen($suffixText)).$suffixText;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    protected function slugUniquenessScope(): array
    {
        return [];
    }
}
