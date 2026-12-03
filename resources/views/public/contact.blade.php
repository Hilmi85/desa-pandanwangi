@extends('public.layout')

@section('content')
    @php($contactWhatsapp = \App\PublicSiteData::whatsappNumber((string) ($settings['whatsapp'] ?? '')))
    <header class="page-heading"><p class="eyebrow">Kami siap membantu</p><h1>{{ $title }}</h1><p>Gunakan kanal resmi berikut untuk memperoleh informasi dari Pemerintah Desa Pandanwangi.</p></header>
    <div class="contact-layout">
        <div class="contact-main">
            <section class="contact-cards" aria-label="Informasi kontak">
                @if(filled($settings['address'] ?? null))<article class="info-panel"><span class="contact-icon"><x-icon name="map-pin" size="22" /></span><h2>Alamat kantor</h2><p>{{ $settings['address'] }}</p></article>@endif
                @if(filled($settings['phone'] ?? null))<article class="info-panel"><span class="contact-icon"><x-icon name="phone" size="22" /></span><h2>Telepon</h2><a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></article>@endif
                @if($contactWhatsapp !== '')<article class="info-panel"><span class="contact-icon"><x-icon name="message-circle" size="22" /></span><h2>WhatsApp</h2><a class="text-link" href="https://wa.me/{{ $contactWhatsapp }}?text={{ rawurlencode($settings['whatsapp_default_message'] ?? 'Halo, saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer">Kirim pesan WhatsApp <x-icon name="arrow-right" size="18" /></a></article>@endif
                @if(filled($settings['email'] ?? null))<article class="info-panel"><span class="contact-icon"><x-icon name="mail" size="22" /></span><h2>Email</h2><a class="text-link" href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></article>@endif
            </section>

            <section class="info-panel service-hours" aria-labelledby="hours-heading">
                <div class="section-heading section-heading--compact"><div><p class="eyebrow">Informasi pelayanan</p><h2 id="hours-heading">Jam pelayanan</h2></div><span class="status-pill {{ $isOfficeOpen ? 'status-pill--open' : '' }}"><x-icon :name="$isOfficeOpen ? 'circle-check' : 'clock'" size="18" />{{ $isOfficeOpen ? 'Sedang buka' : 'Sedang tutup' }}</span></div>
                @php($dayMap = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'])
                @if(count($hours))<dl class="hours-list">@foreach($dayMap as $key => $day)@php($dayValue = $hours[$key] ?? $hours[mb_strtolower($day)] ?? null)@if($dayValue)<div class="{{ strtolower(now()->locale('id')->translatedFormat('l')) === mb_strtolower($day) ? 'is-today' : '' }}"><dt>{{ $day }} @if(strtolower(now()->locale('id')->translatedFormat('l')) === mb_strtolower($day))<span>Hari ini</span>@endif</dt><dd>@if(!is_array($dayValue)){{ $dayValue }}@elseif($dayValue['closed'] ?? false)Tutup@else{{ $dayValue['open'] ?? $dayValue['start'] ?? '—' }}–{{ $dayValue['close'] ?? $dayValue['end'] ?? '—' }}@endif</dd></div>@endif @endforeach</dl>@else<p>Jam pelayanan belum diinformasikan. Silakan hubungi kantor desa sebelum berkunjung.</p>@endif
            </section>

            <section class="info-panel contact-aspirations"><p class="eyebrow">Informasi dan aspirasi</p><h2>Hubungi kanal resmi desa</h2><p>Informasi layanan dan aspirasi warga disampaikan melalui kanal kontak resmi. Layanan administrasi diproses langsung di Kantor Desa.</p><div class="button-row">@if($contactWhatsapp !== '')<a class="button button--primary" href="https://wa.me/{{ $contactWhatsapp }}?text={{ rawurlencode($settings['whatsapp_default_message'] ?? 'Halo, saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer">WhatsApp kantor</a>@endif @if(filled($settings['phone'] ?? null))<a class="button button--secondary" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">Telepon kantor</a>@endif</div></section>
            @php($contactSocial = ['facebook_url' => ['Facebook', 'share'], 'instagram_url' => ['Instagram', 'share'], 'youtube_url' => ['YouTube', 'share'], 'tiktok_url' => ['TikTok', 'share']])
            @php($hasContactSocial = collect($contactSocial)->keys()->contains(fn($key) => filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://')))
            @if($hasContactSocial)<section class="info-panel"><h2>Media sosial resmi</h2><ul class="social-links">@foreach($contactSocial as $key => [$label, $icon])@if(filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://'))<li><a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"><span class="social-icon"><x-icon :name="$icon" size="18" /></span>{{ $label }} <x-icon name="arrow-up-right" size="16" /></a></li>@endif @endforeach</ul></section>@endif
        </div>
        <aside class="contact-map"><h2>Lokasi kantor desa</h2>
            @if ($mapEmbedUrl)<div class="map-frame"><iframe src="{{ $mapEmbedUrl }}" title="Peta lokasi kantor Desa Pandanwangi" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
            @elseif(filled($settings['map_lat'] ?? null) && filled($settings['map_lng'] ?? null))<div class="map-placeholder"><span><x-icon name="map-pin" size="36" /></span><p>Peta tersedia di Google Maps.</p><a class="button button--secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($settings['map_lat'].','.$settings['map_lng']) }}">Buka di Google Maps <x-icon name="arrow-up-right" size="18" /></a></div>@else<div class="map-placeholder"><span><x-icon name="map-pin" size="36" /></span><p>Informasi peta belum tersedia.</p></div>@endif
            @if(filled($settings['map_lat'] ?? null) && filled($settings['map_lng'] ?? null))<a class="text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($settings['map_lat'].','.$settings['map_lng']) }}">Petunjuk arah <x-icon name="arrow-right" size="18" /></a>@endif
        </aside>
    </div>
@endsection
