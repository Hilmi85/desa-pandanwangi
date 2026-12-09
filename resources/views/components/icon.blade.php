@props(['name' => 'circle-help', 'size' => 20, 'label' => null, 'class' => 'icon'])
@php
    $allowedIcons = [
        'search', 'menu', 'close', 'arrow-right', 'arrow-left', 'arrow-up', 'arrow-up-right', 'chevron-right', 'chevron-down',
        'calendar', 'clock', 'map-pin', 'message-circle', 'phone', 'mail', 'file-text', 'chart', 'map', 'users',
        'home', 'store', 'leaf', 'check', 'download', 'image', 'building', 'megaphone', 'sparkles', 'share', 'copy',
        'printer', 'circle-alert', 'circle-check', 'wifi-off', 'play', 'pause', 'globe', 'book-open', 'landmark',
        'filter', 'tag', 'eye', 'circle-help', 'settings', 'log-out',
        'facebook', 'instagram', 'youtube', 'tiktok', 'whatsapp',
    ];
    $iconName = in_array($name, $allowedIcons, true) ? $name : 'circle-help';
    $iconSprite = in_array($iconName, ['facebook', 'instagram', 'youtube', 'tiktok', 'whatsapp'], true)
        ? 'icons/brands.svg#'.$iconName
        : 'icons/lucide.svg#'.$iconName;
@endphp
<svg class="{{ $class }}" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    <use href="{{ asset($iconSprite) }}"></use>
</svg>
