    <footer class="site-footer">
        @php($footerSocial = ['facebook_url' => ['Facebook', 'facebook'], 'instagram_url' => ['Instagram', 'instagram'], 'youtube_url' => ['YouTube', 'youtube'], 'tiktok_url' => ['TikTok', 'tiktok']])
        @php($hasFooterWhatsapp = ($settings['whatsapp_float_enabled'] ?? true) && $whatsappDigits !== '')
        @php($hasFooterSocial = collect($footerSocial)->keys()->contains(fn ($key) => filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://')) || $hasFooterWhatsapp)
        @php($footerHours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [])
        @php($footerDays = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'])

        <div class="container-shell footer-grid">
            <section class="footer-intro">
                <a class="footer-brand" href="{{ route('home') }}">
                    @if (! empty($settings['logo_media_id']) && isset($media[(int) $settings['logo_media_id']]))
                        <img class="footer-brand__logo" src="{{ $media[(int) $settings['logo_media_id']]->url('thumbnail') }}" alt="Lambang Kabupaten Jombang" width="48" height="48" loading="lazy">
                    @else
                        <img class="footer-brand__logo" src="{{ asset('images/lambang-kabupaten-jombang.png') }}" alt="Lambang Kabupaten Jombang" width="48" height="48" loading="lazy">
                    @endif
                    <span>
                        <strong>{{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</strong>
                        <small>{{ $settings['tagline'] ?? 'Situs resmi pemerintah desa' }}</small>
                    </span>
                </a>
                @if (filled($settings['footer_text'] ?? null))
                    <p class="footer-description">{{ $settings['footer_text'] }}</p>
                @endif

                @if (($footer_menu ?? collect())->isNotEmpty() || ($quick_links ?? collect())->isNotEmpty())
                    <div class="footer-intro-resources">
                        @if (($footer_menu ?? collect())->isNotEmpty())
                            <nav class="footer-resource-group" aria-label="Jelajahi">
                                <h3>Jelajahi</h3>
                                <ul class="footer-links footer-links--inline">
                                    @foreach (($footer_menu ?? collect()) as $menuItem)
                                        <li><a href="{{ $menuItem->publicUrl() }}" target="{{ $menuItem->target }}" @if ($menuItem->target === '_blank') rel="noopener noreferrer" @endif>{{ $menuItem->label }}</a></li>
                                    @endforeach
                                </ul>
                            </nav>
                        @endif

                        @if (($quick_links ?? collect())->isNotEmpty())
                            <nav class="footer-resource-group" aria-label="Link cepat">
                                <h3>Link cepat</h3>
                                <ul class="footer-links footer-links--inline">
                                    @foreach (($quick_links ?? collect()) as $quickLink)
                                        <li><a href="{{ \App\SafePublicUrl::normalize($quickLink->url) }}" @if (str_starts_with($quickLink->url, 'https://') || str_starts_with($quickLink->url, 'http://')) target="_blank" rel="noopener noreferrer" @endif>{{ $quickLink->label }}</a></li>
                                    @endforeach
                                </ul>
                            </nav>
                        @endif
                    </div>
                @endif
            </section>

            <section class="footer-contact">
                <h2>Kontak &amp; Layanan</h2>
                <ul class="footer-contact-list">
                    @if (filled($settings['address'] ?? null))
                        <li>
                            <span class="footer-contact__icon"><x-icon name="map-pin" size="20" /></span>
                            <span>{{ $settings['address'] }}</span>
                        </li>
                    @endif
                    @if (filled($settings['phone'] ?? null))
                        <li>
                            <span class="footer-contact__icon"><x-icon name="phone" size="20" /></span>
                            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a>
                        </li>
                    @endif
                    @if (filled($settings['email'] ?? null))
                        <li>
                            <span class="footer-contact__icon"><x-icon name="mail" size="20" /></span>
                            <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>
                        </li>
                    @endif
                </ul>

                @if ($hasFooterSocial)
                    <div class="footer-resources">
                        <div class="footer-resource-group">
                            <h3>Ikuti kami</h3>
                            <ul class="social-links">
                                @foreach ($footerSocial as $key => [$label, $icon])
                                    @if (filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://'))
                                        <li><a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"><span class="social-icon social-icon--{{ $icon }}"><x-icon :name="$icon" size="16" /></span>{{ $label }}</a></li>
                                    @endif
                                @endforeach
                                @if ($hasFooterWhatsapp)
                                    <li><a href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer"><span class="social-icon social-icon--whatsapp"><x-icon name="whatsapp" size="16" /></span>WhatsApp</a></li>
                                @endif
                            </ul>
                        </div>
                    </div>
                @endif
            </section>

            <section class="footer-hours-column">
                <h2>Jam Operasional Kantor</h2>
                @if (count($footerHours))
                    <ul class="footer-hours">
                        @foreach ($footerDays as $dayKey => $dayLabel)
                            @php($dayHours = $footerHours[$dayKey] ?? $footerHours[mb_strtolower($dayLabel)] ?? null)
                            @if ($dayHours)
                                <li>
                                    <span>{{ $dayLabel }}</span>
                                    <span @class(['is-closed' => (is_array($dayHours) && ($dayHours['closed'] ?? false)) || (! is_array($dayHours) && str_contains(mb_strtolower((string) $dayHours), 'tutup'))])>
                                        @if (! is_array($dayHours))
                                            {{ $dayHours }}
                                        @elseif ($dayHours['closed'] ?? false)
                                            Tutup
                                        @else
                                            {{ $dayHours['open'] ?? $dayHours['start'] ?? '—' }}&ndash;{{ $dayHours['close'] ?? $dayHours['end'] ?? '—' }}
                                        @endif
                                    </span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="footer-hours-empty">Jam pelayanan belum diinformasikan.</p>
                @endif
            </section>
        </div>

        <div class="container-shell footer-bottom">
            <span>© {{ now()->year }} {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}. Hak Cipta Dilindungi</span>
            <div class="footer-bottom__tools">
                <div class="font-size-controls" role="group" aria-label="Pengaturan ukuran teks">
                    <span>Ukuran teks</span>
                    <button type="button" data-font-size="decrease" aria-label="Kecilkan teks">A−</button>
                    <button type="button" data-font-size="reset" aria-label="Kembalikan ukuran teks normal">A</button>
                    <button type="button" data-font-size="increase" aria-label="Besarkan ukuran teks">A+</button>
                </div>

            </div>
        </div>
    </footer>

    @if (($settings['whatsapp_float_enabled'] ?? true) && $whatsappDigits !== '')
        <a class="whatsapp-float" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi Desa melalui WhatsApp"><x-icon name="whatsapp" size="24" /><span class="whatsapp-float__label">Hubungi Kami</span></a>
    @endif
    <dialog class="lightbox" data-lightbox aria-label="Tampilan gambar"><button type="button" class="lightbox__close icon-button" data-lightbox-close aria-label="Tutup gambar"><x-icon name="close" /></button><button type="button" class="lightbox__prev icon-button" data-lightbox-prev aria-label="Gambar sebelumnya"><x-icon name="arrow-left" /></button><figure><img data-lightbox-image alt=""><figcaption data-lightbox-caption></figcaption></figure><button type="button" class="lightbox__next icon-button" data-lightbox-next aria-label="Gambar berikutnya"><x-icon name="arrow-right" /></button><span class="lightbox__count" data-lightbox-count></span></dialog>
    <button class="back-to-top" type="button" data-back-to-top aria-label="Kembali ke atas"><x-icon name="arrow-up" /></button>
    <div class="toast" role="status" aria-live="polite" data-toast></div>
