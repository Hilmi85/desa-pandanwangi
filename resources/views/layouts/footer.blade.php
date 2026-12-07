    <footer class="site-footer">
        <div class="container-shell footer-grid">
            <section>
                <a class="footer-brand" href="{{ route('home') }}">
                    @if (!empty($settings['logo_media_id']) && isset($media[(int) $settings['logo_media_id']]))
                        <img class="footer-brand__logo" src="{{ $media[(int) $settings['logo_media_id']]->url('thumbnail') }}" alt="Logo {{ $settings['village_name'] ?? 'desa' }}" width="40" height="40" loading="lazy">
                    @else
                        <span class="footer-brand__mark" aria-hidden="true">{{ mb_substr($settings['village_name'] ?? 'DP', 0, 1) }}</span>
                    @endif
                    <span><strong>{{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</strong><small>{{ $settings['tagline'] ?? 'Situs resmi pemerintah desa' }}</small></span>
                </a>
                @if (filled($settings['address'] ?? null)) <p>{{ $settings['address'] }}</p> @endif
                @if (filled($settings['phone'] ?? null)) <p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></p> @endif
                @if (filled($settings['email'] ?? null)) <p><a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p> @endif
                <p class="muted">{{ $settings['footer_text'] ?? '' }}</p>
            </section>
            @if(($footer_menu ?? collect())->isNotEmpty())<section><h2>Jelajahi</h2><ul class="footer-links">
                @foreach (($footer_menu ?? collect()) as $menuItem)
                    <li><a href="{{ $menuItem->publicUrl() }}" target="{{ $menuItem->target }}" @if($menuItem->target === '_blank') rel="noopener noreferrer" @endif>{{ $menuItem->label }}</a></li>
                @endforeach
            </ul></section>@endif
            @if(($quick_links ?? collect())->isNotEmpty())<section><h2>Link cepat</h2><ul class="footer-links">
                @foreach (($quick_links ?? collect()) as $quickLink)<li><a href="{{ \App\SafePublicUrl::normalize($quickLink->url) }}" @if(str_starts_with($quickLink->url, 'https://') || str_starts_with($quickLink->url, 'http://')) target="_blank" rel="noopener noreferrer" @endif>{{ $quickLink->label }}</a></li>@endforeach
            </ul></section>@endif
            <section>
            @php($footerSocial = ['facebook_url' => ['Facebook', 'share'], 'instagram_url' => ['Instagram', 'share'], 'youtube_url' => ['YouTube', 'share'], 'tiktok_url' => ['TikTok', 'share']])
            @php($hasFooterSocial = collect($footerSocial)->keys()->contains(fn($key) => filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://')))
            @if($hasFooterSocial)<h2>Ikuti kami</h2><ul class="social-links">@foreach($footerSocial as $key => [$label, $icon])@if(filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://'))<li><a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"><span class="social-icon"><x-icon :name="$icon" size="18" /></span>{{ $label }} <x-icon name="arrow-up-right" size="16" /></a></li>@endif @endforeach</ul>@endif
            <h2>Jam pelayanan</h2>
            @php($footerHours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [])
            @php($footerDays = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'])
            @if (count($footerHours))<ul class="footer-hours">@foreach($footerDays as $dayKey => $dayLabel)@php($dayHours = $footerHours[$dayKey] ?? $footerHours[mb_strtolower($dayLabel)] ?? null)@if($dayHours)<li><span>{{ $dayLabel }}</span><span>@if(!is_array($dayHours)){{ $dayHours }}@elseif($dayHours['closed'] ?? false)Tutup@else{{ $dayHours['open'] ?? $dayHours['start'] ?? '—' }}–{{ $dayHours['close'] ?? $dayHours['end'] ?? '—' }}@endif</span></li>@endif @endforeach</ul>@else<p>Jam pelayanan belum diinformasikan.</p>@endif
            </section>
        </div>
        <div class="container-shell footer-bottom">
            <span>© {{ now()->year }} {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</span>
            <div class="font-size-controls" role="group" aria-label="Pengaturan ukuran teks">
                <span>Ukuran teks</span>
                <button type="button" data-font-size="decrease" aria-label="Kecilkan teks">A−</button>
                <button type="button" data-font-size="reset" aria-label="Kembalikan ukuran teks normal">A</button>
                <button type="button" data-font-size="increase" aria-label="Besarkan teks">A+</button>
            </div>
            <a href="{{ route('privacy') }}">Kebijakan Privasi</a>
        </div>
    </footer>

    @if (($settings['whatsapp_float_enabled'] ?? true) && $whatsappDigits !== '')
        <a class="whatsapp-float" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi Desa melalui WhatsApp"><x-icon name="message-circle" size="24" /><span class="whatsapp-float__label">Hubungi Kami</span></a>
    @endif
    <dialog class="lightbox" data-lightbox aria-label="Tampilan gambar"><button type="button" class="lightbox__close icon-button" data-lightbox-close aria-label="Tutup gambar"><x-icon name="close" /></button><button type="button" class="lightbox__prev icon-button" data-lightbox-prev aria-label="Gambar sebelumnya"><x-icon name="arrow-left" /></button><figure><img data-lightbox-image alt=""><figcaption data-lightbox-caption></figcaption></figure><button type="button" class="lightbox__next icon-button" data-lightbox-next aria-label="Gambar berikutnya"><x-icon name="arrow-right" /></button><span class="lightbox__count" data-lightbox-count></span></dialog>
    <button class="back-to-top" type="button" data-back-to-top aria-label="Kembali ke atas"><x-icon name="arrow-up" /></button>
    <div class="toast" role="status" aria-live="polite" data-toast></div>
