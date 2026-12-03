<?php

namespace App;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PublicPageCache
{
    private const VERSION_KEY = 'public-pages-version';

    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        $version = Cache::get(self::VERSION_KEY);

        if (! is_string($version)) {
            $version = (string) Str::uuid();
            Cache::forever(self::VERSION_KEY, $version);
        }

        return Cache::remember("public-pages:{$version}:{$key}", now()->addSeconds($seconds), $callback);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::uuid());
    }
}
