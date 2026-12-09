@extends('layouts.main')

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

            <section class="info-panel contact-form-panel" aria-labelledby="contact-form-title">
                <p class="eyebrow">Formulir pesan</p>
                <h2 id="contact-form-title">Kirim pesan ke kantor desa</h2>
                <p>Isi formulir berikut untuk menyampaikan pertanyaan atau aspirasi. Petugas desa akan menindaklanjuti melalui kontak yang Anda cantumkan.</p>
                @if (session('contact_status'))
                    <div class="alert alert--success" role="status"><x-icon name="circle-check" size="20" /> <span>{{ session('contact_status') }}</span></div>
                @endif
                <form class="contact-form" method="POST" action="{{ route('contact.submit') }}">
                    @csrf
                    <div class="contact-form__grid">
                        <label for="contact-name">Nama
                            <input id="contact-name" name="name" type="text" value="{{ old('name') }}" maxlength="100" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                            @error('name')<span class="form-error" id="contact-name-error"><x-icon name="circle-alert" size="16" /> {{ $message }}</span>@enderror
                        </label>
                        <label for="contact-contact">Email atau nomor telepon
                            <input id="contact-contact" name="contact" type="text" value="{{ old('contact') }}" maxlength="150" autocomplete="email" required @error('contact') aria-invalid="true" aria-describedby="contact-contact-error" @enderror>
                            @error('contact')<span class="form-error" id="contact-contact-error"><x-icon name="circle-alert" size="16" /> {{ $message }}</span>@enderror
                        </label>
                    </div>
                    <label for="contact-message">Pesan
                        <textarea id="contact-message" name="message" rows="6" minlength="10" maxlength="2000" required @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')<span class="form-error" id="contact-message-error"><x-icon name="circle-alert" size="16" /> {{ $message }}</span>@enderror
                    </label>
                    <label class="contact-form__consent" for="contact-privacy">
                        <input id="contact-privacy" name="privacy" type="checkbox" value="1" required @checked(old('privacy')) @error('privacy') aria-invalid="true" aria-describedby="contact-privacy-error" @enderror>
                        <span>Saya setuju data yang saya kirim diproses sesuai <a href="{{ route('privacy') }}">kebijakan privasi</a>.</span>
                    </label>
                    @error('privacy')<span class="form-error" id="contact-privacy-error"><x-icon name="circle-alert" size="16" /> {{ $message }}</span>@enderror
                    <div class="contact-form__trap" aria-hidden="true"><label for="contact-website">Website</label><input id="contact-website" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
                    <div><button class="button button--primary" type="submit"><x-icon name="message-circle" size="18" /> Kirim pesan</button></div>
                </form>
            </section>

            <section class="info-panel service-hours" aria-labelledby="hours-heading">
                <div class="section-heading section-heading--compact"><div><p class="eyebrow">Informasi pelayanan</p><h2 id="hours-heading">Jam pelayanan</h2></div><span class="status-pill {{ $isOfficeOpen ? 'status-pill--open' : '' }}"><x-icon :name="$isOfficeOpen ? 'circle-check' : 'clock'" size="18" />{{ $isOfficeOpen ? 'Sedang buka' : 'Sedang tutup' }}</span></div>
                @php($dayMap = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'])
                @php($todayName = mb_strtolower(now()->locale('id')->translatedFormat('l')))
                @if (count($hours))
                    <dl class="hours-list">
                        @foreach ($dayMap as $key => $day)
                            @php($dayValue = $hours[$key] ?? $hours[mb_strtolower($day)] ?? null)
                            @php($isClosed = is_array($dayValue) && filter_var($dayValue['closed'] ?? false, FILTER_VALIDATE_BOOLEAN))
                            @php($opensAt = is_array($dayValue) ? ($dayValue['open'] ?? $dayValue['start'] ?? null) : null)
                            @php($closesAt = is_array($dayValue) ? ($dayValue['close'] ?? $dayValue['end'] ?? null) : null)
                            @php($isToday = $todayName === mb_strtolower($day))
                            <div class="{{ $isToday ? 'is-today' : '' }}">
                                <dt>{{ $day }} @if ($isToday)<span>Hari ini</span>@endif</dt>
                                <dd>
                                    @if ($isClosed)
                                        <span class="hours-list__value">Tutup</span>
                                        <small class="hours-list__note">Tidak ada jam pelayanan</small>
                                    @elseif (filled($opensAt) && filled($closesAt))
                                        <span class="hours-list__value">{{ $opensAt }} sampai {{ $closesAt }} WIB</span>
                                        <small class="hours-list__note">Jam pelayanan</small>
                                    @elseif (is_string($dayValue) && filled($dayValue))
                                        <span class="hours-list__value">{{ $dayValue }}</span>
                                        <small class="hours-list__note">Jam pelayanan</small>
                                    @else
                                        <span class="hours-list__value">Belum tersedia</span>
                                        <small class="hours-list__note">Silakan hubungi kantor desa</small>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p>Jam pelayanan belum diinformasikan. Silakan hubungi kantor desa sebelum berkunjung.</p>
                @endif
            </section>

            <section class="info-panel contact-aspirations"><p class="eyebrow">Informasi dan aspirasi</p><h2>Hubungi kanal resmi desa</h2><p>Informasi layanan dan aspirasi warga disampaikan melalui kanal kontak resmi. Layanan administrasi diproses langsung di Kantor Desa.</p><div class="button-row">@if($contactWhatsapp !== '')<a class="button button--primary" href="https://wa.me/{{ $contactWhatsapp }}?text={{ rawurlencode($settings['whatsapp_default_message'] ?? 'Halo, saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer">WhatsApp kantor</a>@endif @if(filled($settings['phone'] ?? null))<a class="button button--secondary" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">Telepon kantor</a>@endif</div></section>
            @php($contactSocial = ['facebook_url' => ['Facebook', 'facebook'], 'instagram_url' => ['Instagram', 'instagram'], 'youtube_url' => ['YouTube', 'youtube'], 'tiktok_url' => ['TikTok', 'tiktok']])
            @php($hasContactSocial = collect($contactSocial)->keys()->contains(fn($key) => filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://')))
            @if($hasContactSocial)<section class="info-panel contact-social-panel"><h2>Media sosial resmi</h2><ul class="social-links">@foreach($contactSocial as $key => [$label, $icon])@if(filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://'))<li><a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"><span class="social-icon social-icon--{{ $icon }}"><x-icon :name="$icon" size="18" /></span>{{ $label }} <x-icon name="arrow-up-right" size="16" /></a></li>@endif @endforeach</ul></section>@endif
        </div>
        <aside class="contact-map"><h2>Lokasi kantor desa</h2>
            @if ($mapEmbedUrl)<div class="map-frame"><iframe src="{{ $mapEmbedUrl }}" title="Peta lokasi kantor Desa Pandanwangi" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
            @elseif(filled($settings['map_lat'] ?? null) && filled($settings['map_lng'] ?? null))<div class="map-placeholder"><span><x-icon name="map-pin" size="36" /></span><p>Peta tersedia di Google Maps.</p><a class="button button--secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($settings['map_lat'].','.$settings['map_lng']) }}">Buka di Google Maps <x-icon name="arrow-up-right" size="18" /></a></div>@else<div class="map-placeholder"><span><x-icon name="map-pin" size="36" /></span><p>Informasi peta belum tersedia.</p></div>@endif
            @if(filled($settings['map_lat'] ?? null) && filled($settings['map_lng'] ?? null))<a class="text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($settings['map_lat'].','.$settings['map_lng']) }}">Petunjuk arah <x-icon name="arrow-right" size="18" /></a>@endif
        </aside>
    </div>
@endsection
