<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1F7A45">
    <title>Gangguan sementara | Desa Pandanwangi</title>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css'])
</head>
<body>
    <a class="skip-link" href="#konten-utama">Lewati ke konten</a>
    <main class="container-shell main-content" id="konten-utama">
        <section class="error-page info-panel">
            <span class="empty-state__icon"><x-icon name="circle-alert" size="32" /></span>
            <p class="eyebrow">500 · Gangguan sementara</p>
            <h1>Halaman belum dapat dimuat</h1>
            <p>Silakan coba kembali beberapa saat lagi atau cari informasi lain.</p>
            <form class="search-form" method="get" action="{{ url('/cari') }}" role="search">
                <label for="error-search">Cari informasi</label>
                <div class="search-form__row"><input id="error-search" name="q" type="search" minlength="3" placeholder="Berita, agenda, layanan…"><button class="button button--primary" type="submit"><x-icon name="search" size="18" /> Cari</button></div>
            </form>
            <a class="button button--secondary" href="{{ url('/') }}">Kembali ke beranda</a>
        </section>
    </main>
</body>
</html>
