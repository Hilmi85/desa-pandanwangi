<?php

namespace App;

class PrimaryColorPalette
{
    /**
     * @return array<string, string>
     */
    public function forHex(?string $color): array
    {
        $color = trim((string) $color);

        if (! preg_match('/^#?([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $color, $matches)) {
            return [];
        }

        $hex = $matches[1];
        if (strlen($hex) === 3) {
            $hex = implode('', array_map(static fn (string $digit): string => $digit.$digit, str_split($hex)));
        }

        $rgb = array_map('hexdec', str_split(strtolower($hex), 2));

        for ($attempt = 0; $attempt < 100 && $this->contrastWithWhite($rgb) < 4.5; $attempt++) {
            $rgb = array_map(static fn (int $channel): int => (int) floor($channel * 0.94), $rgb);
        }

        $dark = [
            700 => $this->mix($rgb, [0, 0, 0], 0.18),
            800 => $this->mix($rgb, [0, 0, 0], 0.36),
            900 => $this->mix($rgb, [0, 0, 0], 0.54),
        ];
        $light = [
            50 => $this->mix($rgb, [255, 255, 255], 0.96),
            100 => $this->mix($rgb, [255, 255, 255], 0.88),
            200 => $this->mix($rgb, [255, 255, 255], 0.72),
            300 => $this->mix($rgb, [255, 255, 255], 0.52),
            400 => $this->mix($rgb, [255, 255, 255], 0.32),
            500 => $this->mix($rgb, [255, 255, 255], 0.14),
        ];

        $palette = [];
        foreach ($light + [600 => $rgb] + $dark as $shade => $channels) {
            $palette["--primary-{$shade}"] = sprintf('#%02X%02X%02X', ...$channels);
        }

        return $palette;
    }

    /** @param array{int, int, int} $rgb */
    private function contrastWithWhite(array $rgb): float
    {
        $channels = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        $luminance = ($channels[0] * 0.2126) + ($channels[1] * 0.7152) + ($channels[2] * 0.0722);

        return 1.05 / ($luminance + 0.05);
    }

    /** @param array{int, int, int} $from
     * @param  array{int, int, int}  $to
     * @return array{int, int, int}
     */
    private function mix(array $from, array $to, float $weight): array
    {
        return array_map(
            static fn (int $channel, int $target): int => (int) round(($channel * (1 - $weight)) + ($target * $weight)),
            $from,
            $to,
        );
    }
}
