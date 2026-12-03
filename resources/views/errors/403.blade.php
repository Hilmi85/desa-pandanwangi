<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Akses tidak tersedia | Desa Pandanwangi</title>
    @vite(['resources/css/app.css'])
</head>
<body class="admin-login-page">
    <main class="admin-login-card" role="main">
        <a class="admin-brand admin-brand--login" href="{{ route('home') }}"><span class="admin-brand__mark" aria-hidden="true">P</span><span><strong>Desa Pandanwangi</strong><small>Panel Admin</small></span></a>
        <p class="eyebrow">403 · Akses dibatasi</p>
        <h1>Anda tidak memiliki akses ke halaman ini</h1>
        <p>Silakan kembali ke halaman sebelumnya atau buka dashboard sesuai peran akun Anda.</p>
        @if(auth()->check())
            <a class="button button--primary" href="{{ route('admin.dashboard') }}">Kembali ke dashboard</a>
        @else
            <a class="button button--primary" href="{{ route('home') }}">Kembali ke beranda</a>
        @endif
    </main>
</body>
</html>
