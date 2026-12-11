@php
    $brandLogoMediaId = (int) ($settings['logo_media_id'] ?? 0);
    $brandLogoMedia = $brandLogoMediaId > 0 ? ($media[$brandLogoMediaId] ?? null) : null;
@endphp
<img class="admin-brand__logo" src="{{ $brandLogoMedia?->url('thumbnail') ?? asset('images/lambang-kabupaten-jombang.png') }}" alt="Lambang Kabupaten Jombang" width="48" height="48">
