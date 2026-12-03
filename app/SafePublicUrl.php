<?php

namespace App;

class SafePublicUrl
{
    public static function normalize(?string $url, string $fallback = '#'): string
    {
        $url = trim((string) $url);

        if ($url === '' || str_starts_with($url, '//')) {
            return $fallback;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return $url;
        }

        if ($scheme !== '') {
            return $fallback;
        }

        if (str_starts_with($url, '#')) {
            return $url;
        }

        return '/'.ltrim($url, '/');
    }
}
