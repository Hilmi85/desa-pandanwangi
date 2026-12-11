@php
    $faviconMediaId = (int) ($settings['favicon_media_id'] ?? 0);
    $faviconMedia = $faviconMediaId > 0 ? ($media[$faviconMediaId] ?? null) : null;
@endphp
<link rel="icon" type="{{ $faviconMedia?->mime_type ?? 'image/png' }}" href="{{ $faviconMedia?->url() ?? asset('images/lambang-kabupaten-jombang.png') }}">
