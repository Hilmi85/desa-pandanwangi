@extends('public.layout')

@section('title', 'Panduan Gaya | Desa Pandanwangi')

@php
    $title = 'Panduan Gaya';
    $breadcrumbs = [['label' => 'Panduan Gaya', 'url' => route('styleguide')]];
@endphp

@section('content')
    <header class="page-heading">
        <p class="eyebrow">Design system Desa Pandanwangi</p>
        <h1>{{ $title }}</h1>
        <p>Token, pola visual, dan contoh komponen untuk tampilan publik serta panel admin.</p>
    </header>

    <section class="styleguide-section" aria-labelledby="styleguide-colors">
        <div class="section-heading"><div><p class="eyebrow">Warna</p><h2 id="styleguide-colors">Palet dan kontras</h2></div></div>
        <div class="styleguide-grid">
            @foreach ([
                ['--primary-50', 'Hijau 50', 'light'], ['--primary-100', 'Hijau 100', 'light'],
                ['--primary-200', 'Hijau 200', 'light'], ['--primary-300', 'Hijau 300', 'light'],
                ['--primary-400', 'Hijau 400', 'light'], ['--primary-500', 'Hijau 500', 'light'],
                ['--primary-600', 'Hijau 600 · aksi', 'dark'], ['--primary-700', 'Hijau 700', 'dark'],
                ['--primary-800', 'Hijau 800', 'dark'], ['--primary-900', 'Hijau 900', 'dark'],
                ['--accent-100', 'Emas 100', 'light'], ['--accent-300', 'Emas 300', 'light'],
                ['--accent-500', 'Emas 500 · teks hijau gelap', 'light'], ['--accent-600', 'Emas 600', 'light'],
                ['--accent-700', 'Emas 700', 'dark'], ['--bg', 'Latar', 'light'],
                ['--surface', 'Permukaan', 'light'], ['--surface-alt', 'Latar alternatif', 'light'],
                ['--text', 'Teks utama', 'dark'], ['--text-muted', 'Teks pendamping', 'dark'],
                ['--border', 'Garis', 'light'], ['--border-strong', 'Garis tegas', 'light'],
                ['--success', 'Berhasil', 'dark'], ['--warning', 'Perhatian', 'dark'],
                ['--danger', 'Kesalahan', 'dark'], ['--info', 'Informasi', 'dark'],
            ] as [$token, $label, $tone])
                <article class="token-swatch token-swatch--{{ $tone }} token-swatch--{{ str_replace('--', '', $token) }}" data-contrast-swatch>
                    <strong>{{ $label }}</strong><code>{{ $token }}</code><small data-swatch-value>Nilai warna dihitung otomatis.</small><small data-swatch-contrast>Nilai kontras dihitung otomatis.</small>
                </article>
            @endforeach
        </div>
        <p class="muted">Teks putih di atas Hijau 600 memenuhi rasio WCAG AA 4,5:1. Tombol emas memakai teks Hijau 900; status selalu disertai ikon dan label.</p>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-space">
        <div class="section-heading"><div><p class="eyebrow">Tata letak</p><h2 id="styleguide-space">Spasi, radius, dan bayangan</h2></div></div>
        <div class="styleguide-grid">
            @foreach ([['--space-1', '4 px'], ['--space-2', '8 px'], ['--space-3', '12 px'], ['--space-4', '16 px'], ['--space-6', '24 px'], ['--space-8', '32 px'], ['--space-12', '48 px'], ['--space-16', '64 px'], ['--space-24', '96 px']] as [$token, $label])
                <div class="spacing-sample"><code>{{ $token }}</code><span class="spacing-sample__bar spacing-sample__bar--{{ str_replace('--', '', $token) }}" aria-hidden="true"></span><small>{{ $label }}</small></div>
            @endforeach
        </div>
        <div class="component-example">
            <span class="shape-sample shape-sample--small">Radius kecil · 8 px</span>
            <span class="shape-sample shape-sample--medium">Radius sedang · 12 px</span>
            <span class="shape-sample shape-sample--large">Radius besar · 20 px</span>
            <span class="shadow-sample">Bayangan token</span>
        </div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-type">
        <div class="section-heading"><div><p class="eyebrow">Tipografi</p><h2 id="styleguide-type">Skala teks dan artikel</h2></div></div>
        <div class="info-panel">
            <p class="display-heading">Judul hero / display</p>
            <h1>Judul halaman utama</h1>
            <h2>Judul bagian</h2>
            <h3>Subjudul informasi</h3>
            <p>Paragraf isi menggunakan Plus Jakarta Sans lokal, ukuran dasar 16 piksel dan jarak baris yang nyaman dibaca.</p>
            <p class="muted">Teks pendamping dan keterangan menggunakan ukuran minimal 13 piksel.</p>
            <article class="article-body rich-text">
                <h2>Isi artikel</h2>
                <p>Kolom artikel dibatasi sekitar 70 karakter per baris. Tautan di dalam tulisan <a href="#styleguide-type">selalu bergaris bawah</a>.</p>
                <blockquote>Informasi publik ditulis dengan bahasa yang jelas dan mudah dipahami.</blockquote>
                <ul><li>Daftar informasi memakai jarak yang konsisten.</li><li>Gambar memiliki keterangan yang dapat dibaca.</li></ul>
            </article>
        </div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-buttons">
        <div class="section-heading"><div><p class="eyebrow">Aksi</p><h2 id="styleguide-buttons">Tombol dan seluruh state</h2></div></div>
        <div class="component-example">
            <button class="button button--primary" type="button">Primary · default</button>
            <button class="button button--secondary" type="button">Secondary</button>
            <button class="button button--accent" type="button">Aksen</button>
            <button class="button button--ghost" type="button">Ghost</button>
            <button class="button button--danger" type="button">Danger</button>
            <a class="button button--whatsapp" href="https://wa.me/" target="_blank" rel="noopener noreferrer"><x-icon name="message-circle" size="18" /> WhatsApp</a>
        </div>
        <div class="component-example">
            <button class="button button--primary button--sm" type="button">Kecil</button>
            <button class="button button--primary button--md" type="button">Sedang · 44px</button>
            <button class="button button--primary button--lg" type="button">Besar</button>
            <button class="button button--secondary" type="button" disabled>Dinonaktifkan</button>
            <button class="button button--primary is-loading" type="button" aria-disabled="true"><span class="button__spinner" aria-hidden="true"></span> Sedang menyimpan</button>
            <span class="state-note">Hover: arahkan kursor. Focus: tekan Tab. Active: tekan dan tahan.</span>
        </div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-forms">
        <div class="section-heading"><div><p class="eyebrow">Masukan</p><h2 id="styleguide-forms">Form dan pesan validasi</h2></div></div>
        <div class="component-example component-example--stack">
            <label for="styleguide-search">Cari informasi</label>
            <div class="search-form__row"><input id="styleguide-search" type="search" placeholder="Contoh: agenda desa"><button class="button button--primary" type="button"><x-icon name="search" size="18" /> Cari</button></div>
            <small class="muted">Ketik sekurangnya 3 karakter.</small>
            <label for="styleguide-invalid">Nomor WhatsApp</label>
            <input id="styleguide-invalid" type="tel" aria-invalid="true" aria-describedby="styleguide-error" value="08-123">
            <p class="form-error" id="styleguide-error"><x-icon name="circle-alert" size="18" /> Nomor belum valid. Gunakan format seperti 081234567890.</p>
        </div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-cards">
        <div class="section-heading"><div><p class="eyebrow">Konten</p><h2 id="styleguide-cards">Kartu, badge, dan status</h2></div></div>
        <div class="content-grid content-grid--three">
            @foreach ([['calendar', 'Kartu agenda', 'Sabtu, 12 Desember · 09.00 WIB'], ['leaf', 'Kartu potensi', 'Produk lokal · informasi contoh'], ['file-text', 'Kartu dokumen', 'Laporan publik · PDF']] as [$icon, $heading, $summary])
                <article class="content-card">
                    <div class="content-card__media content-card__media--empty"><span><x-icon :name="$icon" size="40" />Pratinjau {{ strtolower($heading) }}</span></div>
                    <div class="content-card__body"><p class="content-card__meta"><span>Contoh</span><span class="badge"><x-icon name="circle-check" size="16" /> Tersedia</span></p><h3><a href="#styleguide-cards">{{ $heading }}</a></h3><p class="content-card__summary">{{ $summary }}</p></div>
                </article>
            @endforeach
        </div>
        <div class="component-example">
            <span class="badge"><x-icon name="calendar" size="16" /> Akan datang</span>
            <span class="badge badge--success"><x-icon name="circle-check" size="16" /> Berlangsung</span>
            <span class="badge badge--warning"><x-icon name="clock" size="16" /> Selesai</span>
            <span class="badge badge--important"><x-icon name="megaphone" size="16" /> Penting</span>
            <span class="badge badge--danger"><x-icon name="circle-alert" size="16" /> Perlu perhatian</span>
        </div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-layouts">
        <div class="section-heading"><div><p class="eyebrow">Pola komponen</p><h2 id="styleguide-layouts">Tab, accordion, stepper, dan tabel</h2></div></div>
        <div class="tabs" role="tablist" aria-label="Contoh tab"><button type="button" role="tab" aria-selected="true">Semua</button><button type="button" role="tab" aria-selected="false">Berita</button><button type="button" role="tab" aria-selected="false">Agenda</button></div>
        <details class="accordion" open><summary>Contoh accordion</summary><div class="accordion__content"><p>Konten tambahan dapat dibuka dan ditutup menggunakan keyboard.</p></div></details>
        <ol class="steps-list"><li><span>1</span><div><strong>Langkah pertama</strong><p>Siapkan informasi yang dibutuhkan.</p></div></li><li><span>2</span><div><strong>Langkah berikutnya</strong><p>Hubungi kantor desa untuk konfirmasi.</p></div></li></ol>
        <div class="responsive-table"><table class="data-table"><caption>Contoh tabel ringkas</caption><thead><tr><th scope="col">Uraian</th><th scope="col" class="numeric">Anggaran</th><th scope="col">Realisasi</th></tr></thead><tbody><tr><th scope="row">Pembangunan contoh</th><td class="numeric">Rp 10.000.000</td><td><div class="progress-track progress-track--demo" role="progressbar" aria-label="Realisasi 65 persen" aria-valuemin="0" aria-valuemax="100" aria-valuenow="65"><span></span></div><span>65%</span></td></tr></tbody></table></div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-navigation">
        <div class="section-heading"><div><p class="eyebrow">Navigasi</p><h2 id="styleguide-navigation">Breadcrumb, pagination, dan bantuan</h2></div></div>
        <nav class="breadcrumbs" aria-label="Contoh breadcrumb"><ol><li><a href="{{ route('home') }}">Beranda</a></li><li aria-hidden="true"><x-icon name="chevron-right" size="16" /></li><li aria-current="page">Panduan Gaya</li></ol></nav>
        <nav class="pagination" aria-label="Contoh halaman"><a href="#styleguide-navigation" aria-label="Halaman sebelumnya"><x-icon name="arrow-left" size="18" /></a><span class="pagination__pages"><a href="#styleguide-navigation">1</a><a href="#styleguide-navigation" aria-current="page">2</a><a href="#styleguide-navigation">3</a></span><a href="#styleguide-navigation" aria-label="Halaman berikutnya"><x-icon name="arrow-right" size="18" /></a></nav>
        <div class="component-example"><button class="icon-button" type="button" title="Informasi tambahan" aria-label="Informasi tambahan"><x-icon name="circle-help" /></button><span class="muted">Tooltip hanya menjelaskan informasi tambahan.</span></div>
    </section>

    <section class="styleguide-section" aria-labelledby="styleguide-states">
        <div class="section-heading"><div><p class="eyebrow">Umpan balik</p><h2 id="styleguide-states">Alert, toast, skeleton, dan empty state</h2></div></div>
        <div class="component-example component-example--stack">
            <div class="alert alert--info" role="status"><x-icon name="circle-help" size="20" /> <span>Informasi: data terakhir diperbarui pada tanggal yang tercantum.</span></div>
            <div class="alert alert--success" role="status"><x-icon name="circle-check" size="20" /> <span>Berhasil: tautan sudah disalin.</span></div>
            <div class="alert alert--warning" role="status"><x-icon name="circle-alert" size="20" /> <span>Perhatian: data ini merupakan contoh.</span></div>
            <div class="alert alert--danger" role="alert"><x-icon name="circle-alert" size="20" /> <span>Terjadi kendala. Periksa isian lalu coba kembali.</span></div>
            <div class="toast styleguide-toast is-visible" role="status"><x-icon name="circle-check" size="18" /> Tautan disalin</div>
            <div class="loading-state__grid" aria-label="Contoh skeleton loading"><div class="loading-state__card"><div class="skeleton loading-state__image"></div><div class="skeleton loading-state__line"></div><div class="skeleton loading-state__line loading-state__line--short"></div></div></div>
            @include('public.partials.empty', ['title' => 'Belum ada informasi', 'message' => 'Data akan tampil di sini setelah tersedia.', 'actionUrl' => route('home'), 'actionLabel' => 'Kembali ke beranda'])
        </div>
    </section>
@endsection
