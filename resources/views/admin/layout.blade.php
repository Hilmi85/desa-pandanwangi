<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="theme-color" content="#1F7A45">
    <title>@yield('title', 'Panel Admin | Desa Pandanwangi')</title>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-shell" data-idle-url="{{ route('admin.session.extend') }}" data-clear-draft="{{ session('clear_draft') }}">
    <a class="skip-link" href="#konten-admin">Lewati ke konten</a>
    <div class="admin-backdrop" data-admin-backdrop hidden></div>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi admin">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand__mark" aria-hidden="true">P</span>
            <span><strong>Desa Pandanwangi</strong><small>Panel Admin</small></span>
        </a>
        <nav class="admin-nav">
            @foreach ($adminNavigation ?? [] as $group)
                <section class="admin-nav__group" aria-label="{{ $group['group'] }}">
                    <h2>{{ $group['group'] }}</h2>
                    @foreach ($group['items'] as $item)
                        <a href="{{ $item['url'] }}" @if(request()->url() === $item['url']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </section>
            @endforeach
        </nav>
        <div class="admin-sidebar__bottom">
            <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Lihat Website ↗</a>
            <span>{{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</span>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="button button--ghost button--small" type="submit">Keluar</button></form>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="button button--ghost admin-menu-toggle" type="button" data-admin-menu-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka menu">☰</button>
            <form class="admin-quick-search" action="{{ route('admin.modules.index', 'berita') }}" method="GET" role="search">
                <label class="sr-only" for="admin-quick-search">Cari konten admin</label>
                <input id="admin-quick-search" name="q" type="search" placeholder="Cari judul konten…" value="{{ request('q') }}">
                <button class="button button--secondary button--small" type="submit">Cari</button>
            </form>
            <a class="button button--secondary button--small" href="{{ route('admin.profile.edit') }}">Profil Saya</a>
            <a class="button button--ghost button--small" href="{{ route('admin.password.edit') }}">Ganti kata sandi</a>
        </header>
        <main id="konten-admin" class="admin-content">
            @if (session('status'))
                <div class="admin-alert admin-alert--success" role="status">{{ session('status') }}
                    @if (session('undo_url')) <a href="{{ session('undo_url') }}">Urungkan</a> @endif
                </div>
            @endif
            @if ($errors->any())
                <div class="admin-alert admin-alert--danger" role="alert"><strong>Periksa kembali isian berikut:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
        <footer class="admin-footer">Panel pengelolaan informasi publik Desa Pandanwangi.</footer>
    </div>
    <dialog class="admin-idle-dialog" data-admin-idle-dialog aria-labelledby="admin-idle-title">
        <h2 id="admin-idle-title">Sesi akan berakhir</h2>
        <p>Sesi admin akan berakhir karena tidak ada aktivitas. Pilih “Tetap masuk” untuk melanjutkan pekerjaan.</p>
        <div class="admin-idle-dialog__actions">
            <button class="button button--primary" type="button" data-admin-stay> Tetap masuk</button>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="button button--ghost" type="submit">Keluar sekarang</button></form>
        </div>
    </dialog>
</body>
</html>
